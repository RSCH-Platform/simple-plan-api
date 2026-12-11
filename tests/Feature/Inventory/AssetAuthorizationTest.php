<?php

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetClassification;
use App\Models\AssetItem;
use App\Models\AssetLocation;
use App\Models\User;
use Database\Seeders\CorePermissionSeeder;
use Database\Seeders\DomainPermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([CorePermissionSeeder::class, DomainPermissionSeeder::class, RoleSeeder::class]);

    $this->location = AssetLocation::factory()->create(['name' => 'Ruang Operasional']);
    $this->classIt = AssetClassification::factory()->create(['name' => 'Alat IT']);
    $this->classSarpras = AssetClassification::factory()->create(['name' => 'Alat Sarpras']);
    $this->classSanitasi = AssetClassification::factory()->create(['name' => 'Fasilitas Sanitasi']);

    $this->itemIt = AssetItem::factory()->create([
        'asset_classification_id' => $this->classIt->id,
        'name' => 'Laptop Operasional',
    ]);
    $this->itemSarpras = AssetItem::factory()->create([
        'asset_classification_id' => $this->classSarpras->id,
        'name' => 'AC Split',
    ]);
    $this->itemSanitasi = AssetItem::factory()->create([
        'asset_classification_id' => $this->classSanitasi->id,
        'name' => 'Pompa Sanitasi',
    ]);

    $this->assetIt = Asset::factory()->forInventory($this->classIt, $this->location, $this->itemIt)->create([
        'detail_item' => 'ThinkPad L14',
        'notes' => 'Catatan internal IT',
    ]);
    $this->assetSarpras = Asset::factory()->forInventory($this->classSarpras, $this->location, $this->itemSarpras)->create([
        'detail_item' => 'Daikin 2 PK',
        'notes' => 'Catatan internal Sarpras',
    ]);
    $this->assetSanitasi = Asset::factory()->forInventory($this->classSanitasi, $this->location, $this->itemSanitasi)->create([
        'detail_item' => 'Grundfos',
    ]);
});

function actingAsInventoryRole(string $roleName): User
{
    $user = User::factory()->create();
    $user->assignRole($roleName);
    Sanctum::actingAs($user);

    return $user;
}

function inventoryCreatePayload(AssetClassification $classification, AssetLocation $location, AssetItem $item): array
{
    return [
        'asset_classification_id' => $classification->id,
        'asset_location_id' => $location->id,
        'asset_item_id' => $item->id,
        'purchase_year' => 2026,
        'serial_number' => 'SN-AUTH-'.uniqid(),
        'detail_item' => 'Unit Baru',
        'status' => AssetStatus::InUse->value,
        'condition' => AssetCondition::Good->value,
    ];
}

test('super-admin memiliki akses penuh ke seluruh fitur inventaris lintas klasifikasi', function (): void {
    actingAsInventoryRole('super-admin');

    $ids = collect($this->getJson('/api/v1/assets')->assertOk()->json('data'))->pluck('id');
    expect($ids)->toContain($this->assetIt->id, $this->assetSarpras->id, $this->assetSanitasi->id);

    $this->getJson('/api/v1/assets/generate-number?'.http_build_query([
        'asset_classification_id' => $this->classIt->id,
        'asset_location_id' => $this->location->id,
        'asset_item_id' => $this->itemIt->id,
        'year' => 2026,
    ]))->assertOk();

    $this->postJson('/api/v1/assets', inventoryCreatePayload($this->classIt, $this->location, $this->itemIt))->assertCreated();
    $this->postJson('/api/v1/assets', inventoryCreatePayload($this->classSarpras, $this->location, $this->itemSarpras))->assertCreated();

    $this->putJson("/api/v1/assets/{$this->assetIt->id}", ['detail_item' => 'Updated IT'])->assertOk();
    $this->putJson("/api/v1/assets/{$this->assetSarpras->id}", ['detail_item' => 'Updated Sarpras'])->assertOk();

    $this->get("/api/v1/assets/{$this->assetIt->id}/qr")->assertOk();
    $this->get("/api/v1/assets/{$this->assetIt->id}/label?format=html")->assertOk();
    $this->getJson('/api/v1/asset-classifications')->assertOk();
    $this->postJson('/api/v1/asset-locations', ['name' => 'Gudang Baru SA'])->assertCreated();

    $this->getJson('/api/v1/reports/inventory')->assertOk()
        ->assertJsonPath('data.summary.total_aset', 5);

    $this->deleteJson("/api/v1/assets/{$this->assetIt->id}")->assertOk();
    $this->deleteJson("/api/v1/assets/{$this->assetSarpras->id}")->assertOk();
});

test('petugas-tik dapat melihat semua klasifikasi aset & QR, tetapi update dan print-label hanya untuk Alat IT serta diblokir dari create, delete, dan laporan', function (): void {
    actingAsInventoryRole('petugas-tik');

    // List menampilkan seluruh klasifikasi (IT maupun non-IT)
    $ids = collect($this->getJson('/api/v1/assets')->assertOk()->json('data'))->pluck('id');
    expect($ids)->toContain($this->assetIt->id, $this->assetSarpras->id, $this->assetSanitasi->id);

    // Aset IT diizinkan: detail, UID, QR, label HTML, update
    $this->getJson("/api/v1/assets/{$this->assetIt->id}")->assertOk();
    $this->getJson("/api/v1/assets/uid/{$this->assetIt->asset_uid}")->assertOk();
    $this->get("/api/v1/assets/{$this->assetIt->id}/qr")->assertOk();
    $this->get("/api/v1/assets/{$this->assetIt->id}/label?format=html")->assertOk();
    $this->putJson("/api/v1/assets/{$this->assetIt->id}", ['detail_item' => 'ThinkPad Updated'])->assertOk();

    // Aset non-IT diizinkan untuk baca detail, scan UID, dan lihat QR
    $this->getJson("/api/v1/assets/{$this->assetSarpras->id}")->assertOk();
    $this->getJson("/api/v1/assets/{$this->assetSanitasi->id}")->assertOk();
    $this->getJson("/api/v1/assets/uid/{$this->assetSarpras->asset_uid}")->assertOk();
    $this->get("/api/v1/assets/{$this->assetSarpras->id}/qr")->assertOk();
    $this->get("/api/v1/assets/{$this->assetSanitasi->id}/qr")->assertOk();

    // Master data read & manage diizinkan
    $this->getJson('/api/v1/asset-classifications')->assertOk();
    $this->postJson('/api/v1/asset-locations', ['name' => 'Ruang Server Baru'])->assertCreated();

    // Create, generate-number, dan delete aset diblokir 403 (bahkan untuk Alat IT)
    $this->getJson('/api/v1/assets/generate-number?'.http_build_query([
        'asset_classification_id' => $this->classIt->id,
        'asset_location_id' => $this->location->id,
        'asset_item_id' => $this->itemIt->id,
        'year' => 2026,
    ]))->assertForbidden();
    $this->postJson('/api/v1/assets', inventoryCreatePayload($this->classIt, $this->location, $this->itemIt))->assertForbidden();
    $this->deleteJson("/api/v1/assets/{$this->assetIt->id}")->assertForbidden();

    // Cetak label & Cross-domain mutation ke aset non-IT tetap diblokir 403
    $this->get("/api/v1/assets/{$this->assetSarpras->id}/label?format=html")->assertForbidden();
    $this->postJson('/api/v1/assets', inventoryCreatePayload($this->classSarpras, $this->location, $this->itemSarpras))->assertForbidden();
    $this->putJson("/api/v1/assets/{$this->assetSarpras->id}", ['detail_item' => 'Hack Sarpras'])->assertForbidden();
    $this->putJson("/api/v1/assets/{$this->assetIt->id}", [
        'asset_classification_id' => $this->classSarpras->id,
        'asset_item_id' => $this->itemSarpras->id,
    ])->assertForbidden();
    $this->deleteJson("/api/v1/assets/{$this->assetSarpras->id}")->assertForbidden();

    // Export label bulk dengan ID aset non-IT diblokir 403
    $this->postJson('/api/v1/asset-label-exports', [
        'selection_mode' => 'selected',
        'asset_ids' => [$this->assetSarpras->id],
        'width_mm' => 90,
        'height_mm' => 50,
    ])->assertForbidden();

    // Laporan inventaris diblokir (tidak punya inventory-reports-read)
    $this->getJson('/api/v1/reports/inventory')->assertForbidden();
    $this->getJson('/api/v1/reports/inventory/export?format=xlsx')->assertForbidden();
});

test('koordinator-sarpras dan petugas-sarpras dapat melihat semua klasifikasi aset & QR, tetapi cetak label, mutasi, dan laporan tetap terbatas pada non-Alat IT', function (string $role): void {
    actingAsInventoryRole($role);

    // List menampilkan seluruh klasifikasi (termasuk Alat IT, Alat Sarpras, dan Fasilitas Sanitasi)
    $ids = collect($this->getJson('/api/v1/assets')->assertOk()->json('data'))->pluck('id');
    expect($ids)->toContain($this->assetIt->id, $this->assetSarpras->id, $this->assetSanitasi->id);

    // Non-IT diizinkan: detail, QR, label HTML, update
    $this->getJson("/api/v1/assets/{$this->assetSarpras->id}")->assertOk();
    $this->getJson("/api/v1/assets/{$this->assetSanitasi->id}")->assertOk();
    $this->get("/api/v1/assets/{$this->assetSarpras->id}/qr")->assertOk();
    $this->get("/api/v1/assets/{$this->assetSarpras->id}/label?format=html")->assertOk();
    $this->putJson("/api/v1/assets/{$this->assetSarpras->id}", ['detail_item' => 'AC Updated'])->assertOk();

    // Alat IT diizinkan untuk baca detail, scan UID, dan lihat QR
    $this->getJson("/api/v1/assets/{$this->assetIt->id}")->assertOk();
    $this->getJson("/api/v1/assets/uid/{$this->assetIt->asset_uid}")->assertOk();
    $this->get("/api/v1/assets/{$this->assetIt->id}/qr")->assertOk();

    // Master data diizinkan
    $this->getJson('/api/v1/asset-items')->assertOk();
    $this->postJson('/api/v1/asset-locations', ['name' => 'Gudang '.$role])->assertCreated();

    // Cetak label & Cross-domain mutation ke Alat IT tetap diblokir 403
    $this->get("/api/v1/assets/{$this->assetIt->id}/label?format=html")->assertForbidden();
    $this->postJson('/api/v1/asset-label-exports', [
        'selection_mode' => 'selected',
        'asset_ids' => [$this->assetIt->id],
        'width_mm' => 90,
        'height_mm' => 50,
    ])->assertForbidden();
    $this->postJson('/api/v1/assets', inventoryCreatePayload($this->classIt, $this->location, $this->itemIt))->assertForbidden();
    $this->putJson("/api/v1/assets/{$this->assetIt->id}", ['detail_item' => 'Hack IT'])->assertForbidden();
    $this->putJson("/api/v1/assets/{$this->assetSarpras->id}", [
        'asset_classification_id' => $this->classIt->id,
        'asset_item_id' => $this->itemIt->id,
    ])->assertForbidden();
    $this->deleteJson("/api/v1/assets/{$this->assetIt->id}")->assertForbidden();

    // Create, generate-number, delete, dan laporan: hanya koordinator-sarpras yang diizinkan
    $generateQuery = http_build_query([
        'asset_classification_id' => $this->classSarpras->id,
        'asset_location_id' => $this->location->id,
        'asset_item_id' => $this->itemSarpras->id,
        'year' => 2026,
    ]);

    if ($role === 'koordinator-sarpras') {
        $this->getJson('/api/v1/assets/generate-number?'.$generateQuery)->assertOk();
        $this->postJson('/api/v1/assets', inventoryCreatePayload($this->classSarpras, $this->location, $this->itemSarpras))->assertCreated();
        $this->getJson('/api/v1/reports/inventory')->assertOk()
            ->assertJsonPath('data.summary.total_aset', 3); // 2 awal non-IT + 1 baru dibuat
        $this->getJson('/api/v1/reports/inventory?classification_id='.$this->classIt->id)->assertForbidden();
        $this->getJson('/api/v1/reports/inventory/export?format=xlsx&classification_id='.$this->classIt->id)->assertForbidden();
        $this->getJson('/api/v1/reports/inventory/export?format=pdf&classification_id='.$this->classIt->id)->assertForbidden();
        $this->deleteJson("/api/v1/assets/{$this->assetSarpras->id}")->assertOk();
    } else {
        $this->getJson('/api/v1/assets/generate-number?'.$generateQuery)->assertForbidden();
        $this->postJson('/api/v1/assets', inventoryCreatePayload($this->classSarpras, $this->location, $this->itemSarpras))->assertForbidden();
        $this->getJson('/api/v1/reports/inventory')->assertForbidden();
        $this->deleteJson("/api/v1/assets/{$this->assetSarpras->id}")->assertForbidden();
    }
})->with(['koordinator-sarpras', 'petugas-sarpras']);

test('management memiliki akses read-only penuh seluruh klasifikasi, master data, dan laporan, tetapi diblokir dari write, delete, dan label', function (): void {
    actingAsInventoryRole('management');

    // Read semua klasifikasi & master data & QR & report
    $ids = collect($this->getJson('/api/v1/assets')->assertOk()->json('data'))->pluck('id');
    expect($ids)->toContain($this->assetIt->id, $this->assetSarpras->id, $this->assetSanitasi->id);

    $this->getJson("/api/v1/assets/{$this->assetIt->id}")->assertOk();
    $this->getJson("/api/v1/assets/{$this->assetSarpras->id}")->assertOk();
    $this->get("/api/v1/assets/{$this->assetIt->id}/qr")->assertOk();
    $this->getJson('/api/v1/asset-classifications')->assertOk();
    $this->getJson('/api/v1/asset-locations')->assertOk();
    $this->getJson('/api/v1/asset-items')->assertOk();
    $this->getJson('/api/v1/reports/inventory')->assertOk()
        ->assertJsonPath('data.summary.total_aset', 3);

    // Diblokir dari create, generate-number, update, delete, label (semua format), bulk export, master write
    $this->getJson('/api/v1/assets/generate-number?'.http_build_query([
        'asset_classification_id' => $this->classIt->id,
        'asset_location_id' => $this->location->id,
        'asset_item_id' => $this->itemIt->id,
        'year' => 2026,
    ]))->assertForbidden();
    $this->postJson('/api/v1/assets', inventoryCreatePayload($this->classIt, $this->location, $this->itemIt))->assertForbidden();
    $this->putJson("/api/v1/assets/{$this->assetIt->id}", ['detail_item' => 'Ubah'])->assertForbidden();
    $this->deleteJson("/api/v1/assets/{$this->assetIt->id}")->assertForbidden();
    $this->get("/api/v1/assets/{$this->assetIt->id}/label?format=html")->assertForbidden();
    $this->get("/api/v1/assets/{$this->assetIt->id}/label?format=pdf")->assertForbidden();
    $this->postJson('/api/v1/asset-label-exports', [
        'selection_mode' => 'selected',
        'asset_ids' => [999999],
        'width_mm' => 90,
        'height_mm' => 50,
    ])->assertForbidden(); // 403 sebelum validasi exists (mencegah ID enumeration)
    $this->postJson('/api/v1/asset-classifications', ['name' => 'Baru'])->assertForbidden();
    $this->putJson("/api/v1/asset-classifications/{$this->classIt->id}", ['name' => 'Ubah'])->assertForbidden();
});

test('role user memiliki akses read-only aset, QR, master data, dan search tiket, tetapi diblokir dari write, delete, label, dan laporan', function (): void {
    actingAsInventoryRole('user');

    // Read-only seluruh klasifikasi aset, detail, UID, QR, dan master data referensi
    $ids = collect($this->getJson('/api/v1/assets')->assertOk()->json('data'))->pluck('id');
    expect($ids)->toContain($this->assetIt->id, $this->assetSarpras->id, $this->assetSanitasi->id);

    $this->getJson("/api/v1/assets/{$this->assetIt->id}")->assertOk();
    $this->getJson("/api/v1/assets/{$this->assetSarpras->id}")->assertOk();
    $this->getJson("/api/v1/assets/uid/{$this->assetIt->asset_uid}")->assertOk();
    $this->get("/api/v1/assets/{$this->assetIt->id}/qr")->assertOk();
    $this->getJson('/api/v1/asset-classifications')->assertOk();
    $this->getJson("/api/v1/asset-classifications/{$this->classIt->id}")->assertOk();
    $this->getJson('/api/v1/asset-locations')->assertOk();
    $this->getJson("/api/v1/asset-locations/{$this->location->id}")->assertOk();
    $this->getJson('/api/v1/asset-items')->assertOk();
    $this->getJson("/api/v1/asset-items/{$this->itemIt->id}")->assertOk();

    // Diblokir dari generate-number, create, update, delete, label (semua format), bulk export, master write, dan laporan
    $this->getJson('/api/v1/assets/generate-number?'.http_build_query([
        'asset_classification_id' => $this->classIt->id,
        'asset_location_id' => $this->location->id,
        'asset_item_id' => $this->itemIt->id,
        'year' => 2026,
    ]))->assertForbidden();
    $this->postJson('/api/v1/assets', inventoryCreatePayload($this->classIt, $this->location, $this->itemIt))->assertForbidden();
    $this->putJson("/api/v1/assets/{$this->assetIt->id}", ['detail_item' => 'Ubah'])->assertForbidden();
    $this->postJson("/api/v1/assets/{$this->assetIt->id}", ['detail_item' => 'Ubah'])->assertForbidden();
    $this->deleteJson("/api/v1/assets/{$this->assetIt->id}")->assertForbidden();
    $this->get("/api/v1/assets/{$this->assetIt->id}/label?format=html")->assertForbidden();
    $this->get("/api/v1/assets/{$this->assetIt->id}/label?format=png")->assertForbidden();
    $this->get("/api/v1/assets/{$this->assetIt->id}/label?format=pdf")->assertForbidden();
    $this->postJson('/api/v1/asset-label-exports', [
        'selection_mode' => 'selected',
        'asset_ids' => [$this->assetIt->id],
        'width_mm' => 90,
        'height_mm' => 50,
    ])->assertForbidden();
    $this->postJson('/api/v1/asset-classifications', ['name' => 'Klasifikasi User'])->assertForbidden();
    $this->putJson("/api/v1/asset-classifications/{$this->classIt->id}", ['name' => 'Ubah Klasifikasi'])->assertForbidden();
    $this->postJson('/api/v1/asset-locations', ['name' => 'Lokasi User'])->assertForbidden();
    $this->putJson("/api/v1/asset-locations/{$this->location->id}", ['name' => 'Ubah Lokasi'])->assertForbidden();
    $this->postJson('/api/v1/asset-items', ['asset_classification_id' => $this->classIt->id, 'name' => 'Item User'])->assertForbidden();
    $this->putJson("/api/v1/asset-items/{$this->itemIt->id}", ['name' => 'Ubah Item'])->assertForbidden();
    $this->getJson('/api/v1/reports/inventory')->assertForbidden();
    $this->getJson('/api/v1/reports/inventory/export?format=xlsx')->assertForbidden();

    // Endpoint pencarian tiket tetap bisa diakses dan menampilkan lintas klasifikasi secara ringkas
    $searchResponse = $this->getJson("/api/v1/assets/search?location_id={$this->location->id}")->assertOk();
    $searchIds = collect($searchResponse->json('data'))->pluck('id');
    expect($searchIds)->toContain($this->assetIt->id, $this->assetSarpras->id, $this->assetSanitasi->id);

    $firstItem = $searchResponse->json('data.0');
    expect($firstItem)->toHaveKeys(['id', 'asset_uid', 'asset_code', 'detail_item', 'brand', 'serial_number', 'status', 'condition'])
        ->and($firstItem)->not->toHaveKeys(['notes', 'calibration_document', 'invoice_document', 'warranty_until']);
});

test('custom role yang diberi Spatie permission inventaris dapat mengakses endpoint sesuai izinnya', function (): void {
    $customRole = Role::create(['name' => 'auditor-aset', 'guard_name' => 'web']);
    $customRole->givePermissionTo(['assets-read', 'asset-masters-read', 'inventory-reports-read']);

    actingAsInventoryRole('auditor-aset');

    $ids = collect($this->getJson('/api/v1/assets')->assertOk()->json('data'))->pluck('id');
    expect($ids)->toContain($this->assetIt->id, $this->assetSarpras->id);

    $this->getJson("/api/v1/assets/{$this->assetIt->id}")->assertOk();
    $this->getJson('/api/v1/asset-classifications')->assertOk();
    $this->getJson('/api/v1/reports/inventory')->assertOk()
        ->assertJsonPath('data.summary.total_aset', 3);

    // Izin yang tidak diberikan tetap 403
    $this->postJson('/api/v1/assets', inventoryCreatePayload($this->classIt, $this->location, $this->itemIt))->assertForbidden();
    $this->putJson("/api/v1/assets/{$this->assetIt->id}", ['detail_item' => 'Ubah'])->assertForbidden();
    $this->deleteJson("/api/v1/assets/{$this->assetIt->id}")->assertForbidden();
    $this->get("/api/v1/assets/{$this->assetIt->id}/label?format=html")->assertForbidden();
    $this->postJson('/api/v1/asset-locations', ['name' => 'Lokasi Auditor'])->assertForbidden();
    $this->getJson('/api/v1/reports/inventory/export?format=xlsx')->assertForbidden();
});

test('route legacy /inventories dan /api/inventories sudah dihapus', function (): void {
    actingAsInventoryRole('super-admin');

    $this->getJson('/inventories')->assertNotFound();
    $this->getJson('/api/inventories')->assertNotFound();
});
