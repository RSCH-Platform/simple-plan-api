<?php

use App\Jobs\RunBackup;
use App\Models\BackupHistory;
use App\Services\BackupExecutionService;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Queue::fake();
    Storage::fake('backup');
    Storage::fake('backup_temp');
});

test('execution service menyimpan arsip, memperbarui histori, dan membersihkan file sementara tanpa dispatch job', function (): void {
    $history = BackupHistory::create(['type' => 'manual', 'status' => 'pending']);
    $history->setConnection('sqlite');
    Storage::disk('backup_temp')->put('temp/minio/example.txt', 'temporary');
    config()->set('filesystems.default', 's3');
    config()->set('filesystems.disks.s3.bucket', 'application-test');
    config()->set('filesystems.disks.backup.bucket', 'backup-test');

    Artisan::shouldReceive('call')->once()->with('backup:run', Mockery::on(function (array $options) use ($history): bool {
        expect($history->refresh()->status)->toBe('processing');
        expect($history->started_at)->not->toBeNull();

        $key = trim((string) config('backup.backup.name'), '/').'/'
            .config('backup.backup.destination.filename_prefix', '').$options['--filename'];
        Storage::disk('backup')->put($key, 'archive contents');

        return $options['--only-to-disk'] === 'backup' && $options['--disable-notifications'] === true;
    }))->andReturn(0);

    config()->set('database.default', 'mysql');
    try {
        app(BackupExecutionService::class)->execute($history);
    } finally {
        config()->set('database.default', 'sqlite');
    }

    $history->refresh();
    expect($history->status)->toBe('success')
        ->and($history->file_size)->toBe(strlen('archive contents'))
        ->and($history->disk)->toBe('backup')
        ->and($history->finished_at)->not->toBeNull()
        ->and(Storage::disk('backup')->exists($history->object_key))->toBeTrue()
        ->and(Storage::disk('backup_temp')->exists('temp/minio/example.txt'))->toBeFalse();
    Queue::assertNothingPushed();
});

test('execution service menandai kegagalan dan tetap membersihkan file sementara', function (): void {
    $history = BackupHistory::create(['type' => 'manual', 'status' => 'pending']);
    $history->setConnection('sqlite');
    Storage::disk('backup_temp')->put('temp/minio/example.txt', 'temporary');
    config()->set('filesystems.default', 's3');
    config()->set('filesystems.disks.s3.bucket', 'application-test');
    config()->set('filesystems.disks.backup.bucket', 'backup-test');
    Artisan::shouldReceive('call')->once()->andReturn(1);

    config()->set('database.default', 'mysql');
    try {
        expect(fn () => app(BackupExecutionService::class)->execute($history))->toThrow(RuntimeException::class);
    } finally {
        config()->set('database.default', 'sqlite');
    }

    $history->refresh();
    expect($history->status)->toBe('failed')
        ->and($history->started_at)->not->toBeNull()
        ->and($history->finished_at)->not->toBeNull()
        ->and($history->failure_message)->toBe('Proses backup gagal. Periksa log server.')
        ->and(Storage::disk('backup_temp')->exists('temp/minio/example.txt'))->toBeFalse();
    Queue::assertNothingPushed();
});

test('job melepaskan lock setelah eksekusi berhasil atau gagal', function (bool $fails): void {
    $history = BackupHistory::create(['type' => 'manual', 'status' => 'pending']);
    $execution = Mockery::mock(BackupExecutionService::class);
    $execution->shouldReceive('execute')->once()->andReturnUsing(function (BackupHistory $target) use ($fails): void {
        $target->update(['status' => 'processing', 'started_at' => now()]);
        if ($fails) {
            throw new RuntimeException('Simulated backup error');
        }
        $target->update(['status' => 'success', 'finished_at' => now()]);
    });

    $job = new RunBackup($history->id);
    if ($fails) {
        expect(fn () => $job->handle($execution, app(BackupService::class)))->toThrow(RuntimeException::class);
    } else {
        $job->handle($execution, app(BackupService::class));
    }

    expect($history->refresh()->status)->toBe($fails ? 'failed' : 'success');
    $lock = Cache::lock('backup:run', 10);
    expect($lock->get())->toBeTrue();
    $lock->release();
    Queue::assertNothingPushed();
})->with([
    'berhasil' => false,
    'gagal' => true,
]);
