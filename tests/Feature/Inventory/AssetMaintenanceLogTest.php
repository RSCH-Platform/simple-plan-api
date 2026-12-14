<?php

use App\Enums\AssetCondition;
use App\Enums\MaintenancePeriod;
use App\Enums\MaintenanceStatus;
use App\Models\Asset;
use App\Models\AssetClassification;
use App\Models\AssetCode;
use App\Models\AssetHistory;
use App\Models\AssetItem;
use App\Models\AssetLocation;
use App\Models\AssetMaintenance;
use App\Models\AssetMaintenanceLog;
use App\Models\User;
use Database\Seeders\CorePermissionSeeder;
use Database\Seeders\DomainPermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function createMaintenanceLogTestUser(string $role): User
{
    Role::findOrCreate($role, 'web');
    $user = User::factory()->create([
        'status' => 'active',
        'status_user' => 'Aktif',
    ]);
    $user->assignRole($role);

    return $user;
}

beforeEach(function (): void {
    $this->seed([CorePermissionSeeder::class, DomainPermissionSeeder::class, RoleSeeder::class]);
    $this->superAdmin = createMaintenanceLogTestUser('super-admin');
    $this->petugasTik = createMaintenanceLogTestUser('petugas-tik');
    $this->petugasLain = createMaintenanceLogTestUser('petugas-tik');

    $this->location = AssetLocation::factory()->create(['name' => 'Ruang IT', 'code' => 1]);
    $this->classification = AssetClassification::factory()->create(['name' => 'Alat IT', 'code' => 5]);
    $this->item = AssetItem::factory()->create([
        'asset_classification_id' => $this->classification->id,
        'name' => 'Laptop Petugas',
        'code' => 1,
    ]);

    $this->code = AssetCode::create([
        'asset_classification_id' => $this->classification->id,
        'asset_location_id' => $this->location->id,
        'asset_item_id' => $this->item->id,
        'sequence_number' => 1,
        'full_code' => '5/1/1/1/2026',
    ]);
    $this->asset = Asset::factory()->create(['asset_code_id' => $this->code->id]);
});

test('Petugas yang DITUNJUK berhasil submit log beserta upload foto bukti', function (): void {
    Storage::fake('s3');
    config()->set('filesystems.default', 's3');
    Sanctum::actingAs($this->petugasTik);

    $schedule = AssetMaintenance::create([
        'asset_code_id' => $this->code->id,
        'assigned_officer_id' => $this->petugasTik->id,
        'creator_id' => $this->superAdmin->id,
        'maintenance_type' => 'Pembersihan Debu dan Pasta',
        'period' => MaintenancePeriod::Monthly,
        'next_scheduled_date' => '2026-11-01',
        'status' => MaintenanceStatus::Terjadwal,
        'is_active' => true,
    ]);

    $photo = UploadedFile::fake()->image('bukti_maintenance.jpg', 640, 480);

    $response = $this->postJson("/api/v1/asset-maintenances/{$schedule->id}/logs", [
        'work_description' => 'Pembersihan debu kipas dan pergantian thermal paste',
        'maintenance_result' => 'Suhu laptop kembali dingin dan kipas berputar hening',
        'post_maintenance_condition' => AssetCondition::Good->value,
        'started_at' => '2026-11-01T09:00:00+07:00',
        'completed_at' => '2026-11-01T10:15:00+07:00',
        'photo' => $photo,
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.work_description', 'Pembersihan debu kipas dan pergantian thermal paste')
        ->assertJsonPath('data.scheduled_date', '2026-11-01')
        ->assertJsonPath('data.post_maintenance_condition', AssetCondition::Good->value);

    $log = AssetMaintenanceLog::where('asset_maintenance_id', $schedule->id)->first();
    expect($log)->not->toBeNull()
        ->and($log->proof_photo_object_key)->not->toBeNull()
        ->and($log->proof_photo_original_name)->toBe('bukti_maintenance.jpg')
        ->and($log->started_at->format('Y-m-d H:i:s'))->toBe('2026-11-01 02:00:00');

    $this->assertDatabaseHas('asset_maintenance_logs', [
        'asset_maintenance_id' => $schedule->id,
        'proof_photo_original_name' => 'bukti_maintenance.jpg',
    ]);

    Storage::disk('s3')->assertExists($log->proof_photo_object_key);

    $photoUrl = Storage::temporaryUrl(
        $log->proof_photo_object_key,
        now()->addMinutes((int) config('filesystems.temporary_url_expiration_minutes', 5)),
    );
    expect($response->json('data.proof_photo_url'))
        ->toStartWith('http')
        ->toContain($log->proof_photo_object_key);

    $this->getJson("/api/v1/asset-maintenances/{$schedule->id}")
        ->assertOk()
        ->assertJsonPath('data.logs.0.photo_url', $photoUrl)
        ->assertJsonPath('data.logs.0.proof_photo_url', $photoUrl);
});

test('Petugas LAIN gagal submit log (403 Forbidden)', function (): void {
    Sanctum::actingAs($this->petugasLain);

    $schedule = AssetMaintenance::create([
        'asset_code_id' => $this->code->id,
        'assigned_officer_id' => $this->petugasTik->id,
        'creator_id' => $this->superAdmin->id,
        'maintenance_type' => 'Pembersihan Server',
        'period' => MaintenancePeriod::Monthly,
        'next_scheduled_date' => '2026-11-01',
        'status' => MaintenanceStatus::Terjadwal,
        'is_active' => true,
    ]);

    $response = $this->postJson("/api/v1/asset-maintenances/{$schedule->id}/logs", [
        'work_description' => 'Mencoba mengisi pekerjaan orang lain',
        'maintenance_result' => 'Tidak diizinkan',
        'post_maintenance_condition' => AssetCondition::Good->value,
        'started_at' => '2026-11-01T09:00:00+07:00',
        'completed_at' => '2026-11-01T10:00:00+07:00',
    ]);

    $response->assertForbidden();
    expect(AssetMaintenanceLog::count())->toBe(0);
});

test('Setelah log disubmit, status Jadwal Induk menjadi Selesai selama 24 jam dan next_scheduled_date bertambah sesuai periode', function (): void {
    Sanctum::actingAs($this->petugasTik);

    $schedule = AssetMaintenance::create([
        'asset_code_id' => $this->code->id,
        'assigned_officer_id' => $this->petugasTik->id,
        'creator_id' => $this->superAdmin->id,
        'maintenance_type' => 'Pengecekan Bulanan',
        'period' => MaintenancePeriod::Monthly,
        'next_scheduled_date' => '2026-11-01',
        'status' => MaintenanceStatus::Terlambat,
        'is_active' => true,
    ]);

    $response = $this->postJson("/api/v1/asset-maintenances/{$schedule->id}/logs", [
        'work_description' => 'Pemeriksaan rutin kelayakan hardware',
        'maintenance_result' => 'Semua komponen berfungsi optimal',
        'post_maintenance_condition' => AssetCondition::Good->value,
        'started_at' => '2026-11-05T08:30:00+07:00',
        'completed_at' => '2026-11-05T09:30:00+07:00',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.proof_photo_object_key', null)
        ->assertJsonPath('data.proof_photo_url', null);

    $this->getJson("/api/v1/asset-maintenances/{$schedule->id}")
        ->assertOk()
        ->assertJsonPath('data.logs.0.proof_photo_url', null)
        ->assertJsonPath('data.logs.0.photo_url', null);

    $schedule->refresh();

    // Pastikan status menjadi 'selesai' dan last_executed_at tercatat
    expect($schedule->status)->toBe(MaintenanceStatus::Selesai)
        ->and($schedule->last_executed_at)->not->toBeNull();

    // Pastikan tanggal berikutnya dihitung dari tanggal jadwal lama (2026-11-01 + 1 bulan = 2026-12-01)
    expect($schedule->next_scheduled_date->format('Y-m-d'))->toBe('2026-12-01');

    // Pastikan log menyimpan scheduled_date snapshot dari jadwal lama
    $this->assertDatabaseHas('asset_maintenance_logs', [
        'asset_maintenance_id' => $schedule->id,
        'scheduled_date' => '2026-11-01',
        'work_description' => 'Pemeriksaan rutin kelayakan hardware',
    ]);
});

test('Command maintenance:check-status mengubah status Selesai menjadi Terjadwal setelah 24 jam', function (): void {
    $scheduleRecent = AssetMaintenance::create([
        'asset_code_id' => $this->code->id,
        'assigned_officer_id' => $this->petugasTik->id,
        'creator_id' => $this->superAdmin->id,
        'maintenance_type' => 'Pembersihan Rutin',
        'period' => MaintenancePeriod::Monthly,
        'next_scheduled_date' => now()->addMonth()->toDateString(),
        'status' => MaintenanceStatus::Selesai,
        'last_executed_at' => now()->subHours(12),
        'is_active' => true,
    ]);

    $schedulePast24h = AssetMaintenance::create([
        'asset_code_id' => $this->code->id,
        'assigned_officer_id' => $this->petugasTik->id,
        'creator_id' => $this->superAdmin->id,
        'maintenance_type' => 'Pengecekan Server',
        'period' => MaintenancePeriod::Monthly,
        'next_scheduled_date' => now()->addMonth()->toDateString(),
        'status' => MaintenanceStatus::Selesai,
        'last_executed_at' => now()->subHours(25),
        'is_active' => true,
    ]);

    $this->artisan('maintenance:check-status')
        ->assertSuccessful();

    $scheduleRecent->refresh();
    $schedulePast24h->refresh();

    expect($scheduleRecent->status)->toBe(MaintenanceStatus::Selesai);
    expect($schedulePast24h->status)->toBe(MaintenanceStatus::Terjadwal);
});

test('Eksekusi maintenance dengan post_maintenance_condition berbeda memperbarui assets.condition dan mencatat asset_histories', function (): void {
    Sanctum::actingAs($this->petugasTik);

    $this->asset->update(['condition' => AssetCondition::Good]);

    $schedule = AssetMaintenance::create([
        'asset_code_id' => $this->code->id,
        'assigned_officer_id' => $this->petugasTik->id,
        'creator_id' => $this->superAdmin->id,
        'maintenance_type' => 'Pengecekan Hardware',
        'period' => MaintenancePeriod::Monthly,
        'next_scheduled_date' => '2026-11-01',
        'status' => MaintenanceStatus::Terjadwal,
        'is_active' => true,
    ]);

    $this->postJson("/api/v1/asset-maintenances/{$schedule->id}/logs", [
        'work_description' => 'Pemeriksaan fisik kipas dan port',
        'maintenance_result' => 'Kipas berisik dan salah satu port longgar',
        'post_maintenance_condition' => AssetCondition::LightDamage->value,
        'started_at' => '2026-11-01T09:00:00+07:00',
        'completed_at' => '2026-11-01T10:00:00+07:00',
    ])->assertCreated();

    $this->asset->refresh();
    expect($this->asset->condition)->toBe(AssetCondition::LightDamage);

    $history = AssetHistory::query()->where('asset_id', $this->asset->id)->latest('id')->first();
    expect($history)->not->toBeNull()
        ->and($history->event_type)->toBe('updated')
        ->and($history->old_values)->toBe(['condition' => AssetCondition::Good->value])
        ->and($history->new_values)->toBe(['condition' => AssetCondition::LightDamage->value])
        ->and($history->is_location_change)->toBeFalse()
        ->and($history->changed_by)->toBe($this->petugasTik->id);

    Sanctum::actingAs($this->superAdmin);
    $this->getJson("/api/v1/assets/{$this->asset->id}")
        ->assertOk()
        ->assertJsonPath('data.condition', AssetCondition::LightDamage->value)
        ->assertJsonPath('data.histories.0.event_type', 'updated')
        ->assertJsonPath('data.histories.0.old_values.condition', AssetCondition::Good->value)
        ->assertJsonPath('data.histories.0.new_values.condition', AssetCondition::LightDamage->value)
        ->assertJsonPath('data.histories.0.is_location_change', false)
        ->assertJsonPath('data.histories.0.changed_by_name', $this->petugasTik->name)
        ->assertJsonCount(1, 'data.maintenance_histories');
});

test('Eksekusi maintenance dengan post_maintenance_condition sama tidak membuat entri asset_histories baru', function (): void {
    Sanctum::actingAs($this->petugasTik);

    $this->asset->update(['condition' => AssetCondition::Good]);

    $schedule = AssetMaintenance::create([
        'asset_code_id' => $this->code->id,
        'assigned_officer_id' => $this->petugasTik->id,
        'creator_id' => $this->superAdmin->id,
        'maintenance_type' => 'Pengecekan Rutin',
        'period' => MaintenancePeriod::Monthly,
        'next_scheduled_date' => '2026-11-01',
        'status' => MaintenanceStatus::Terjadwal,
        'is_active' => true,
    ]);

    $this->postJson("/api/v1/asset-maintenances/{$schedule->id}/logs", [
        'work_description' => 'Pembersihan debu',
        'maintenance_result' => 'Kondisi tetap prima',
        'post_maintenance_condition' => AssetCondition::Good->value,
        'started_at' => '2026-11-01T09:00:00+07:00',
        'completed_at' => '2026-11-01T10:00:00+07:00',
    ])->assertCreated();

    $this->asset->refresh();
    expect($this->asset->condition)->toBe(AssetCondition::Good)
        ->and(AssetHistory::query()->where('asset_id', $this->asset->id)->count())->toBe(0);
});
