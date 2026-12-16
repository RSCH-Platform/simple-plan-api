<?php

use App\Jobs\RunRestore;
use App\Models\BackupHistory;
use App\Models\RestoreHistory;
use App\Models\User;
use App\Services\RestoreArchiveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Queue::fake();
    Storage::fake('backup');
});

function actingAsRestoreCreator(bool $superAdmin = true, bool $permission = true): User
{
    $user = User::factory()->create();
    if ($superAdmin) {
        $user->assignRole(Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']));
    }
    if ($permission) {
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'restores-create', 'guard_name' => 'web']));
    }
    Sanctum::actingAs($user);

    return $user;
}

function createRestoreSourceBackup(string $status = 'success', bool $available = true): BackupHistory
{
    $key = 'simple-plan/restore-source.zip';
    if ($available) {
        Storage::disk('backup')->put($key, 'archive');
    }

    return BackupHistory::create([
        'type' => 'manual',
        'status' => $status,
        'disk' => $available ? 'backup' : null,
        'object_key' => $available ? $key : null,
        'file_name' => 'restore-source.zip',
        'file_size' => 7,
    ]);
}

function mockValidRestoreArchive(): void
{
    $archive = Mockery::mock(RestoreArchiveService::class);
    $archive->shouldReceive('prepare')->once()->andReturn(['directory' => 'restore/test']);
    $archive->shouldReceive('cleanup')->once()->with(['directory' => 'restore/test']);
    app()->instance(RestoreArchiveService::class, $archive);
}

test('super admin dapat mengantrekan restore dengan histori pending dan snapshot pelaku', function (): void {
    $actor = actingAsRestoreCreator();
    $source = createRestoreSourceBackup();
    mockValidRestoreArchive();

    $response = $this->postJson('/api/v1/restores', [
        'backup_history_id' => $source->id,
        'confirmation' => 'RESTORE',
    ])->assertAccepted()
        ->assertJsonPath('data.backup_history_id', $source->id)
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.current_step', null)
        ->assertJsonPath('data.performed_by.name', $actor->name);

    $history = RestoreHistory::sole();
    expect($response->json('data.id'))->toBe($history->id)
        ->and($history->performed_by_id)->toBe($actor->id)
        ->and($history->performed_by_name)->toBe($actor->name)
        ->and($history->safety_backup_history_id)->toBeNull();

    Queue::assertPushed(RunRestore::class, fn (RunRestore $job) => $job->restoreHistoryId === $history->id
        && $job->connection === 'backup' && $job->queue === 'backups');
    Queue::assertPushedOnce(RunRestore::class);
});

test('pengguna tanpa role atau permission restore ditolak', function (bool $superAdmin, bool $permission): void {
    actingAsRestoreCreator($superAdmin, $permission);
    $source = createRestoreSourceBackup();

    $this->postJson('/api/v1/restores', ['backup_history_id' => $source->id, 'confirmation' => 'RESTORE'])
        ->assertForbidden();
    $this->assertDatabaseCount('restore_histories', 0);
    Queue::assertNothingPushed();
})->with([[false, true], [true, false]]);

test('confirmation yang salah atau kosong ditolak', function (?string $confirmation): void {
    actingAsRestoreCreator();
    $source = createRestoreSourceBackup();

    $this->postJson('/api/v1/restores', ['backup_history_id' => $source->id, 'confirmation' => $confirmation])
        ->assertUnprocessable();
    $this->assertDatabaseCount('restore_histories', 0);
    Queue::assertNothingPushed();
})->with(['salah' => 'CONFIRM', 'kosong' => null]);

test('backup gagal atau arsip yang sudah dihapus ditolak', function (string $status, bool $available, int $expected): void {
    actingAsRestoreCreator();
    $source = createRestoreSourceBackup($status, $available);

    $this->postJson('/api/v1/restores', ['backup_history_id' => $source->id, 'confirmation' => 'RESTORE'])
        ->assertStatus($expected);
    $this->assertDatabaseCount('restore_histories', 0);
    Queue::assertNothingPushed();
})->with([
    'backup gagal' => ['failed', true, 409],
    'arsip dihapus' => ['success', false, 404],
]);

test('arsip format lama ditolak sebelum histori dibuat', function (): void {
    actingAsRestoreCreator();
    $source = createRestoreSourceBackup();
    $archive = Mockery::mock(RestoreArchiveService::class);
    $archive->shouldReceive('prepare')->once()->andThrow(new RuntimeException('Format lama.'));
    app()->instance(RestoreArchiveService::class, $archive);

    $this->postJson('/api/v1/restores', ['backup_history_id' => $source->id, 'confirmation' => 'RESTORE'])
        ->assertConflict();
    $this->assertDatabaseCount('restore_histories', 0);
    Queue::assertNothingPushed();
});

test('backup pending atau processing menghalangi pengajuan restore', function (string $status): void {
    actingAsRestoreCreator();
    $source = createRestoreSourceBackup();
    mockValidRestoreArchive();
    BackupHistory::create(['type' => 'automatic', 'status' => $status]);

    $this->postJson('/api/v1/restores', ['backup_history_id' => $source->id, 'confirmation' => 'RESTORE'])
        ->assertConflict();
    $this->assertDatabaseCount('restore_histories', 0);
    Queue::assertNothingPushed();
})->with(['pending', 'processing']);

test('restore atau rollback aktif serta kondisi pemulihan tidak aman menghalangi restore baru', function (array $state): void {
    actingAsRestoreCreator();
    $source = createRestoreSourceBackup();
    mockValidRestoreArchive();
    RestoreHistory::create(['backup_history_id' => $source->id, ...$state]);

    $this->postJson('/api/v1/restores', ['backup_history_id' => $source->id, 'confirmation' => 'RESTORE'])
        ->assertConflict();
    $this->assertDatabaseCount('restore_histories', 1);
    Queue::assertNothingPushed();
})->with([
    'restore pending' => [['status' => 'pending']],
    'restore processing' => [['status' => 'processing']],
    'rollback processing' => [['status' => 'failed', 'current_step' => 'rolling_back', 'rollback_status' => 'processing']],
    'rollback gagal' => [['status' => 'failed', 'current_step' => 'rolling_back', 'rollback_status' => 'failed']],
    'pemulihan tidak aman' => [['status' => 'failed', 'current_step' => 'restoring_database']],
]);

test('shared lock yang sedang dipakai menolak restore baru', function (): void {
    actingAsRestoreCreator();
    $source = createRestoreSourceBackup();
    mockValidRestoreArchive();
    $lock = Cache::lock('backup:run', 10);
    expect($lock->get())->toBeTrue();
    try {
        $this->postJson('/api/v1/restores', ['backup_history_id' => $source->id, 'confirmation' => 'RESTORE'])
            ->assertConflict();
    } finally {
        $lock->release();
    }
    Queue::assertNothingPushed();
});

test('arsip sumber dan safety backup yang digunakan restore aktif tidak dapat dihapus', function (string $reference): void {
    $actor = actingAsRestoreCreator();
    $actor->givePermissionTo(Permission::firstOrCreate(['name' => 'backups-delete', 'guard_name' => 'web']));
    $source = createRestoreSourceBackup();
    $safety = BackupHistory::create(['type' => 'safety', 'status' => 'success', 'disk' => 'backup',
        'object_key' => 'simple-plan/safety.zip', 'file_name' => 'safety.zip', 'file_size' => 6]);
    Storage::disk('backup')->put($safety->object_key, 'safety');
    RestoreHistory::create(['backup_history_id' => $source->id, 'safety_backup_history_id' => $safety->id,
        'status' => 'processing']);
    $backup = $reference === 'source' ? $source : $safety;

    $this->deleteJson("/api/v1/backups/{$backup->id}")->assertConflict();
    Storage::disk('backup')->assertExists($backup->object_key);
    Queue::assertNothingPushed();
})->with(['source', 'safety']);
