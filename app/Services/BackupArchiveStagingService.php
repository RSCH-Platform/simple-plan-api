<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FileAttributes;
use RuntimeException;
use Spatie\Backup\Events\BackupManifestWasCreated;
use Spatie\Backup\Events\BackupZipWasCreated;
use Throwable;
use ZipArchive;

class BackupArchiveStagingService
{
    private ?int $historyId = null;

    private ?string $failureMessage = null;

    public function setHistoryId(?int $historyId): void
    {
        $this->historyId = $historyId;
        $this->failureMessage = null;
    }

    public function failureMessage(): ?string
    {
        return $this->failureMessage;
    }

    public function stage(BackupManifestWasCreated $event): void
    {
        if ($this->historyId === null) {
            return;
        }

        $source = Storage::disk('s3');
        $temporary = Storage::disk('backup_temp');
        $manifestDirectory = dirname($event->manifest->path());
        $dumpDirectory = $manifestDirectory.DIRECTORY_SEPARATOR.'db-dumps'.DIRECTORY_SEPARATOR;
        $localFileCount = 0;
        $dumpFiles = [];

        foreach ($event->manifest->files() as $file) {
            if (str_starts_with($file, $dumpDirectory)) {
                $dumpFiles[basename($file)] = $file;
            } elseif (is_file($file)) {
                $localFileCount++;
            }
        }

        $expectedDumps = [
            'application' => 'mysql-mysql_application.sql',
            'operational' => 'mysql-mysql_operational.sql',
        ];

        if (count($dumpFiles) !== 2 || array_diff(array_values($expectedDumps), array_keys($dumpFiles))) {
            throw new RuntimeException('SQL dump aplikasi atau operasional tidak tersedia.');
        }

        foreach ($dumpFiles as $file) {
            if (! is_file($file) || filesize($file) < 1) {
                throw new RuntimeException('SQL dump aplikasi atau operasional tidak tersedia.');
            }
        }

        $sqlDumps = [
            'application' => 'db-dumps/'.$expectedDumps['application'],
            'operational' => 'db-dumps/'.$expectedDumps['operational'],
        ];

        $fileCount = 0;

        try {
            foreach ($source->getDriver()->listContents('', true) as $entry) {
                if (! $entry instanceof FileAttributes) {
                    continue;
                }

                $key = $entry->path();
                if ($key === '' || $key !== rtrim($key) || strpbrk($key, "\\\r\n") !== false || preg_match('~(^|/)\.{1,2}(/|$)~', $key)) {
                    throw new RuntimeException('Path file MinIO tidak valid untuk backup.');
                }

                $path = 'temp/minio/'.$key;
                $stream = null;

                try {
                    $stream = $source->readStream($key);
                    if (! is_resource($stream) || ! $temporary->put($path, $stream)) {
                        throw new RuntimeException('Transfer file MinIO gagal.');
                    }

                    $expectedSize = $entry->fileSize() ?? $source->size($key);
                    if ($temporary->size($path) !== $expectedSize) {
                        throw new RuntimeException('Ukuran file MinIO tidak sesuai setelah transfer.');
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }

                $event->manifest->addFiles($manifestDirectory.DIRECTORY_SEPARATOR.'minio/'.$key);
                $fileCount++;
            }
        } catch (Throwable $exception) {
            $this->failureMessage = 'Gagal mengambil file aplikasi dari MinIO.';
            throw new RuntimeException($this->failureMessage, previous: $exception);
        }

        $metadataPath = 'temp/backup-metadata.json';
        $metadata = json_encode([
            'format_version' => 2,
            'backup_history_id' => $this->historyId,
            'created_at' => now()->toIso8601String(),
            'database_connections' => config('backup.backup.source.databases'),
            'sql_dumps' => $sqlDumps,
            'migrations' => DB::table('migrations')->orderBy('migration')->pluck('migration')->all(),
            'source_disk' => 's3',
            'file_count' => $localFileCount + $fileCount,
            'minio_file_count' => $fileCount,
            'local_file_count' => $localFileCount,
        ], JSON_THROW_ON_ERROR);

        try {
            if (! $temporary->put($metadataPath, $metadata)) {
                throw new RuntimeException('Gagal menulis metadata backup.');
            }
        } catch (Throwable $exception) {
            $this->failureMessage = 'Gagal menulis metadata backup.';
            throw new RuntimeException($this->failureMessage, previous: $exception);
        }

        $event->manifest->addFiles($manifestDirectory.DIRECTORY_SEPARATOR.'backup-metadata.json');
    }

    public function verifyArchive(BackupZipWasCreated $event): void
    {
        if ($this->historyId === null) {
            return;
        }

        $this->normalizeArchivePaths($event->pathToZip);

        $zip = new ZipArchive;
        if ($zip->open($event->pathToZip, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Arsip backup tidak dapat dibuka.');
        }

        try {
            if ($password = config('backup.backup.password')) {
                $zip->setPassword($password);
            }

            $metadataJson = $zip->getFromName('backup-metadata.json');
            if ($metadataJson === false) {
                throw new RuntimeException('Metadata backup tidak ditemukan dalam arsip.');
            }

            $metadata = json_decode($metadataJson, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($metadata)) {
                throw new RuntimeException('Metadata backup tidak valid.');
            }

            $sqlDumps = $metadata['sql_dumps'] ?? null;
            if (($metadata['format_version'] ?? null) !== 2
                || ($metadata['backup_history_id'] ?? null) !== $this->historyId
                || ! is_string($metadata['created_at'] ?? null)
                || ($metadata['database_connections'] ?? null) !== config('backup.backup.source.databases')
                || ($metadata['source_disk'] ?? null) !== 's3'
                || ! is_array($sqlDumps)
                || count($sqlDumps) !== 2
                || ! is_array($metadata['migrations'] ?? null)
                || ! array_is_list($metadata['migrations'])
                || $metadata['migrations'] !== DB::table('migrations')->orderBy('migration')->pluck('migration')->all()
            ) {
                throw new RuntimeException('Metadata backup tidak sesuai dengan arsip.');
            }

            foreach (['application', 'operational'] as $kind) {
                $path = $sqlDumps[$kind] ?? null;
                if (! is_string($path) || ! str_starts_with($path, 'db-dumps/') || ! ($zip->statName($path)['size'] ?? null)) {
                    throw new RuntimeException('SQL dump aplikasi atau operasional tidak tersedia dalam arsip.');
                }
            }

            if ($sqlDumps['application'] === $sqlDumps['operational']) {
                throw new RuntimeException('Path SQL dump aplikasi dan operasional harus berbeda.');
            }

            $fileCounts = ['minio' => 0, 'local' => 0];
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = $zip->getNameIndex($index);
                if ($name === false) {
                    throw new RuntimeException('Path file arsip backup tidak dapat dibaca.');
                }
                if (str_ends_with($name, '/')) {
                    continue;
                }

                if (str_starts_with($name, 'minio/')) {
                    $fileCounts['minio']++;
                } elseif (str_starts_with($name, 'storage/app/public/')) {
                    $fileCounts['local']++;
                } elseif ($name !== 'backup-metadata.json' && ! in_array($name, $sqlDumps, true)) {
                    throw new RuntimeException('Arsip backup berisi file di luar struktur yang diharapkan.');
                }
            }

            if (($metadata['minio_file_count'] ?? null) !== $fileCounts['minio']
                || ($metadata['local_file_count'] ?? null) !== $fileCounts['local']
                || ($metadata['file_count'] ?? null) !== array_sum($fileCounts)
            ) {
                throw new RuntimeException('Jumlah file metadata tidak sesuai dengan arsip.');
            }
        } finally {
            $zip->close();
        }
    }

    private function normalizeArchivePaths(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Arsip backup tidak dapat dibuka.');
        }

        try {
            $seenPaths = [];
            $renames = [];

            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = $zip->getNameIndex($index);
                if ($name === false) {
                    throw new RuntimeException('Path file arsip backup tidak dapat dibaca.');
                }

                $normalized = str_replace('\\', '/', $name);
                $segments = explode('/', rtrim($normalized, '/'));
                if ($normalized === ''
                    || str_starts_with($normalized, '/')
                    || preg_match('/^[A-Za-z]:/', $normalized)
                    || preg_match('/[\x00-\x1F\x7F]/', $normalized)
                    || str_contains($normalized, '//')
                    || in_array('.', $segments, true)
                    || in_array('..', $segments, true)
                ) {
                    throw new RuntimeException('Path file arsip backup tidak aman.');
                }

                if (isset($seenPaths[$normalized])) {
                    throw new RuntimeException('Arsip backup memiliki path file duplikat.');
                }

                $seenPaths[$normalized] = true;
                if ($normalized !== $name) {
                    $renames[$index] = $normalized;
                }
            }

            foreach ($renames as $index => $name) {
                if (! $zip->renameIndex($index, $name)) {
                    throw new RuntimeException('Gagal menormalkan path file arsip backup.');
                }
            }
        } finally {
            $zip->close();
        }
    }
}
