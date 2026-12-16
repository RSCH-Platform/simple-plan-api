<?php

namespace App\Jobs;

use App\Models\BackupHistory;
use App\Services\BackupExecutionService;
use App\Services\BackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

class RunBackup implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout;

    public function __construct(public readonly int $historyId)
    {
        $this->timeout = (int) config('backup.job_timeout', 3600);
    }

    public function handle(BackupExecutionService $execution, BackupService $backups): void
    {
        $history = BackupHistory::findOrFail($this->historyId);
        $lock = null;
        $locked = false;

        try {
            if ($this->timeout < 1 || config('queue.connections.backup.retry_after') <= $this->timeout) {
                throw new RuntimeException('Timeout dan retry_after queue backup tidak valid.');
            }

            $lock = Cache::lock('backup:run', $this->timeout + 120);
            $locked = $lock->get();
            if (! $locked) {
                throw new RuntimeException('Proses backup atau restore lain sedang berjalan.');
            }

            if (app()->isDownForMaintenance() || $backups->hasBlockingRestore()) {
                throw new RuntimeException('Proses restore belum aman untuk backup.');
            }

            $execution->execute($history);
        } catch (Throwable $exception) {
            BackupHistory::whereKey($this->historyId)
                ->whereNotIn('status', ['success', 'failed'])
                ->update([
                    'status' => 'failed',
                    'finished_at' => now(),
                    'failure_message' => in_array($exception->getMessage(), [
                        'Proses backup atau restore lain sedang berjalan.',
                        'Proses restore belum aman untuk backup.',
                    ], true) ? $exception->getMessage() : 'Proses backup gagal. Periksa log server.',
                ]);

            throw $exception;
        } finally {
            if ($locked) {
                $lock->release();
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        BackupHistory::whereKey($this->historyId)
            ->whereNotIn('status', ['success', 'failed'])
            ->update([
                'status' => 'failed',
                'finished_at' => now(),
                'failure_message' => 'Proses backup terhenti. Periksa log server.',
            ]);
    }
}
