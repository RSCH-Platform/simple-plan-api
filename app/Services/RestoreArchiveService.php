<?php

namespace App\Services;

use App\Models\BackupHistory;
use Illuminate\Cache\Lock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

class RestoreArchiveService
{
    private bool $mutationStarted = false;

    private const PROTECTED_TABLES = [
        'backup_histories', 'backup_settings', 'restore_histories', 'migrations',
        'failed_jobs', 'jobs', 'job_batches', 'cache', 'cache_locks',
        'sessions', 'personal_access_tokens', 'password_reset_tokens',
    ];

    public function hasStartedMutation(): bool
    {
        return $this->mutationStarted;
    }

    /**
     * Download, validate, and extract without changing application data.
     * The caller must call cleanup() in a finally block.
     *
     * @return array{directory: string, metadata: array<string, mixed>, files: array{minio: list<string>, local: list<string>}}
     */
    public function prepare(BackupHistory $history): array
    {
        if ($history->status !== 'success' || $history->disk !== 'backup' || ! filled($history->object_key)) {
            throw new RuntimeException('Arsip backup tidak tersedia untuk restore.');
        }
        if (config('filesystems.disks.backup_temp.driver') !== 'local') {
            throw new RuntimeException('Direktori sementara restore harus menggunakan disk local.');
        }

        $temporary = Storage::disk('backup_temp');
        $temporary->makeDirectory('restore');
        $root = realpath($temporary->path(''));
        $public = realpath(storage_path('app/public'));
        if ($root === false || ($public !== false && ($root === $public || str_starts_with($root, $public.DIRECTORY_SEPARATOR)))) {
            throw new RuntimeException('Direktori sementara restore tidak aman.');
        }

        $directory = 'restore/'.Str::uuid();

        try {
            if (! $temporary->makeDirectory($directory)) {
                throw new RuntimeException('Direktori sementara restore tidak dapat dibuat.');
            }

            $source = Storage::disk('backup')->readStream($history->object_key);
            if (! is_resource($source)) {
                throw new RuntimeException('Arsip backup tidak dapat dibaca.');
            }
            try {
                if (! $temporary->put($directory.'/backup.zip', $source)) {
                    throw new RuntimeException('Arsip backup tidak dapat disalin.');
                }
            } finally {
                fclose($source);
            }
            if ($temporary->size($directory.'/backup.zip') < 1
                || ($history->file_size && $temporary->size($directory.'/backup.zip') !== $history->file_size)) {
                throw new RuntimeException('Ukuran arsip backup tidak sesuai histori.');
            }

            $zip = new ZipArchive;
            if ($zip->open($temporary->path($directory.'/backup.zip'), ZipArchive::RDONLY) !== true) {
                throw new RuntimeException('Arsip backup tidak dapat dibuka.');
            }

            try {
                if ($password = config('backup.backup.password')) {
                    $zip->setPassword($password);
                }

                $metadataJson = $zip->getFromName('backup-metadata.json');
                if ($metadataJson === false) {
                    throw new RuntimeException('Metadata backup tidak dapat dibaca.');
                }
                $metadata = json_decode($metadataJson, true, 512, JSON_THROW_ON_ERROR);
                $files = $this->validateArchive($zip, $metadata, $history);

                for ($index = 0; $index < $zip->numFiles; $index++) {
                    $name = $zip->getNameIndex($index);
                    if (str_ends_with($name, '/')) {
                        continue;
                    }

                    $stream = $zip->getStreamIndex($index);
                    if (! is_resource($stream)) {
                        throw new RuntimeException('File arsip backup tidak dapat diekstrak.');
                    }
                    try {
                        if (! $temporary->put($directory.'/extracted/'.$name, $stream)
                            || $temporary->size($directory.'/extracted/'.$name) !== $zip->statIndex($index)['size']) {
                            throw new RuntimeException('File arsip backup tidak lengkap setelah ekstraksi.');
                        }
                    } finally {
                        fclose($stream);
                    }
                }
            } finally {
                $zip->close();
            }

            return compact('directory', 'metadata', 'files');
        } catch (Throwable $exception) {
            try {
                $temporary->deleteDirectory($directory);
            } catch (Throwable $cleanupException) {
                report($cleanupException);
            }
            throw $exception;
        }
    }

    /** @param array{directory: string, metadata: array<string, mixed>, files: array{minio: list<string>, local: list<string>}} $archive */
    public function restoreDatabase(array $archive, Lock $lock): void
    {
        $this->assertSafeToChangeData($lock);
        $database = DB::connection('mysql');
        $schema = $database->getDatabaseName();
        $tables = $database->table('information_schema.tables')
            ->where('table_schema', $schema)
            ->where('table_type', 'BASE TABLE')
            ->selectRaw('TABLE_NAME AS name')
            ->pluck('name')->all();
        $applicationTables = array_values(array_diff($tables, self::PROTECTED_TABLES));
        if ($applicationTables === [] || array_diff(self::PROTECTED_TABLES, $tables)) {
            throw new RuntimeException('Struktur tabel database tidak lengkap untuk restore.');
        }

        $sqlPath = $this->extractedPath($archive, $archive['metadata']['sql_dumps']['application']);
        $temporary = Storage::disk('backup_temp');
        $connection = $database->getConfig();
        if ($connection['driver'] !== 'mysql' || ! $temporary->exists($sqlPath) || $temporary->size($sqlPath) < 1) {
            throw new RuntimeException('SQL dump aplikasi tidak tersedia.');
        }

        $command = ['mysql', '--binary-mode', '--default-character-set='.($connection['charset'] ?? 'utf8mb4')];
        if (filled($connection['unix_socket'] ?? null)) {
            $command[] = '--socket='.$connection['unix_socket'];
        } else {
            $command[] = '--host='.$connection['host'];
            $command[] = '--port='.(string) $connection['port'];
        }
        $command[] = '--user='.$connection['username'];
        $command[] = '--init-command=SET FOREIGN_KEY_CHECKS=0, lock_wait_timeout=5, innodb_lock_wait_timeout=5';
        $environment = ['MYSQL_PWD' => (string) ($connection['password'] ?? '')];
        $probe = new Process([...$command, '--execute=SELECT 1', $schema], null, $environment);
        $probe->setTimeout(10);
        $probe->run();
        if (! $probe->isSuccessful()) {
            throw new RuntimeException('MySQL client tidak dapat terhubung untuk restore.');
        }

        $guard = DB::connection('mysql_operational');
        $guardConfig = $guard->getConfig();
        foreach (['driver', 'host', 'port', 'unix_socket', 'database'] as $key) {
            if (($guardConfig[$key] ?? null) !== ($connection[$key] ?? null)) {
                throw new RuntimeException('Koneksi pelindung tabel operasional tidak sesuai.');
            }
        }
        $readLocks = implode(', ', array_map(
            fn (string $table): string => $guard->getQueryGrammar()->wrapTable($table).' READ',
            self::PROTECTED_TABLES
        ));
        $guard->statement('SET SESSION lock_wait_timeout=5');
        $guard->statement('LOCK TABLES '.$readLocks);
        try {
            $database->statement('SET FOREIGN_KEY_CHECKS=0');
            try {
                foreach ($applicationTables as $table) {
                    $database->statement('DROP TABLE IF EXISTS '.$database->getQueryGrammar()->wrapTable($table));
                    $this->mutationStarted = true;
                }
            } finally {
                $database->statement('SET FOREIGN_KEY_CHECKS=1');
            }

            $input = $temporary->readStream($sqlPath);
            if (! is_resource($input)) {
                throw new RuntimeException('SQL dump aplikasi tidak dapat dibaca.');
            }
            try {
                $process = new Process([...$command, $schema], null, $environment);
                $process->setInput($input);
                $process->setTimeout((int) config('backup.job_timeout', 3600));
                $process->run();
                if (! $process->isSuccessful()) {
                    throw new RuntimeException('Import SQL dump aplikasi gagal.');
                }
            } finally {
                fclose($input);
            }

            $restoredTables = $database->table('information_schema.tables')
                ->where('table_schema', $schema)
                ->where('table_type', 'BASE TABLE')
                ->selectRaw('TABLE_NAME AS name')
                ->pluck('name')->all();
            if (array_diff($tables, $restoredTables) || array_diff($restoredTables, $tables)) {
                throw new RuntimeException('Verifikasi tabel aplikasi setelah restore gagal.');
            }
            $this->assertSafeToChangeData($lock);
        } finally {
            $guard->statement('UNLOCK TABLES');
        }
    }

    /** @param array{directory: string, metadata: array<string, mixed>, files: array{minio: list<string>, local: list<string>}} $archive */
    public function restoreMinio(array $archive, Lock $lock): void
    {
        $this->assertSafeToChangeData($lock);
        if (! filled(config('filesystems.disks.s3.bucket'))
            || ! filled(config('filesystems.disks.backup.bucket'))
            || config('filesystems.disks.s3.bucket') === config('filesystems.disks.backup.bucket')) {
            throw new RuntimeException('Bucket aplikasi dan backup harus berbeda.');
        }

        $this->replaceFiles($archive, $lock, 'minio', 's3', 'minio/');
    }

    /** @param array{directory: string, metadata: array<string, mixed>, files: array{minio: list<string>, local: list<string>}} $archive */
    public function restoreLocalStorage(array $archive, Lock $lock): void
    {
        $this->assertSafeToChangeData($lock);
        if (config('filesystems.disks.public.driver') !== 'local'
            || realpath(Storage::disk('public')->path('')) !== realpath(storage_path('app/public'))) {
            throw new RuntimeException('Direktori public restore tidak sesuai konfigurasi.');
        }

        $this->replaceFiles($archive, $lock, 'local', 'public', 'storage/app/public/');
    }

    private function replaceFiles(array $archive, Lock $lock, string $kind, string $diskName, string $prefix): void
    {
        $this->assertSafeToChangeData($lock);
        $disk = Storage::disk($diskName);
        $temporary = Storage::disk('backup_temp');
        $expected = [];

        foreach ($archive['files'][$kind] as $name) {
            $relative = substr($name, strlen($prefix));
            if ($kind === 'local') {
                $this->assertLocalTargetPath($relative);
            }
            if (! $temporary->exists($archive['directory'].'/extracted/'.$name)) {
                throw new RuntimeException('File restore tidak lengkap.');
            }
            $expected[$relative] = true;
        }

        foreach ($disk->allFiles() as $path) {
            $this->assertSafeToChangeData($lock);
            if (! isset($expected[$path])) {
                $this->mutationStarted = true;
                if (! $disk->delete($path)) {
                    throw new RuntimeException('File di luar backup tidak dapat dihapus.');
                }
            }
        }

        foreach ($archive['files'][$kind] as $name) {
            $this->assertSafeToChangeData($lock);
            $relative = substr($name, strlen($prefix));
            $stream = $temporary->readStream($archive['directory'].'/extracted/'.$name);
            if (! is_resource($stream)) {
                throw new RuntimeException('File restore tidak dapat dibaca.');
            }
            try {
                $this->mutationStarted = true;
                if (! $disk->put($relative, $stream)) {
                    throw new RuntimeException('File restore tidak dapat ditulis.');
                }
            } finally {
                fclose($stream);
            }
        }

        $actual = $disk->allFiles();
        sort($actual);
        $wanted = array_keys($expected);
        sort($wanted);
        if ($actual !== $wanted) {
            throw new RuntimeException('Verifikasi file setelah restore gagal.');
        }
        foreach ($archive['files'][$kind] as $name) {
            $relative = substr($name, strlen($prefix));
            $stagedPath = $archive['directory'].'/extracted/'.$name;
            if ($disk->size($relative) !== $temporary->size($stagedPath)
                || $this->checksum($disk, $relative) !== $this->checksum($temporary, $stagedPath)) {
                throw new RuntimeException('Isi file setelah restore tidak sesuai.');
            }
        }
    }

    /** @param array{directory: string} $archive */
    public function cleanup(array $archive): void
    {
        if (preg_match('~^restore/[0-9a-f-]{36}$~', $archive['directory'] ?? '')) {
            Storage::disk('backup_temp')->deleteDirectory($archive['directory']);
        }
    }

    private function validateArchive(ZipArchive $zip, mixed $metadata, BackupHistory $history): array
    {
        if (! is_array($metadata) || ($metadata['format_version'] ?? null) !== 2
            || ($metadata['backup_history_id'] ?? null) !== $history->id
            || ($metadata['database_connections'] ?? null) !== config('backup.backup.source.databases')
            || ($metadata['source_disk'] ?? null) !== 's3'
            || ! is_string($metadata['created_at'] ?? null)
            || ! is_array($metadata['sql_dumps'] ?? null)
            || ! is_array($metadata['migrations'] ?? null)
            || ! array_is_list($metadata['migrations'])
            || $metadata['migrations'] !== DB::table('migrations')->orderBy('migration')->pluck('migration')->all()) {
            throw new RuntimeException('Format atau schema arsip backup tidak kompatibel.');
        }

        $dumps = $metadata['sql_dumps'];
        if (count($dumps) !== 2 || ! is_string($dumps['application'] ?? null)
            || ! is_string($dumps['operational'] ?? null)
            || $dumps['application'] === $dumps['operational']) {
            throw new RuntimeException('Path SQL dump tidak valid.');
        }

        $seen = [];
        $files = ['minio' => [], 'local' => []];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            $normalized = is_string($name) ? str_replace('\\', '/', $name) : '';
            $parts = explode('/', rtrim($normalized, '/'));
            $key = strtolower(rtrim($normalized, '/'));
            if ($normalized === '' || $normalized !== $name || str_starts_with($name, '/')
                || preg_match('/^[A-Za-z]:/', $name) || preg_match('/[\x00-\x1F\x7F]/', $name)
                || preg_match('/[<>:"|?*]/', $name)
                || str_contains($name, '//') || in_array('.', $parts, true) || in_array('..', $parts, true)
                || array_any($parts, fn ($part) => $part === '' || rtrim($part, ' .') !== $part
                    || preg_match('/^(CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])(\..*)?$/i', $part))
                || isset($seen[$key])) {
                throw new RuntimeException('Path arsip backup tidak aman atau duplikat.');
            }
            $seen[$key] = true;
            if (! $zip->getExternalAttributesIndex($index, $opsys, $attributes)) {
                throw new RuntimeException('Atribut file arsip backup tidak dapat dibaca.');
            }
            if (($attributes >> 16 & 0170000) === 0120000) {
                throw new RuntimeException('Symbolic link tidak diizinkan dalam arsip backup.');
            }

            if (str_ends_with($name, '/')) {
                if (! in_array($name, ['db-dumps/', 'minio/', 'storage/', 'storage/app/', 'storage/app/public/'], true)
                    && ! str_starts_with($name, 'minio/')
                    && ! str_starts_with($name, 'storage/app/public/')) {
                    throw new RuntimeException('Arsip backup berisi direktori di luar struktur yang diharapkan.');
                }

                continue;
            }
            if (str_starts_with($name, 'minio/') && strlen($name) > 6) {
                $files['minio'][] = $name;
            } elseif (str_starts_with($name, 'storage/app/public/') && strlen($name) > 19) {
                $files['local'][] = $name;
            } elseif ($name !== 'backup-metadata.json' && ! in_array($name, $dumps, true)) {
                throw new RuntimeException('Arsip backup berisi file di luar struktur yang diharapkan.');
            }
        }

        foreach ($dumps as $path) {
            if (! str_starts_with($path, 'db-dumps/') || ! isset($seen[strtolower($path)]) || ($zip->statName($path)['size'] ?? 0) < 1) {
                throw new RuntimeException('SQL dump aplikasi atau operasional tidak tersedia.');
            }
        }
        if (! isset($seen['backup-metadata.json'])
            || ($metadata['minio_file_count'] ?? null) !== count($files['minio'])
            || ($metadata['local_file_count'] ?? null) !== count($files['local'])
            || ($metadata['file_count'] ?? null) !== count($files['minio']) + count($files['local'])) {
            throw new RuntimeException('Metadata backup tidak sesuai isi arsip.');
        }

        return $files;
    }

    private function extractedPath(array $archive, string $name): string
    {
        if (! preg_match('~^restore/[0-9a-f-]{36}$~', $archive['directory'] ?? '')) {
            throw new RuntimeException('Direktori restore tidak valid.');
        }

        return $archive['directory'].'/extracted/'.$name;
    }

    private function checksum($disk, string $path): string
    {
        $stream = $disk->readStream($path);
        if (! is_resource($stream)) {
            throw new RuntimeException('File restore tidak dapat diverifikasi.');
        }
        try {
            $hash = hash_init('sha256');
            hash_update_stream($hash, $stream);

            return hash_final($hash);
        } finally {
            fclose($stream);
        }
    }

    private function assertLocalTargetPath(string $relative): void
    {
        $disk = Storage::disk('public');
        $root = realpath($disk->path(''));
        $path = $disk->path($relative);
        $parent = dirname($path);
        while (! file_exists($parent)) {
            $parent = dirname($parent);
        }
        $resolved = realpath($parent);
        if ($root === false || $resolved === false
            || ($resolved !== $root && ! str_starts_with($resolved, $root.DIRECTORY_SEPARATOR))
            || is_link($path)) {
            throw new RuntimeException('Path file public restore tidak aman.');
        }
    }

    private function assertSafeToChangeData(Lock $lock): void
    {
        if (! app()->isDownForMaintenance()
            || ! Cache::lock('backup:run', 1)->isOwnedBy($lock->owner())) {
            throw new RuntimeException('Restore memerlukan maintenance mode dan shared lock aktif.');
        }
    }
}
