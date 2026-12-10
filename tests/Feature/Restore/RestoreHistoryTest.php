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

function actingAsRestoreHistoryViewer(bool $superAdmin = true, bool $canAccess = true): User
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

function createRestoreHistoryAt(BackupHistory $source, string $status, string $createdAt, array $attributes = []): RestoreHistory
{
    $history = RestoreHistory::create([
        'backup_history_id' => $source->id,
        'status' => $status,
        ...$attributes,
    ]);
    $history->created_at = CarbonImmutable::parse($createdAt, 'UTC');
    $history->save();

    return $history;
}

test('super admin dapat melihat histori restore terbaru dengan pagination', function (): void {
    actingAsRestoreHistoryViewer();
    $source = BackupHistory::create(['type' => 'manual', 'status' => 'success']);
    $older = createRestoreHistoryAt($source, 'success', '2026-10-08 01:00:00');
    $sameTimeFirst = createRestoreHistoryAt($source, 'failed', '2026-10-09 01:00:00');
    $sameTimeLatest = createRestoreHistoryAt($source, 'pending', '2026-10-09 01:00:00');

    $this->getJson('/api/v1/restores?per_page=2&page=1')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $sameTimeLatest->id)
        ->assertJsonPath('data.1.id', $sameTimeFirst->id)
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.last_page', 2);

    $this->getJson('/api/v1/restores?per_page=2&page=2')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $older->id)
        ->assertJsonPath('meta.current_page', 2);
});

test('pengguna tanpa role atau permission restore tidak dapat melihat histori', function (bool $superAdmin, bool $canAccess): void {
    actingAsRestoreHistoryViewer($superAdmin, $canAccess);

    $this->getJson('/api/v1/restores')->assertForbidden();
})->with([
    'tanpa role' => [false, true],
    'tanpa permission' => [true, false],
]);

test('pengguna yang belum masuk tidak dapat melihat histori restore', function (): void {
    $this->getJson('/api/v1/restores')->assertUnauthorized();
});

test('histori restore dapat difilter berdasarkan status backup sumber dan tanggal Jakarta', function (): void {
    actingAsRestoreHistoryViewer();
    $source = BackupHistory::create(['type' => 'manual', 'status' => 'success']);
    $otherSource = BackupHistory::create(['type' => 'automatic', 'status' => 'success']);
    $matching = createRestoreHistoryAt($source, 'failed', '2026-10-08 17:00:00');
    createRestoreHistoryAt($source, 'failed', '2026-10-09 17:00:00');
    createRestoreHistoryAt($source, 'success', '2026-10-09 01:00:00');
    createRestoreHistoryAt($otherSource, 'failed', '2026-10-09 01:00:00');

    $this->getJson("/api/v1/restores?status=failed&backup_history_id={$source->id}&start_date=2026-10-09&end_date=2026-10-09")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matching->id)
        ->assertJsonPath('meta.total', 1);
});

test('filter histori restore yang tidak valid mengembalikan 422', function (): void {
    actingAsRestoreHistoryViewer();

    $this->getJson('/api/v1/restores?status=lainnya&backup_history_id=0&start_date=2026-10-10&end_date=2026-10-09&page=0&per_page=101')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status', 'backup_history_id', 'end_date', 'page', 'per_page']);
});

test('histori menampilkan backup sumber safety backup dan status proses', function (): void {
    actingAsRestoreHistoryViewer();
    $source = BackupHistory::create(['type' => 'manual', 'status' => 'success',
        'file_name' => 'source.zip', 'disk' => 'backup', 'object_key' => 'backups/source.zip', 'file_size' => 1024]);
    $safety = BackupHistory::create(['type' => 'safety', 'status' => 'success',
        'file_name' => 'safety.zip', 'disk' => 'backup', 'object_key' => 'backups/safety.zip', 'file_size' => 2048]);
    $started = CarbonImmutable::parse('2026-10-09 01:00:00', 'UTC');
    $finished = $started->addMinutes(5);
    $history = createRestoreHistoryAt($source, 'failed', '2026-10-09 01:00:00', [
        'safety_backup_history_id' => $safety->id,
        'current_step' => 'rolling_back',
        'rollback_status' => 'failed',
        'failure_message' => 'Restore gagal.',
        'rollback_failure_message' => 'Rollback gagal.',
        'started_at' => $started,
        'finished_at' => $finished,
    ]);

    $this->getJson('/api/v1/restores')
        ->assertOk()
        ->assertJsonPath('data.0.id', $history->id)
        ->assertJsonPath('data.0.backup_source.id', $source->id)
        ->assertJsonPath('data.0.backup_source.file_name', 'source.zip')
        ->assertJsonPath('data.0.safety_backup.id', $safety->id)
        ->assertJsonPath('data.0.safety_backup.file_name', 'safety.zip')
        ->assertJsonPath('data.0.status', 'failed')
        ->assertJsonPath('data.0.current_step', 'rolling_back')
        ->assertJsonPath('data.0.rollback_status', 'failed')
        ->assertJsonPath('data.0.failure_message', 'Restore gagal.')
        ->assertJsonPath('data.0.rollback_failure_message', 'Rollback gagal.')
        ->assertJsonPath('data.0.started_at', $started->toJSON())
        ->assertJsonPath('data.0.finished_at', $finished->toJSON())
        ->assertJsonMissingPath('data.0.backup_source.object_key');
});

test('snapshot nama pelaku tetap tampil setelah pengguna dihapus', function (): void {
    actingAsRestoreHistoryViewer();
    $actor = User::factory()->create(['name' => 'Admin Lama']);
    $source = BackupHistory::create(['type' => 'manual', 'status' => 'success']);
    $history = createRestoreHistoryAt($source, 'success', '2026-10-09 01:00:00', [
        'performed_by_id' => $actor->id,
        'performed_by_name' => $actor->name,
    ]);
    $actor->delete();

    $this->getJson('/api/v1/restores')
        ->assertOk()
        ->assertJsonPath('data.0.id', $history->id)
        ->assertJsonPath('data.0.performed_by.id', $actor->id)
        ->assertJsonPath('data.0.performed_by.name', 'Admin Lama')
        ->assertJsonPath('data.0.safety_backup', null);
});
