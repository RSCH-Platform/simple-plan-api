<?php

namespace App\Services;

use App\Models\BackupHistory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class BackupExecutionService
{
    public function __construct(private readonly BackupArchiveStagingService $staging) {}

    // The caller owns the backup:run lock; safety backups can call this synchronously.
    public function execute(BackupHistory $history): void
    {
        $objectKey = null;

        try {
            $this->assertConfiguration();
            $history->update(['status' => 'processing', 'started_at' => now()]);
            $this->staging->setHistoryId($history->id);

            $filename = 'backup-'.$history->id.'-'.now()->format('Y-m-d-H-i-s').'.zip';
            $objectKey = trim((string) config('backup.backup.name'), '/').'/'
                .config('backup.backup.destination.filename_prefix', '').$filename;
            $exitCode = Artisan::call('backup:run', [
                '--filename' => $filename,
                '--only-to-disk' => 'backup',
                '--disable-notifications' => true,
            ]);

            if ($exitCode !== 0) {
                throw new RuntimeException($this->staging->failureMessage() ?? 'Pembuatan arsip backup gagal. Periksa log server.');
            }

            $disk = Storage::disk('backup');
            if (! $disk->exists($objectKey)) {
                throw new RuntimeException('Arsip backup tidak ditemukan pada bucket backup.');
            }

            $fileSize = $disk->size($objectKey);
            if ($fileSize < 1) {
                throw new RuntimeException('Arsip backup kosong pada bucket backup.');
            }

            $history->update([
                'status' => 'success',
                'file_name' => basename($objectKey),
                'disk' => 'backup',
                'object_key' => $objectKey,
                'file_size' => $fileSize,
                'finished_at' => now(),
                'failure_message' => null,
            ]);
        } catch (Throwable $exception) {
            if ($objectKey !== null && $history->status !== 'success') {
                try {
                    $disk = Storage::disk('backup');
                    if ($disk->exists($objectKey) && ! $disk->delete($objectKey)) {
                        report(new RuntimeException('Gagal membersihkan arsip backup yang belum tercatat.'));
                    }
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            $history->update([
                'status' => 'failed',
                'finished_at' => now(),
                'failure_message' => in_array($exception->getMessage(), [
                    'Gagal mengambil file aplikasi dari MinIO.',
                    'Gagal menulis metadata backup.',
                ], true) ? $exception->getMessage() : 'Proses backup gagal. Periksa log server.',
            ]);

            throw $exception;
        } finally {
            $this->staging->setHistoryId(null);

            try {
                Storage::disk('backup_temp')->deleteDirectory('temp');
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    private function assertConfiguration(): void
    {
        if (config('filesystems.default') !== 's3') {
            throw new RuntimeException('Backup memerlukan FILESYSTEM_DISK=s3 untuk mencakup file aplikasi.');
        }

        $sourceBucket = config('filesystems.disks.s3.bucket');
        $backupBucket = config('filesystems.disks.backup.bucket');

        if (! $sourceBucket || ! $backupBucket || $sourceBucket === $backupBucket) {
            throw new RuntimeException('Bucket file aplikasi dan bucket backup harus berbeda dan terkonfigurasi.');
        }

        if (config('database.default') !== 'mysql' || config('backup.backup.source.databases') !== ['mysql_application', 'mysql_operational']) {
            throw new RuntimeException('Backup memerlukan koneksi database MySQL.');
        }
    }
}
