<?php

declare(strict_types=1);

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetClassification;
use App\Models\AssetCode;
use App\Models\AssetItem;
use App\Models\AssetLocation;
use Database\Seeders\InventoryMasterSeeder;
use Database\Seeders\InventoryRealDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createTempRealDataCsv(array $rows): string
{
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

    $path = tempnam(sys_get_temp_dir(), 'inv_real_seed_');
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

test('InventoryRealDataSeeder menggunakan path default di dalam storage/app', function (): void {
    $seeder = new InventoryRealDataSeeder;

    expect($seeder->getCsvPath())->toBeIn([
        storage_path('app/imports/inventory_clean.csv'),
        storage_path('app/seed/inventory_clean.csv'),
        storage_path('app/inventory_clean.csv'),
    ]);
});

test('InventoryRealDataSeeder mengimpor data CSV dan menyinkronkan master data lama dari InventoryMasterSeeder', function (): void {
    // Seed master lama terlebih dahulu dengan kode yang berbeda dari CSV
    $this->seed(InventoryMasterSeeder::class);

    expect(AssetClassification::count())->toBe(7)
        ->and(AssetLocation::count())->toBeGreaterThan(0)
        ->and(AssetItem::count())->toBeGreaterThan(0);

    $csvPath = createTempRealDataCsv([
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
            'AC IGD Utama',
            'Daikin',
            '1 PK Inverter',
            'SN-REAL-001',
            'Dinding Utara',
            '2027-06-30',
            'Pengadaan 2024',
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
            'AC IGD Cadangan',
            'Panasonic',
            '1 PK',
            'SN-REAL-002',
            'Dinding Selatan',
            '',
            'Tanpa tahun pembelian',
        ],
        [
            '4',
            'Alat Medis',
            '40',
            'Ruang ICU',
            '12',
            'Patient Monitor',
            '',
            AssetStatus::InUse->value,
            AssetCondition::LightDamage->value,
            'Monitor Bed 1',
            'Mindray',
            'uMEC12',
            'SN-REAL-003',
            'Bed 1',
            '',
            '',
        ],
    ]);

    try {
        (new InventoryRealDataSeeder)->setCsvPath($csvPath)->run();

        expect(AssetClassification::count())->toBe(7)
            ->and(AssetLocation::count())->toBe(2)
            ->and(AssetItem::count())->toBe(2)
            ->and(AssetCode::count())->toBe(3)
            ->and(Asset::count())->toBe(3);

        $locationIgd = AssetLocation::query()->where('code', 25)->firstOrFail();
        $locationIcu = AssetLocation::query()->where('code', 40)->firstOrFail();
        expect($locationIgd->name)->toBe('Ruang IGD')
            ->and($locationIcu->name)->toBe('Ruang ICU');

        $classElektronik = AssetClassification::query()->where('code', 5)->firstOrFail();
        $classMedis = AssetClassification::query()->where('code', 4)->firstOrFail();

        $itemAc = AssetItem::query()
            ->where('asset_classification_id', $classElektronik->id)
            ->where('code', 31)
            ->firstOrFail();
        $itemMonitor = AssetItem::query()
            ->where('asset_classification_id', $classMedis->id)
            ->where('code', 12)
            ->firstOrFail();

        expect($itemAc->name)->toBe('AC Split')
            ->and($itemMonitor->name)->toBe('Patient Monitor');

        $assets = Asset::query()->with('assetCode')->orderBy('id')->get();
        expect($assets[0]->purchase_year)->toBe(2024)
            ->and($assets[0]->assetCode->full_code)->toBe('5/25/1/31/2024')
            ->and($assets[1]->purchase_year)->toBeNull()
            ->and($assets[1]->assetCode->full_code)->toBe('5/25/2/31/-')
            ->and($assets[2]->purchase_year)->toBeNull()
            ->and($assets[2]->assetCode->full_code)->toBe('4/40/1/12/-');
    } finally {
        @unlink($csvPath);
    }
});

test('InventoryRealDataSeeder bersifat idempoten dan melewati impor jika tabel assets sudah terisi', function (): void {
    $csvPath = createTempRealDataCsv([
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
            'AC IGD 1',
            'Daikin',
            '1 PK',
            'SN-IDEMPOTENT-001',
            'Dinding Utara',
            '',
            '',
        ],
        [
            '4',
            'Alat Medis',
            '40',
            'Ruang ICU',
            '12',
            'Patient Monitor',
            '-',
            AssetStatus::InUse->value,
            AssetCondition::Good->value,
            'Monitor Bed 1',
            'Mindray',
            'uMEC12',
            'SN-IDEMPOTENT-002',
            'Bed 1',
            '',
            '',
        ],
    ]);

    try {
        $seeder = (new InventoryRealDataSeeder)->setCsvPath($csvPath);

        $seeder->run();
        expect(Asset::count())->toBe(2)
            ->and(AssetCode::count())->toBe(2);

        // Jalankan kedua kalinya: harus dilewati tanpa menduplikasi data
        $seeder->run();
        expect(Asset::count())->toBe(2)
            ->and(AssetCode::count())->toBe(2);
    } finally {
        @unlink($csvPath);
    }
});

test('InventoryRealDataSeeder tidak melakukan perubahan jika file CSV tidak ditemukan', function (): void {
    (new InventoryRealDataSeeder)
        ->setCsvPath(sys_get_temp_dir().DIRECTORY_SEPARATOR.'non_existent_inventory_clean_file.csv')
        ->run();

    expect(Asset::count())->toBe(0)
        ->and(AssetCode::count())->toBe(0);
});
