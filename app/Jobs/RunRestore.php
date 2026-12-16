<?php

namespace App\Jobs;

use App\Enums\BackupType;
use App\Enums\RestoreRollbackStatus;
use App\Enums\RestoreStatus;
use App\Enums\RestoreStep;
use App\Models\BackupHistory;
use App\Models\RestoreHistory;
use App\Services\BackupExecutionService;
use App\Services\BackupService;
use App\Services\RestoreArchiveService;
use Illuminate\Bus\Queueable;
use Illuminate\Cache\Lock;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Throwable;

class RunRestore implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public bool $failOnTimeout = true;

    public int $timeout;

    public function __construct(public readonly int $restoreHistoryId)
    {
        $this->timeout = (int) config('backup.restore_job_timeout', 14400);
        $this->onConnection('backup')->onQueue('backups');
    }

    public function handle(
        BackupExecutionService $backupExecution,
        BackupService $backups,
        RestoreArchiveService $archives
    ): void {
        $restore = RestoreHistory::with('backupHistory')->findOrFail($this->restoreHistoryId);
        $runningLock = null;
        $runningLocked = false;
        $sourceArchive = null;
        $safetyArchive = null;
        $maintenanceActivated = false;
        $queuesPausedByJob = false;

        if ($restore->status !== RestoreStatus::Pending || $restore->rollback_status !== null) {
            throw new RuntimeException('Histori restore tidak dalam status pending.');
        }

        try {
            $this->assertConfiguration();
            $runningLock = Cache::lock('backup:run', $this->timeout + 120);
            if (! $runningLock->get()) {
                throw new RuntimeException('Backup atau restore lain sedang berjalan.');
            }
            $runningLocked = true;

            if (BackupHistory::whereIn('status', ['pending', 'processing'])->exists()
                || $backups->hasBlockingRestore($restore->id)
                || app()->isDownForMaintenance()) {
                throw new RuntimeException('Operasi lain masih aktif atau kondisi pemulihan belum aman.');
            }

            $restore->update([
                'status' => RestoreStatus::Processing,
                'current_step' => RestoreStep::ValidatingArchive,
                'started_at' => now(),
                'finished_at' => null,
                'failure_message' => null,
            ]);
            $sourceArchive = $archives->prepare($restore->backupHistory);

            $restore->update(['current_step' => RestoreStep::PreparingRestore]);
            $queuesPausedByJob = ! (bool) Cache::get('illuminate:queues:paused');
            Queue::pauseAll();
            app()->maintenanceMode()->activate(['time' => now()->timestamp]);
            $maintenanceActivated = true;

            $this->waitForActiveJobs();

            $restore->update(['current_step' => RestoreStep::CreatingSafetyBackup]);
            $safety = BackupHistory::create([
                'type' => BackupType::Safety->value,
                'status' => 'pending',
                'performed_by_id' => $restore->performed_by_id,
                'performed_by_name' => $restore->performed_by_name,
            ]);
            $restore->update(['safety_backup_history_id' => $safety->id]);
            $backupExecution->execute($safety);
            $safety->refresh();
            if ($safety->status !== 'success' || ! filled($safety->object_key) || $safety->file_size < 1) {
                throw new RuntimeException('Safety backup tidak valid.');
            }
            $safetyArchive = $archives->prepare($safety);
            $this->verifyMigrations($sourceArchive, $runningLock);

            $restore->update(['current_step' => RestoreStep::RestoringDatabase]);
            $archives->restoreDatabase($sourceArchive, $runningLock);
            $restore->update(['current_step' => RestoreStep::RestoringMinio]);
            $archives->restoreMinio($sourceArchive, $runningLock);
            $restore->update(['current_step' => RestoreStep::RestoringLocalStorage]);
            $archives->restoreLocalStorage($sourceArchive, $runningLock);

            $restore->update(['current_step' => RestoreStep::VerifyingRestore]);
            $this->verifyMigrations($sourceArchive, $runningLock);
            $restore->update(['current_step' => RestoreStep::Finalizing]);
            $this->invalidateRuntimeState();

            $restore->update([
                'status' => RestoreStatus::Success,
                'current_step' => null,
                'finished_at' => now(),
            ]);
            app()->maintenanceMode()->deactivate();
            $maintenanceActivated = false;
            if ($queuesPausedByJob) {
                try {
                    Queue::resumeAll();
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        } catch (Throwable $exception) {
            report($exception);
            $step = $restore->current_step?->value
                ?? ($archives->hasStartedMutation() ? RestoreStep::Finalizing->value : RestoreStep::ValidatingArchive->value);
            try {
                $restore->update([
                    'status' => RestoreStatus::Failed,
                    'failure_message' => "Restore gagal pada tahap {$step}. Periksa log server.",
                    'finished_at' => now(),
                ]);
            } catch (Throwable $historyException) {
                report($historyException);
            }

            if ($archives->hasStartedMutation()) {
                $this->rollBack($restore, $archives, $safetyArchive, $runningLock, $queuesPausedByJob);
            } else {
                try {
                    if ($maintenanceActivated) {
                        app()->maintenanceMode()->deactivate();
                    }
                    if ($queuesPausedByJob) {
                        Queue::resumeAll();
                    }
                    $restore->update(['current_step' => null]);
                } catch (Throwable $recoveryException) {
                    report($recoveryException);
                    $this->keepUnavailable();
                }
            }

            throw $exception;
        } finally {
            foreach ([$sourceArchive, $safetyArchive] as $archive) {
                if ($archive !== null) {
                    try {
                        $archives->cleanup($archive);
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }
            }
            if ($runningLocked) {
                try {
                    $runningLock->release();
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        $history = RestoreHistory::find($this->restoreHistoryId);
        if ($history?->current_step !== null) {
            $this->keepUnavailable();
        }

        RestoreHistory::whereKey($this->restoreHistoryId)
            ->whereNotIn('status', [RestoreStatus::Success->value, RestoreStatus::Failed->value])
            ->update([
                'status' => RestoreStatus::Failed->value,
                'failure_message' => 'Worker restore terhenti. Periksa tahap terakhir dan log server.',
                'finished_at' => now(),
            ]);
    }

    private function assertConfiguration(): void
    {
        if ($this->timeout < 1
            || (int) config('backup.restore_quiesce_timeout', 120) < 1
            || (int) config('queue.connections.backup.retry_after') <= $this->timeout + 120
            || config('database.default') !== 'mysql'
            || config('cache.default') !== 'database'
            || config('session.driver') !== 'database'
            || config('queue.connections.backup.driver') !== 'database'
            || config('queue.connections.database.driver') !== 'database'
            || config('queue.connections.backup.table') !== 'jobs'
            || config('queue.connections.database.table') !== 'jobs'
            || config('cache.stores.database.table') !== 'cache'
            || ! in_array(config('cache.stores.database.lock_table'), [null, 'cache_locks'], true)
            || config('session.table') !== 'sessions') {
            throw new RuntimeException('Konfigurasi queue, cache, session, atau timeout restore tidak aman.');
        }
    }

    private function waitForActiveJobs(): void
    {
        $deadline = microtime(true) + (int) config('backup.restore_quiesce_timeout', 120);
        $ownJobId = $this->job?->getJobId();
        do {
            $active = DB::table(config('queue.connections.backup.table', 'jobs'))
                ->whereNotNull('reserved_at')
                ->when($ownJobId, fn ($query) => $query->where('id', '!=', $ownJobId))
                ->exists();
            if (! $active) {
                return;
            }
            usleep(500_000);
        } while (microtime(true) < $deadline);

        throw new RuntimeException('Worker lain masih mengubah data.');
    }

    private function verifyMigrations(array $archive, Lock $lock): void
    {
        if (! app()->isDownForMaintenance()
            || ! Cache::lock('backup:run', 1)->isOwnedBy($lock->owner())
            || DB::table('migrations')->orderBy('migration')->pluck('migration')->all() !== $archive['metadata']['migrations']) {
            throw new RuntimeException('Verifikasi hasil restore gagal.');
        }
    }

    private function invalidateRuntimeState(): void
    {
        DB::table('sessions')->delete();
        DB::table('personal_access_tokens')->delete();
        DB::table('password_reset_tokens')->delete();

        $store = Cache::store('database')->getStore();
        $prefix = $store->getPrefix();
        DB::connection(config('cache.stores.database.connection') ?: 'mysql')
            ->table(config('cache.stores.database.table', 'cache'))
            ->where('key', 'not like', $prefix.'illuminate:%')
            ->delete();
    }

    private function rollBack(
        RestoreHistory $restore,
        RestoreArchiveService $archives,
        ?array $safetyArchive,
        Lock $lock,
        bool $queuesPausedByJob
    ): void {
        $this->keepUnavailable();
        try {
            $restore->update([
                'current_step' => RestoreStep::RollingBack,
                'rollback_status' => RestoreRollbackStatus::Processing,
                'rollback_failure_message' => null,
            ]);
        } catch (Throwable $historyException) {
            report($historyException);
        }

        try {
            if ($safetyArchive === null) {
                throw new RuntimeException('Safety backup tidak tersedia untuk rollback.');
            }

            $archives->restoreDatabase($safetyArchive, $lock);
            $archives->restoreMinio($safetyArchive, $lock);
            $archives->restoreLocalStorage($safetyArchive, $lock);
            $this->verifyMigrations($safetyArchive, $lock);
            $this->invalidateRuntimeState();

            $restore->update([
                'rollback_status' => RestoreRollbackStatus::Success,
                'rollback_failure_message' => null,
                'current_step' => null,
                'finished_at' => now(),
            ]);
            app()->maintenanceMode()->deactivate();
            if ($queuesPausedByJob) {
                try {
                    Queue::resumeAll();
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        } catch (Throwable $exception) {
            report($exception);
            $this->keepUnavailable();
            try {
                $restore->update([
                    'rollback_status' => RestoreRollbackStatus::Failed,
                    'rollback_failure_message' => 'Rollback gagal. Periksa log server.',
                    'current_step' => RestoreStep::RollingBack,
                    'finished_at' => now(),
                ]);
            } catch (Throwable $historyException) {
                report($historyException);
            }
        }
    }

    private function keepUnavailable(): void
    {
        try {
            Queue::pauseAll();
        } catch (Throwable $exception) {
            report($exception);
        }
        try {
            app()->maintenanceMode()->activate(['time' => now()->timestamp]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
