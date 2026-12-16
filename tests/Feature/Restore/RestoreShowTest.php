<?php

use App\Models\BackupHistory;
use App\Models\RestoreHistory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function actingAsRestoreDetailViewer(bool $superAdmin = true, bool $canAccess = true): User
{
    $user = User::factory()->create();
    if ($superAdmin) {
        $user->assignRole(Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']));
    }
    if ($canAccess) {
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'restores-access', 'guard_name' => 'web']));
    }
    Sanctum::actingAs($user);

    return $user;
}

test('super admin dapat melihat detail restore beserta backup dan hasil rollback', function (): void {
    actingAsRestoreDetailViewer();

    $source = BackupHistory::create(['type' => 'manual', 'status' => 'success',
        'file_name' => 'source.zip', 'disk' => 'backup', 'object_key' => 'private/source.zip', 'file_size' => 1024]);
    $safety = BackupHistory::create(['type' => 'safety', 'status' => 'success',
        'file_name' => 'safety.zip', 'disk' => 'backup', 'object_key' => 'private/safety.zip', 'file_size' => 2048]);
    $started = CarbonImmutable::parse('2026-10-09 01:00:00', 'UTC');
    $finished = $started->addMinutes(5);
    $history = RestoreHistory::create([
        'backup_history_id' => $source->id,
        'safety_backup_history_id' => $safety->id,
        'performed_by_id' => 99999,
        'performed_by_name' => 'Admin Lama',
        'status' => 'failed',
        'current_step' => 'rolling_back',
        'failure_message' => 'Restore gagal pada tahap restoring_database. Periksa log server.',
        'rollback_status' => 'failed',
        'rollback_failure_message' => 'Rollback gagal. Periksa log server.',
        'started_at' => $started,
        'finished_at' => $finished,
    ]);

    $this->getJson("/api/v1/restores/{$history->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $history->id)
        ->assertJsonPath('data.backup_source.id', $source->id)
        ->assertJsonPath('data.backup_source.file_name', 'source.zip')
        ->assertJsonPath('data.safety_backup.id', $safety->id)
        ->assertJsonPath('data.safety_backup.file_name', 'safety.zip')
        ->assertJsonPath('data.performed_by.id', 99999)
        ->assertJsonPath('data.performed_by.name', 'Admin Lama')
        ->assertJsonPath('data.status', 'failed')
        ->assertJsonPath('data.current_step', 'rolling_back')
        ->assertJsonPath('data.rollback_status', 'failed')
        ->assertJsonPath('data.failure_message', 'Restore gagal pada tahap restoring_database. Periksa log server.')
        ->assertJsonPath('data.rollback_failure_message', 'Rollback gagal. Periksa log server.')
        ->assertJsonPath('data.started_at', $started->toJSON())
        ->assertJsonPath('data.finished_at', $finished->toJSON())
        ->assertJsonMissingPath('data.backup_source.object_key')
        ->assertJsonMissingPath('data.safety_backup.object_key')
        ->assertDontSee('MYSQL_PWD')
        ->assertDontSee('private/source.zip');
});

test('pengguna tanpa role atau permission tidak dapat melihat detail restore', function (bool $superAdmin, bool $canAccess): void {
    actingAsRestoreDetailViewer($superAdmin, $canAccess);
    $source = BackupHistory::create(['type' => 'manual', 'status' => 'success']);
    $history = RestoreHistory::create(['backup_history_id' => $source->id, 'status' => 'pending']);

    $this->getJson("/api/v1/restores/{$history->id}")->assertForbidden();
})->with([
    'tanpa role' => [false, true],
    'tanpa permission' => [true, false],
]);

test('pengguna belum masuk tidak dapat melihat detail restore', function (): void {
    $source = BackupHistory::create(['type' => 'manual', 'status' => 'success']);
    $history = RestoreHistory::create(['backup_history_id' => $source->id, 'status' => 'pending']);

    $this->getJson("/api/v1/restores/{$history->id}")->assertUnauthorized();
});

test('histori restore yang tidak ditemukan mengembalikan 404', function (): void {
    actingAsRestoreDetailViewer();

    $this->getJson('/api/v1/restores/999999')
        ->assertNotFound()
        ->assertJsonPath('message', 'Resource not found.');
});

test('detail restore tetap dapat dipolling saat maintenance mode aktif', function (): void {
    actingAsRestoreDetailViewer();
    $source = BackupHistory::create(['type' => 'manual', 'status' => 'success']);
    $history = RestoreHistory::create(['backup_history_id' => $source->id, 'status' => 'processing',
        'current_step' => 'restoring_minio']);

    app()->maintenanceMode()->activate(['time' => now()->timestamp]);
    try {
        $this->getJson("/api/v1/restores/{$history->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'processing')
            ->assertJsonPath('data.current_step', 'restoring_minio');
        $this->getJson('/api/v1/restores')->assertServiceUnavailable();
    } finally {
        app()->maintenanceMode()->deactivate();
    }
});

test('polling saat maintenance tetap membutuhkan autentikasi', function (): void {
    $source = BackupHistory::create(['type' => 'manual', 'status' => 'success']);
    $history = RestoreHistory::create(['backup_history_id' => $source->id, 'status' => 'processing']);

    app()->maintenanceMode()->activate(['time' => now()->timestamp]);
    try {
        $this->getJson("/api/v1/restores/{$history->id}")->assertUnauthorized();
    } finally {
        app()->maintenanceMode()->deactivate();
    }
});

test('pesan kegagalan mentah yang berisi credential tidak ditampilkan', function (): void {
    actingAsRestoreDetailViewer();
    $source = BackupHistory::create(['type' => 'manual', 'status' => 'success']);
    $history = RestoreHistory::create([
        'backup_history_id' => $source->id,
        'status' => 'failed',
        'failure_message' => 'MySQL import failed: MYSQL_PWD=rahasia-db',
        'rollback_status' => 'failed',
        'rollback_failure_message' => 'S3 token=rahasia-storage',
    ]);

    $this->getJson("/api/v1/restores/{$history->id}")
        ->assertOk()
        ->assertJsonPath('data.failure_message', 'Proses restore gagal. Periksa log server.')
        ->assertJsonPath('data.rollback_failure_message', 'Rollback gagal. Periksa log server.')
        ->assertDontSee('rahasia-db')
        ->assertDontSee('rahasia-storage');
});
