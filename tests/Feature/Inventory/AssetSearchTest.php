<?php

use App\Models\Asset;
use App\Models\AssetClassification;
use App\Models\AssetCode;
use App\Models\AssetItem;
use App\Models\AssetLocation;
use App\Models\User;
use App\Repositories\AssetRepository;
use Database\Seeders\CorePermissionSeeder;
use Database\Seeders\DomainPermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([CorePermissionSeeder::class, DomainPermissionSeeder::class, RoleSeeder::class]);
});

test('asset index returns asset type based on classification', function (): void {
    Role::findOrCreate('super-admin', 'web');
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    Sanctum::actingAs($user);

    $location = AssetLocation::factory()->create();

    foreach (['Alat IT' => 'TIK', 'Peralatan Medis' => 'Sarpras'] as $name => $expectedType) {
        $classification = AssetClassification::factory()->create(['name' => $name]);
        $item = AssetItem::factory()->create(['asset_classification_id' => $classification->id]);
        $asset = Asset::factory()->forInventory($classification, $location, $item)->create();

        $response = $this->getJson('/api/v1/assets');
        $assetData = collect($response->json('data'))->firstWhere('id', $asset->id);

        $response->assertOk();
        expect($assetData['asset_type'])->toBe($expectedType);

        $filtered = $this->getJson('/api/v1/assets?asset_type='.$expectedType);
        $filtered->assertOk();
        expect(collect($filtered->json('data'))->pluck('asset_type')->unique()->all())->toBe([$expectedType]);
    }

    $this->getJson('/api/v1/assets?asset_type=invalid')->assertUnprocessable();
});

test('asset repository search can find assets by code and item name', function (): void {
    $repository = app(AssetRepository::class);

    $classification = AssetClassification::factory()->create();
    $location1 = AssetLocation::factory()->create(['name' => 'Ruang Server']);
    $location2 = AssetLocation::factory()->create(['name' => 'Ruang IGD']);

    $item1 = AssetItem::factory()->create(['asset_classification_id' => $classification->id, 'name' => 'Laptop ThinkPad']);
    $item2 = AssetItem::factory()->create(['asset_classification_id' => $classification->id, 'name' => 'Printer Canon']);

    $code1 = AssetCode::create([
        'asset_classification_id' => $classification->id,
        'asset_location_id' => $location1->id,
        'asset_item_id' => $item1->id,
        'sequence_number' => 1,
        'full_code' => 'TIK-SRV-001',
    ]);

    $code2 = AssetCode::create([
        'asset_classification_id' => $classification->id,
        'asset_location_id' => $location1->id,
        'asset_item_id' => $item2->id,
        'sequence_number' => 2,
        'full_code' => 'TIK-SRV-002',
    ]);

    $code3 = AssetCode::create([
        'asset_classification_id' => $classification->id,
        'asset_location_id' => $location2->id,
        'asset_item_id' => $item1->id,
        'sequence_number' => 1,
        'full_code' => 'TIK-IGD-001',
    ]);

    $asset1 = Asset::factory()->create(['asset_code_id' => $code1->id]);
    $asset2 = Asset::factory()->create(['asset_code_id' => $code2->id]);
    $asset3 = Asset::factory()->create(['asset_code_id' => $code3->id]);

    // Search by full_code
    $resultsCode = $repository->search($location1->id, 'TIK-SRV-001');
    expect($resultsCode)->toHaveCount(1)
        ->and($resultsCode->first()->id)->toBe($asset1->id);

    // Search by item name
    $resultsItem = $repository->search($location1->id, 'Printer');
    expect($resultsItem)->toHaveCount(1)
        ->and($resultsItem->first()->id)->toBe($asset2->id);

    // Location isolation check
    $resultsOtherLocation = $repository->search($location2->id, 'Laptop');
    expect($resultsOtherLocation)->toHaveCount(1)
        ->and($resultsOtherLocation->first()->id)->toBe($asset3->id);

    // Search without keyword returns all in location
    $resultsAll = $repository->search($location1->id, null);
    expect($resultsAll)->toHaveCount(2);
});

test('asset repository filteredQuery ignores non-table fields like detail_item and notes', function (): void {
    $repository = app(AssetRepository::class);

    $classification = AssetClassification::factory()->create();
    $location = AssetLocation::factory()->create(['name' => 'Ruang IT']);
    $item1 = AssetItem::factory()->create(['asset_classification_id' => $classification->id, 'name' => 'CCTV']);
    $item2 = AssetItem::factory()->create(['asset_classification_id' => $classification->id, 'name' => 'DVR']);

    $asset1 = Asset::factory()->forInventory($classification, $location, $item1)->create([
        'detail_item' => 'Kamera Lorong',
    ]);
    Asset::factory()->forInventory($classification, $location, $item2)->create([
        'detail_item' => 'DVR untuk TV Monitoring',
        'notes' => 'Terhubung ke TV lobby',
        'serial_number' => 'SN-TV-9988',
        'model_specification' => 'Model TV-Pro',
    ]);

    $results = $repository->filteredQuery(['search' => 'TV'])->get();

    expect($results)->toHaveCount(1)
        ->and($results->first()->id)->toBe($asset1->id);
});

test('assets and inventories list endpoints search only primary visible fields', function (): void {
    Role::findOrCreate('super-admin', 'web');
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    Sanctum::actingAs($user);

    $classificationIt = AssetClassification::factory()->create(['name' => 'Alat IT']);
    $classificationMed = AssetClassification::factory()->create(['name' => 'Alat Medis Khusus']);

    $locationServer = AssetLocation::factory()->create(['name' => 'Ruang Server Utama']);
    $locationIgd = AssetLocation::factory()->create(['name' => 'Ruang IGD Lantai 1']);

    $itemLaptop = AssetItem::factory()->create([
        'asset_classification_id' => $classificationIt->id,
        'name' => 'Laptop Operasional',
    ]);
    $itemMonitor = AssetItem::factory()->create([
        'asset_classification_id' => $classificationMed->id,
        'name' => 'Patient Monitor',
    ]);

    $codeWithYear = AssetCode::create([
        'asset_classification_id' => $classificationIt->id,
        'asset_location_id' => $locationServer->id,
        'asset_item_id' => $itemLaptop->id,
        'sequence_number' => 34,
        'full_code' => '5/133/32/34',
    ]);

    $codeWithoutYear = AssetCode::create([
        'asset_classification_id' => $classificationMed->id,
        'asset_location_id' => $locationIgd->id,
        'asset_item_id' => $itemMonitor->id,
        'sequence_number' => 12,
        'full_code' => '3/1/-/12',
    ]);

    $assetWithYear = Asset::factory()->create([
        'asset_code_id' => $codeWithYear->id,
        'detail_item' => 'Laptop Admin SIMRS',
        'serial_number' => 'SN-THINKPAD-9981',
        'brand' => 'Lenovo',
        'model_specification' => 'ThinkPad T14 Gen 4 i7',
        'location_detail' => 'Rak Server B2',
        'notes' => 'Catatan khusus audit IT',
        'purchase_year' => 2024,
        'status' => 'Digunakan',
        'condition' => 'Baik',
    ]);

    $assetWithoutYear = Asset::factory()->create([
        'asset_code_id' => $codeWithoutYear->id,
        'detail_item' => 'Monitor Bedside ICU',
        'serial_number' => null,
        'brand' => 'Mindray',
        'model_specification' => 'uMEC12 Modular',
        'location_detail' => 'Bed Observasi 3',
        'notes' => 'Tanpa tahun beli',
        'purchase_year' => null,
        'status' => 'Digunakan',
        'condition' => 'Baik',
    ]);

    $queriesMatchingFirst = [
        '5/133/32/34',
        '  5/133/32/34  ',
        'Laptop Operasional',
        'Ruang Server Utama',
    ];

    foreach ($queriesMatchingFirst as $keyword) {
        $response = $this->getJson('/api/v1/assets?search='.urlencode($keyword));
        $response->assertOk();
        expect(collect($response->json('data'))->pluck('id')->all())->toBe([$assetWithYear->id]);
    }

    $queriesIgnored = [
        $assetWithYear->asset_uid,
        'SN-THINKPAD-9981',
        'ThinkPad T14',
        'Rak Server B2',
        'Catatan khusus audit IT',
        'Laptop Admin SIMRS',
        'lenovo',
    ];

    foreach ($queriesIgnored as $keyword) {
        $response = $this->getJson('/api/v1/assets?search='.urlencode($keyword));
        $response->assertOk();
        expect($response->json('data'))->toBeEmpty();
    }

    // Search full_code containing "/-" for null purchase_year asset via /inventories alias
    $nullYearResponse = $this->getJson('/api/v1/inventories?search='.urlencode('  3/1/-/12  '));
    $nullYearResponse->assertOk();
    expect(collect($nullYearResponse->json('data'))->pluck('id')->all())->toBe([$assetWithoutYear->id]);

    // Search OR clauses must not leak across AND filters
    $combinedFilter = $this->getJson('/api/v1/assets?search=Laptop&location_id='.$locationIgd->id);
    $combinedFilter->assertOk();
    expect($combinedFilter->json('data'))->toBeEmpty();
});

test('assets index supports item_id alias and prioritizes asset_item_id when both are provided', function (): void {
    Role::findOrCreate('super-admin', 'web');
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    Sanctum::actingAs($user);

    $classification = AssetClassification::factory()->create();
    $location = AssetLocation::factory()->create();
    $itemA = AssetItem::factory()->create([
        'asset_classification_id' => $classification->id,
        'name' => 'Kursi Roda',
    ]);
    $itemB = AssetItem::factory()->create([
        'asset_classification_id' => $classification->id,
        'name' => 'Brankar Pasien',
    ]);

    $assetA = Asset::factory()->forInventory($classification, $location, $itemA)->create();
    $assetB = Asset::factory()->forInventory($classification, $location, $itemB)->create();

    $byItemId = $this->getJson('/api/v1/assets?item_id='.$itemA->id);
    $byItemId->assertOk();
    expect(collect($byItemId->json('data'))->pluck('id')->all())->toBe([$assetA->id]);

    $prioritized = $this->getJson('/api/v1/assets?item_id='.$itemA->id.'&asset_item_id='.$itemB->id);
    $prioritized->assertOk();
    expect(collect($prioritized->json('data'))->pluck('id')->all())->toBe([$assetB->id]);

    $this->getJson('/api/v1/assets?item_id=999999')->assertUnprocessable();
});

test('assets search endpoint trims whitespace, searches code and item name, and isolates by location_id', function (): void {
    Role::findOrCreate('super-admin', 'web');
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    Sanctum::actingAs($user);

    $classification = AssetClassification::factory()->create();
    $locationA = AssetLocation::factory()->create(['name' => 'Ruang Farmasi']);
    $locationB = AssetLocation::factory()->create(['name' => 'Ruang Radiologi']);

    $item = AssetItem::factory()->create([
        'asset_classification_id' => $classification->id,
        'name' => 'Printer Thermal',
    ]);

    $codeA = AssetCode::create([
        'asset_classification_id' => $classification->id,
        'asset_location_id' => $locationA->id,
        'asset_item_id' => $item->id,
        'sequence_number' => 1,
        'full_code' => '3/1/-/99',
    ]);

    $codeB = AssetCode::create([
        'asset_classification_id' => $classification->id,
        'asset_location_id' => $locationB->id,
        'asset_item_id' => $item->id,
        'sequence_number' => 2,
        'full_code' => '3/2/-/100',
    ]);

    $assetA = Asset::factory()->create([
        'asset_code_id' => $codeA->id,
        'detail_item' => 'Printer Label Obat',
        'brand' => 'Zebra',
        'serial_number' => 'SN-ZEBRA-001',
        'model_specification' => 'ZD220 Direct Thermal',
    ]);

    $assetB = Asset::factory()->create([
        'asset_code_id' => $codeB->id,
        'detail_item' => 'Printer Label Obat',
        'brand' => 'Zebra',
        'serial_number' => 'SN-ZEBRA-999',
        'model_specification' => 'ZD220 Direct Thermal',
    ]);

    $keywords = [
        '  3/1/-/99  ',
        '  Printer Thermal  ',
    ];

    foreach ($keywords as $keyword) {
        $response = $this->getJson('/api/v1/assets/search?location_id='.$locationA->id.'&search='.urlencode($keyword));
        $response->assertOk();
        expect(collect($response->json('data'))->pluck('id')->all())->toBe([$assetA->id]);
    }

    // Non-primary fields must not match
    foreach (['Zebra', 'SN-ZEBRA-001', 'ZD220 Direct Thermal', $assetA->asset_uid] as $ignored) {
        $res = $this->getJson('/api/v1/assets/search?location_id='.$locationA->id.'&search='.urlencode($ignored));
        $res->assertOk();
        expect($res->json('data'))->toBeEmpty();
    }

    // Must never leak asset from another location
    $crossLocationByCode = $this->getJson('/api/v1/assets/search?location_id='.$locationA->id.'&search='.urlencode('3/2/-/100'));
    $crossLocationByCode->assertOk();
    expect($crossLocationByCode->json('data'))->toBeEmpty();

    $crossLocationByUid = $this->getJson('/api/v1/assets/search?location_id='.$locationA->id.'&search='.urlencode($assetB->asset_uid));
    $crossLocationByUid->assertOk();
    expect($crossLocationByUid->json('data'))->toBeEmpty();
});
