<?php

namespace App\Services;

use App\Enums\BackupType;
use App\Enums\RestoreRollbackStatus;
use App\Enums\RestoreStatus;
use App\Jobs\RunBackup;
use App\Models\BackupHistory;
use App\Models\RestoreHistory;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class BackupService
{
    /** @param array<string, mixed> $filters */
    public function histories(array $filters, int $perPage): LengthAwarePaginator
    {
        $from = isset($filters['date_from'])
            ? CarbonImmutable::parse($filters['date_from'], config('app.operational_timezone'))->startOfDay()->utc()
            : null;
        $to = isset($filters['date_to'])
            ? CarbonImmutable::parse($filters['date_to'], config('app.operational_timezone'))->addDay()->startOfDay()->utc()
            : null;

        return BackupHistory::query()
            ->when(isset($filters['type']), fn ($query) => $query->where('type', $filters['type']))
            ->when(isset($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('created_at', '<', $to))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function downloadableHistory(int $id): BackupHistory
    {
        $history = BackupHistory::findOrFail($id);

        abort_unless($history->status === 'success', 409, 'Backup belum berhasil.');
        abort_unless($history->disk === 'backup' && filled($history->object_key), 404, 'File backup tidak ditemukan.');
        abort_unless(Storage::disk('backup')->exists($history->object_key), 404, 'File backup tidak ditemukan.');

        return $history;
    }

    public function deleteArchive(int $id): void
    {
        try {
            Cache::lock('backup:enqueue', 120)->block(5, function () use ($id): void {
                $objectKey = DB::transaction(function () use ($id): ?string {
                    $history = BackupHistory::query()->whereKey($id)->lockForUpdate()->firstOrFail();

                    abort_unless($history->status === 'success', 409, 'Backup belum berhasil.');
                    abort_unless(! RestoreHistory::query()
                        ->where(fn ($query) => $query->where('backup_history_id', $id)
                            ->orWhere('safety_backup_history_id', $id))
                        ->where(fn ($query) => $query
                            ->whereIn('status', [RestoreStatus::Pending->value, RestoreStatus::Processing->value])
                            ->orWhereNotNull('current_step')
                            ->orWhereIn('rollback_status', [RestoreRollbackStatus::Processing->value, RestoreRollbackStatus::Failed->value]))
                        ->exists(), 409, 'Arsip digunakan oleh proses restore.');

                    if (! filled($history->object_key)) {
                        return null;
                    }

                    abort_unless($history->disk === 'backup', 404, 'File backup tidak ditemukan.');

                    $objectKey = $history->object_key;
                    $history->update(['disk' => null, 'object_key' => null]);

                    return $objectKey;
                });

                if ($objectKey === null) {
                    return;
                }

                try {
                    if (! Storage::disk('backup')->delete($objectKey)) {
                        throw new RuntimeException('Gagal menghapus arsip backup dari storage.');
                    }
                } catch (Throwable $exception) {
                    DB::table('backup_histories')->where('id', $id)->update([
                        'disk' => 'backup',
                        'object_key' => $objectKey,
                    ]);

                    throw $exception;
                }
            });
        } catch (LockTimeoutException) {
            abort(409, 'Operasi backup atau restore sedang dipersiapkan.');
        }
    }

    public function create(int $performedById, string $performedByName): ?BackupHistory
    {
        return $this->enqueue(BackupType::Manual->value, $performedById, $performedByName);
    }

    public function createAutomatic(): ?BackupHistory
    {
        return $this->enqueue(BackupType::Automatic->value, null, null);
    }

    public function hasBlockingRestore(?int $exceptId = null): bool
    {
        return RestoreHistory::query()
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->where(fn ($query) => $query
                ->whereIn('status', [RestoreStatus::Pending->value, RestoreStatus::Processing->value])
                ->orWhereIn('rollback_status', [RestoreRollbackStatus::Processing->value, RestoreRollbackStatus::Failed->value])
                ->orWhere(fn ($failed) => $failed
                    ->where('status', RestoreStatus::Failed->value)
                    ->whereNull('rollback_status')
                    ->whereNotNull('current_step')))
            ->exists();
    }

    private function enqueue(string $type, ?int $performedById, ?string $performedByName): ?BackupHistory
    {
        try {
            return Cache::lock('backup:enqueue', 120)->block(5, function () use ($type, $performedById, $performedByName): ?BackupHistory {
                if (app()->isDownForMaintenance()
                    || BackupHistory::whereIn('status', ['pending', 'processing'])->exists()
                    || $this->hasBlockingRestore()) {
                    return null;
                }

                $runningLock = Cache::lock('backup:run', 10);
                if (! $runningLock->get()) {
                    return null;
                }
                $runningLock->release();

                $history = BackupHistory::create([
                    'type' => $type,
                    'performed_by_id' => $performedById,
                    'performed_by_name' => $performedByName,
                    'status' => 'pending',
                ]);

                try {
                    Bus::dispatch((new RunBackup($history->id))
                        ->onConnection('backup')
                        ->onQueue('backups'));
                } catch (Throwable $exception) {
                    $history->update([
                        'status' => 'failed',
                        'finished_at' => now(),
                        'failure_message' => 'Gagal mengantrekan proses backup.',
                    ]);

                    throw $exception;
                }

                return $history;
            });
        } catch (LockTimeoutException) {
            return null;
        }
    }

    public function history(int $id): BackupHistory
    {
        return BackupHistory::findOrFail($id);
    }
}
