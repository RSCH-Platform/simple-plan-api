<?php

namespace App\Services;

use App\Enums\RestoreStatus;
use App\Jobs\RunRestore;
use App\Models\BackupHistory;
use App\Models\RestoreHistory;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class RestoreService
{
    public function __construct(
        private readonly BackupService $backups,
        private readonly RestoreArchiveService $archives
    ) {}

    /** @param array<string, mixed> $filters */
    public function histories(array $filters, int $perPage): LengthAwarePaginator
    {
        $from = isset($filters['start_date'])
            ? CarbonImmutable::parse($filters['start_date'], 'Asia/Jakarta')->startOfDay()->utc()
            : null;
        $to = isset($filters['end_date'])
            ? CarbonImmutable::parse($filters['end_date'], 'Asia/Jakarta')->addDay()->startOfDay()->utc()
            : null;

        return RestoreHistory::query()
            ->with(['backupHistory', 'safetyBackupHistory'])
            ->when(isset($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->when(isset($filters['backup_history_id']), fn ($query) => $query->where('backup_history_id', $filters['backup_history_id']))
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('created_at', '<', $to))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function history(int $id): RestoreHistory
    {
        return RestoreHistory::with(['backupHistory', 'safetyBackupHistory'])->findOrFail($id);
    }

    public function create(int $backupHistoryId, int $performedById, string $performedByName): ?RestoreHistory
    {
        $backup = BackupHistory::findOrFail($backupHistoryId);
        $this->assertAvailable($backup);

        try {
            $archive = $this->archives->prepare($backup);
        } catch (RuntimeException $exception) {
            report($exception);
            abort(409, 'Arsip backup tidak mendukung restore atau tidak kompatibel.');
        }
        $this->archives->cleanup($archive);

        try {
            return Cache::lock('backup:enqueue', 120)->block(5, function () use ($backupHistoryId, $performedById, $performedByName): ?RestoreHistory {
                if (app()->isDownForMaintenance()
                    || BackupHistory::whereIn('status', ['pending', 'processing'])->exists()
                    || $this->backups->hasBlockingRestore()) {
                    return null;
                }

                $runningLock = Cache::lock('backup:run', 10);
                if (! $runningLock->get()) {
                    return null;
                }
                $runningLock->release();

                $backup = BackupHistory::findOrFail($backupHistoryId);
                $this->assertAvailable($backup);

                $history = RestoreHistory::create([
                    'backup_history_id' => $backupHistoryId,
                    'performed_by_id' => $performedById,
                    'performed_by_name' => $performedByName,
                    'status' => RestoreStatus::Pending,
                    'current_step' => null,
                ]);

                try {
                    Bus::dispatch((new RunRestore($history->id))
                        ->onConnection('backup')
                        ->onQueue('backups'));
                } catch (Throwable $exception) {
                    $history->update([
                        'status' => RestoreStatus::Failed,
                        'finished_at' => now(),
                        'failure_message' => 'Gagal mengantrekan proses restore.',
                    ]);

                    throw $exception;
                }

                return $history;
            });
        } catch (LockTimeoutException) {
            return null;
        }
    }

    private function assertAvailable(BackupHistory $backup): void
    {
        abort_unless($backup->status === 'success', 409, 'Backup sumber belum berhasil.');
        abort_unless($backup->disk === 'backup' && filled($backup->object_key)
            && Storage::disk('backup')->exists($backup->object_key), 404, 'Arsip backup tidak ditemukan.');
    }
}
