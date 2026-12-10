<?php

declare(strict_types=1);

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetClassification;
use App\Models\AssetCode;
use App\Models\AssetItem;
use App\Models\AssetLocation;
use App\Models\User;
use Database\Seeders\CorePermissionSeeder;
use Database\Seeders\DomainPermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function createTempInventoryCsv(array $rows, ?array $headers = null): string
{
    $headers ??= [
        'classification_name',
        'location_name',
        'item_name',
        'purchase_year',
        'status',
        'condition',
        'detail_item',
        'brand',
        'model_specification',
        'serial_number',
        'location_detail',
        'warranty_until',
        'notes',
    ];

    $path = tempnam(sys_get_temp_dir(), 'inv_import_');
    $csvPath = $path.'.csv';
    @unlink($path);

    $handle = fopen($csvPath, 'wb');
    fputcsv($handle, $headers);
    foreach ($rows as $row) {
        fputcsv($handle, $row);
    }
    fclose($handle);

    return $csvPath;
}

test('mode dry-run memvalidasi CSV tanpa menyimpan data ke database', function (): void {
    $csvPath = createTempInventoryCsv([
        [
            'Alat IT',
            'Ruang IT',
            'Komputer Desktop',
            '2024',
            'Digunakan',
            'Baik',
            'PC Admin Loket 1',
            'Lenovo',
            'ThinkCentre M70a Core i5',
            'SN-001',
            'Meja Operator 1',
            '2027-06-30',
            'Pengadaan 2024',
        ],
        [
            '  alat it  ',
            '  RUANG IT ',
            '  komputer desktop ',
            '2025',
            'Digunakan',
            'Baik',
            'PC Admin Loket 2',
            'Lenovo',
            'ThinkCentre M70a Core i5',
            'SN-002',
            'Meja Operator 2',
            '',
            '',
        ],
    ]);

    try {
        $this->artisan('inventory:import', [
            'file' => $csvPath,
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Mode --dry-run aktif')
            ->assertSuccessful();

        expect(AssetClassification::count())->toBe(0)
            ->and(AssetLocation::count())->toBe(0)
            ->and(AssetItem::count())->toBe(0)
            ->and(AssetCode::count())->toBe(0)
            ->and(Asset::count())->toBe(0);
    } finally {
        @unlink($csvPath);
    }
});

test('import CSV valid membuat master data tanpa duplikasi case-insensitive serta menghasilkan full_code dan asset_uid valid', function (): void {
    $longBrand = str_repeat('B', 150);
    $longSpec = str_repeat('S', 200);
    $longLocationDetail = str_repeat('L', 180);

    $csvPath = createTempInventoryCsv([
        [
            'Alat IT',
            'Ruang IT',
            'Komputer Desktop',
            '2024',
            AssetStatus::InUse->value,
            AssetCondition::Good->value,
            'PC Loket 1',
            $longBrand,
            $longSpec,
            'SN-IT-001',
            $longLocationDetail,
            '2027-06-30',
            'Catatan baris 1',
        ],
        [
            '  alat it  ',
            '  RUANG it ',
            '  KOMPUTER DESKTOP ',
            '2025',
            AssetStatus::Borrowed->value,
            AssetCondition::LightDamage->value,
            'PC Loket 2',
            'HP',
            'ProDesk 400 G7',
            'SN-IT-002',
            'Meja Samping',
            '',
            'Catatan baris 2',
        ],
    ]);

    try {
        $this->artisan('inventory:import', ['file' => $csvPath])
            ->expectsOutputToContain('Import inventaris aset selesai.')
            ->assertSuccessful();

        expect(AssetClassification::count())->toBe(1)
            ->and(AssetLocation::count())->toBe(1)
            ->and(AssetItem::count())->toBe(1)
            ->and(AssetCode::count())->toBe(2)
            ->and(Asset::count())->toBe(2);

        $assets = Asset::query()->with('assetCode')->orderBy('id')->get();

        expect($assets[0]->assetCode->full_code)->toBe('1/1/1/1/2024')
            ->and($assets[0]->assetCode->sequence_number)->toBe(1)
            ->and(Str::isUlid($assets[0]->asset_uid))->toBeTrue()
            ->and($assets[0]->brand)->toBe($longBrand)
            ->and($assets[0]->model_specification)->toBe($longSpec)
            ->and($assets[0]->location_detail)->toBe($longLocationDetail)
            ->and($assets[0]->warranty_until?->format('Y-m-d'))->toBe('2027-06-30');

        expect($assets[1]->assetCode->full_code)->toBe('1/1/2/1/2025')
            ->and($assets[1]->assetCode->sequence_number)->toBe(2)
            ->and(Str::isUlid($assets[1]->asset_uid))->toBeTrue()
            ->and($assets[1]->status)->toBe(AssetStatus::Borrowed)
            ->and($assets[1]->condition)->toBe(AssetCondition::LightDamage);
    } finally {
        @unlink($csvPath);
    }
});

test('import memisahkan AssetItem berdasarkan pasangan asset_classification_id dan name', function (): void {
    $csvPath = createTempInventoryCsv([
        [
            'Alat IT',
            'Ruang IT',
            'Kabel',
            '2024',
            'Digunakan',
            'Baik',
            'Kabel LAN Cat6',
            'Belden',
            'Cat6 20m',
            '',
            '',
            '',
            '',
        ],
        [
            'Alat Sarpras',
            'Gudang Umum',
            'kabel',
            '2024',
            'Digunakan',
            'Baik',
            'Kabel Roll Listrik',
            'Uticon',
            '4 Lubang 10m',
            '',
            '',
            '',
            '',
        ],
    ]);

    try {
        $this->artisan('inventory:import', ['file' => $csvPath])
            ->assertSuccessful();

        $itClass = AssetClassification::where('name', 'Alat IT')->firstOrFail();
        $sarprasClass = AssetClassification::where('name', 'Alat Sarpras')->firstOrFail();

        expect(AssetItem::count())->toBe(2);

        $itItem = AssetItem::where('asset_classification_id', $itClass->id)->firstOrFail();
        $sarprasItem = AssetItem::where('asset_classification_id', $sarprasClass->id)->firstOrFail();

        expect($itItem->code)->toBe(1)
            ->and($sarprasItem->code)->toBe(1)
            ->and($itItem->id)->not->toBe($sarprasItem->id);
    } finally {
        @unlink($csvPath);
    }
});

test('import dibatalkan dan tidak menyimpan data apapun jika ada baris dengan status kondisi atau tahun tidak valid', function (): void {
    $csvPath = createTempInventoryCsv([
        [
            'Alat IT',
            'Ruang IT',
            'Laptop',
            '2024',
            'Digunakan',
            'Baik',
            'Baris valid',
            'Asus',
            'ZenBook',
            '',
            '',
            '2026-12-31',
            '',
        ],
        [
            'Alat IT',
            'Ruang IT',
            'Monitor',
            '1850',
            'Aktif',
            'Sangat Baik',
            'Baris tidak valid',
            'LG',
            '24 inch',
            '',
            '',
            '31/12/2026',
            '',
        ],
    ]);

    try {
        $this->artisan('inventory:import', ['file' => $csvPath])
            ->expectsOutputToContain('Validasi gagal')
            ->expectsTable(
                ['Baris', 'Penyebab Error'],
                [[
                    3,
                    'purchase_year harus berupa bilangan bulat antara 1900 hingga 2100; '
                    .'status tidak valid (nilai valid: Digunakan, Tidak Digunakan, Rusak, Dipinjam); '
                    .'condition tidak valid (nilai valid: Baik, Rusak Ringan, Rusak Berat); '
                    .'warranty_until harus menggunakan format tanggal valid Y-m-d',
                ]]
            )
            ->assertFailed();

        expect(AssetClassification::count())->toBe(0)
            ->and(AssetLocation::count())->toBe(0)
            ->and(AssetItem::count())->toBe(0)
            ->and(AssetCode::count())->toBe(0)
            ->and(Asset::count())->toBe(0);
    } finally {
        @unlink($csvPath);
    }
});

test('API master klasifikasi dan lokasi menolak nama duplikat setelah trim spasi', function (): void {
    $this->seed([
        CorePermissionSeeder::class,
        DomainPermissionSeeder::class,
        RoleSeeder::class,
    ]);
    $user = User::factory()->create();
    $user->assignRole('super-admin');
    Sanctum::actingAs($user);

    $class1 = $this->postJson('/api/v1/asset-classifications', ['name' => '  Alat Medis  '])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Alat Medis');

    $this->postJson('/api/v1/asset-classifications', ['name' => 'Alat Medis'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->putJson('/api/v1/asset-classifications/'.$class1->json('data.id'), ['name' => '  Alat Medis  '])
        ->assertOk()
        ->assertJsonPath('data.name', 'Alat Medis');

    $loc1 = $this->postJson('/api/v1/asset-locations', ['name' => '  IGD Utama  '])
        ->assertCreated()
        ->assertJsonPath('data.name', 'IGD Utama');

    $this->postJson('/api/v1/asset-locations', ['name' => 'IGD Utama'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->putJson('/api/v1/asset-locations/'.$loc1->json('data.id'), ['name' => '  IGD Utama  '])
        ->assertOk()
        ->assertJsonPath('data.name', 'IGD Utama');
});

test('import CSV mendukung purchase_year kosong atau "-" serta kolom kode master opsional', function (): void {
    $headers = [
        'classification_code',
        'classification_name',
        'location_code',
        'location_name',
        'item_code',
        'item_name',
        'purchase_year',
        'status',
        'condition',
        'detail_item',
        'brand',
        'model_specification',
        'serial_number',
        'location_detail',
        'warranty_until',
        'notes',
    ];

    $csvPath = createTempInventoryCsv([
        [
            '5',
            'Alat Elektronik',
            '25',
            'Ruang IGD',
            '31',
            'AC Split',
            '',
            AssetStatus::InUse->value,
            AssetCondition::Good->value,
            'AC IGD 1',
            'Daikin',
            '1 PK',
            'SN-AC-001',
            'Dinding Utara',
            '',
            'Tanpa tahun pembelian',
        ],
        [
            '5',
            'Alat Elektronik',
            '25',
            'Ruang IGD',
            '31',
            'AC Split',
            '-',
            AssetStatus::InUse->value,
            AssetCondition::Good->value,
            'AC IGD 2',
            'Daikin',
            '1 PK',
            'SN-AC-002',
            'Dinding Selatan',
            '',
            'Tahun pembelian tanda strip',
        ],
        [
            '5',
            'Alat Elektronik',
            '25',
            'Ruang IGD',
            '31',
            'AC Split',
            '2024',
            AssetStatus::InUse->value,
            AssetCondition::Good->value,
            'AC IGD 3',
            'Daikin',
            '1 PK',
            'SN-AC-003',
            'Dinding Barat',
            '2027-01-01',
            'Tahun pembelian 2024',
        ],
    ], $headers);

    try {
        $this->artisan('inventory:import', [
            'file' => $csvPath,
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Mode --dry-run aktif')
            ->assertSuccessful();

        $this->artisan('inventory:import', ['file' => $csvPath])
            ->expectsOutputToContain('Import inventaris aset selesai.')
            ->assertSuccessful();

        $classification = AssetClassification::query()->where('code', 5)->firstOrFail();
        $location = AssetLocation::query()->where('code', 25)->firstOrFail();
        $item = AssetItem::query()
            ->where('asset_classification_id', $classification->id)
            ->where('code', 31)
            ->firstOrFail();

        expect($classification->name)->toBe('Alat Elektronik')
            ->and($location->name)->toBe('Ruang IGD')
            ->and($item->name)->toBe('AC Split')
            ->and(Asset::count())->toBe(3);

        $assets = Asset::query()->with('assetCode')->orderBy('id')->get();

        expect($assets[0]->purchase_year)->toBeNull()
            ->and($assets[0]->assetCode->full_code)->toBe('5/25/1/31/-');

        expect($assets[1]->purchase_year)->toBeNull()
            ->and($assets[1]->assetCode->full_code)->toBe('5/25/2/31/-');

        expect($assets[2]->purchase_year)->toBe(2024)
            ->and($assets[2]->assetCode->full_code)->toBe('5/25/3/31/2024');
    } finally {
        @unlink($csvPath);
    }
});
