<?php

use App\Models\Asset;
use App\Models\AssetClassification;
use App\Models\AssetItem;
use App\Models\AssetLocation;
use App\Models\User;
use App\Services\AssetCodeService;
use Database\Seeders\CorePermissionSeeder;
use Database\Seeders\DomainPermissionSeeder;
use Database\Seeders\InventoryMasterSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([CorePermissionSeeder::class, DomainPermissionSeeder::class, RoleSeeder::class]);
});

test('master data models auto-generate pure sequential integer codes', function (): void {
    $class1 = AssetClassification::create(['name' => 'Klasifikasi Pertama']);
    $class2 = AssetClassification::create(['name' => 'Klasifikasi Kedua']);
    $class3 = AssetClassification::create(['name' => 'Klasifikasi Ketiga']);

    expect($class1->code)->toBe(1)
        ->and($class2->code)->toBe(2)
        ->and($class3->code)->toBe(3);

    $loc1 = AssetLocation::create(['name' => 'Ruang 1']);
    $loc2 = AssetLocation::create(['name' => 'Ruang 2']);

    expect($loc1->code)->toBe(1)
        ->and($loc2->code)->toBe(2);

    $item1 = AssetItem::create(['asset_classification_id' => $class1->id, 'name' => 'Barang 1']);
    $item2 = AssetItem::create(['asset_classification_id' => $class1->id, 'name' => 'Barang 2']);

    expect($item1->code)->toBe(1)
        ->and($item2->code)->toBe(2);

    // Code scoping check: AssetItem under class2 starts code from 1 even with same name as class1
    $itemClass2 = AssetItem::create(['asset_classification_id' => $class2->id, 'name' => 'Barang 1']);
    expect($itemClass2->code)->toBe(1);
});

test('store master data via API auto-generates code and update ignores code payload', function (): void {
    Role::findOrCreate('super-admin', 'web');
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    Sanctum::actingAs($user);

    // 1. Classification
    $responseClass = $this->postJson('/api/v1/asset-classifications', [
        'name' => 'Alat Medis',
    ])->assertCreated()
        ->assertJsonPath('data.code', 1)
        ->assertJsonPath('data.name', 'Alat Medis');

    $classId = $responseClass->json('data.id');

    // Attempting to change code via PUT should be ignored
    $this->putJson("/api/v1/asset-classifications/{$classId}", [
        'code' => 99,
        'name' => 'Alat Medis Updated',
    ])->assertOk()
        ->assertJsonPath('data.code', 1)
        ->assertJsonPath('data.name', 'Alat Medis Updated');

    // 2. Location
    $responseLoc = $this->postJson('/api/v1/asset-locations', [
        'name' => 'Ruang Operasi',
    ])->assertCreated()
        ->assertJsonPath('data.code', 1)
        ->assertJsonPath('data.name', 'Ruang Operasi');

    $locId = $responseLoc->json('data.id');

    $this->putJson("/api/v1/asset-locations/{$locId}", [
        'code' => 99,
        'name' => 'Ruang Operasi 1',
    ])->assertOk()
        ->assertJsonPath('data.code', 1)
        ->assertJsonPath('data.name', 'Ruang Operasi 1');

    // 3. Item
    $responseItem = $this->postJson('/api/v1/asset-items', [
        'asset_classification_id' => $classId,
        'name' => 'Stetoskop',
    ])->assertCreated()
        ->assertJsonPath('data.code', 1)
        ->assertJsonPath('data.name', 'Stetoskop')
        ->assertJsonPath('data.asset_classification_id', $classId);

    $itemId = $responseItem->json('data.id');

    $this->putJson("/api/v1/asset-items/{$itemId}", [
        'code' => 99,
        'name' => 'Stetoskop Digital',
    ])->assertOk()
        ->assertJsonPath('data.code', 1)
        ->assertJsonPath('data.name', 'Stetoskop Digital');
});

test('asset resource does not expose photo attributes', function (): void {
    Role::findOrCreate('super-admin', 'web');
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    Sanctum::actingAs($user);

    $classification = AssetClassification::factory()->create();
    $location = AssetLocation::factory()->create();
    $item = AssetItem::factory()->create();
    $asset = Asset::factory()->forInventory($classification, $location, $item)->create();

    $response = $this->getJson("/api/v1/assets/{$asset->id}");

    $response->assertOk()
        ->assertJsonMissingPath('data.photo')
        ->assertJsonMissingPath('data.photo_object_key');
});

test('asset item name validation is scoped by asset classification', function (): void {
    Role::findOrCreate('super-admin', 'web');
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    Sanctum::actingAs($user);

    $class1 = AssetClassification::create(['name' => 'IT']);
    $class2 = AssetClassification::create(['name' => 'Sarpras']);

    // Create item in class1
    $this->postJson('/api/v1/asset-items', [
        'asset_classification_id' => $class1->id,
        'name' => 'Kabel',
    ])->assertCreated();

    // Duplicate in class1 should fail
    $this->postJson('/api/v1/asset-items', [
        'asset_classification_id' => $class1->id,
        'name' => 'Kabel',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    // Same name in class2 should succeed
    $this->postJson('/api/v1/asset-items', [
        'asset_classification_id' => $class2->id,
        'name' => 'Kabel',
    ])->assertCreated();
});

test('InventoryMasterSeeder seeds 7 official classifications in order, maps IT items to Alat IT, and is idempotent', function (): void {
    $this->seed(InventoryMasterSeeder::class);
    $this->seed(InventoryMasterSeeder::class);

    $classifications = AssetClassification::query()
        ->orderBy('id')
        ->pluck('name', 'id')
        ->all();

    expect($classifications)->toBe([
        1 => 'Tanah',
        2 => 'Bangunan',
        3 => 'Alat Sarpras',
        4 => 'Alat Medis',
        5 => 'Alat Elektronik',
        6 => 'Alat IT',
        7 => 'Kendaraan',
    ]);

    $alatElektronik = AssetClassification::query()->where('name', 'Alat Elektronik')->firstOrFail();
    $alatIt = AssetClassification::query()->where('name', 'Alat IT')->firstOrFail();

    expect(AssetItem::query()->where('asset_classification_id', $alatElektronik->id)->count())->toBe(0)
        ->and(AssetItem::query()->where('asset_classification_id', $alatIt->id)->where('name', 'Komputer Desktop')->exists())->toBeTrue()
        ->and(AssetItem::query()->where('asset_classification_id', $alatIt->id)->count())->toBe(16);
});

test('master data models preserve explicitly assigned code on create and updateOrCreate', function (): void {
    $classification = AssetClassification::create(['code' => 5, 'name' => 'Alat Elektronik']);
    $location = AssetLocation::updateOrCreate(['code' => 25], ['name' => 'Ruang Radiologi']);
    $item = AssetItem::updateOrCreate(
        ['asset_classification_id' => $classification->id, 'code' => 31],
        ['name' => 'Kulkas Vaksin']
    );

    expect($classification->code)->toBe(5)
        ->and($location->code)->toBe(25)
        ->and($item->code)->toBe(31);
});

test('AssetCodeService generates dash segment when purchase year is null or empty', function (): void {
    $classification = AssetClassification::create(['code' => 5, 'name' => 'Alat Elektronik']);
    $location = AssetLocation::create(['code' => 25, 'name' => 'Ruang Radiologi']);
    $item = AssetItem::create([
        'asset_classification_id' => $classification->id,
        'code' => 31,
        'name' => 'Kulkas Vaksin',
    ]);

    $service = app(AssetCodeService::class);

    $generatedNull = $service->generate($classification->id, $location->id, $item->id, null);
    $generatedYear = $service->generate($classification->id, $location->id, $item->id, 2024);

    expect($generatedNull['full_code'])->toBe('5/25/1/31/-')
        ->and($generatedYear['full_code'])->toBe('5/25/1/31/2024');
});
