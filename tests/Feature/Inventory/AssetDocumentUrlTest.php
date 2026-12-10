<?php

use App\Models\Asset;
use App\Models\AssetClassification;
use App\Models\AssetItem;
use App\Models\AssetLocation;
use App\Models\User;
use Database\Seeders\CorePermissionSeeder;
use Database\Seeders\DomainPermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([CorePermissionSeeder::class, DomainPermissionSeeder::class, RoleSeeder::class]);
});

function createAssetDocumentViewer(): User
{
    Role::findOrCreate('super-admin', 'web');
    $user = User::factory()->create();
    $user->assignRole('super-admin');

    return $user;
}

function createInventoryAssetWithDocuments(array $attributes = []): Asset
{
    $classification = AssetClassification::factory()->create();
    $location = AssetLocation::factory()->create();
    $item = AssetItem::factory()->create(['asset_classification_id' => $classification->id]);

    return Asset::factory()->forInventory($classification, $location, $item)->create($attributes);
}

test('detail aset mengembalikan temporary url yang valid untuk calibration_document dan invoice_document ketika file tersedia', function (): void {
    Storage::fake();
    Sanctum::actingAs(createAssetDocumentViewer());

    $calibrationKey = 'assets/calibrations/kalibrasi-2026.pdf';
    $invoiceKey = 'assets/invoices/invoice-2026.pdf';
    Storage::put($calibrationKey, 'konten kalibrasi');
    Storage::put($invoiceKey, 'konten invoice');

    $asset = createInventoryAssetWithDocuments([
        'calibration_object_key' => $calibrationKey,
        'calibration_original_name' => 'kalibrasi-2026.pdf',
        'calibration_mime_type' => 'application/pdf',
        'calibration_size' => 16,
        'invoice_object_key' => $invoiceKey,
        'invoice_original_name' => 'invoice-2026.pdf',
        'invoice_mime_type' => 'application/pdf',
        'invoice_size' => 14,
    ]);

    $response = $this->getJson("/api/v1/assets/{$asset->id}")
        ->assertOk()
        ->assertJsonPath('data.calibration_document.original_name', 'kalibrasi-2026.pdf')
        ->assertJsonPath('data.calibration_document.mime_type', 'application/pdf')
        ->assertJsonPath('data.calibration_document.size', 16)
        ->assertJsonPath('data.invoice_document.original_name', 'invoice-2026.pdf')
        ->assertJsonPath('data.invoice_document.mime_type', 'application/pdf')
        ->assertJsonPath('data.invoice_document.size', 14);

    expect($response->json('data.calibration_document.url'))
        ->toBeString()
        ->toStartWith('http')
        ->toContain('expiration=');

    expect($response->json('data.invoice_document.url'))
        ->toBeString()
        ->toStartWith('http')
        ->toContain('expiration=');

    $this->getJson('/api/v1/assets')
        ->assertOk()
        ->assertJsonMissingPath('data.0.calibration_document.url')
        ->assertJsonMissingPath('data.0.invoice_document.url');
});

test('detail aset mengembalikan calibration_document dan invoice_document null ketika tidak ada dokumen terunggah', function (): void {
    Sanctum::actingAs(createAssetDocumentViewer());

    $asset = createInventoryAssetWithDocuments([
        'calibration_object_key' => null,
        'calibration_original_name' => null,
        'calibration_mime_type' => null,
        'calibration_size' => null,
        'invoice_object_key' => null,
        'invoice_original_name' => null,
        'invoice_mime_type' => null,
        'invoice_size' => null,
    ]);

    $this->getJson("/api/v1/assets/{$asset->id}")
        ->assertOk()
        ->assertJsonPath('data.calibration_document', null)
        ->assertJsonPath('data.invoice_document', null);
});

test('durasi TTL temporary url mengikuti konfigurasi filesystems.temporary_url_expiration_minutes', function (): void {
    Storage::fake();
    Sanctum::actingAs(createAssetDocumentViewer());

    $now = Carbon::parse('2026-12-03 12:00:00', 'UTC');
    Carbon::setTestNow($now);

    try {
        $calibrationKey = 'assets/calibrations/ttl-test.pdf';
        $invoiceKey = 'assets/invoices/ttl-test.pdf';
        Storage::put($calibrationKey, 'pdf');
        Storage::put($invoiceKey, 'pdf');

        $asset = createInventoryAssetWithDocuments([
            'calibration_object_key' => $calibrationKey,
            'calibration_original_name' => 'ttl-test.pdf',
            'calibration_mime_type' => 'application/pdf',
            'calibration_size' => 3,
            'invoice_object_key' => $invoiceKey,
            'invoice_original_name' => 'ttl-test.pdf',
            'invoice_mime_type' => 'application/pdf',
            'invoice_size' => 3,
        ]);

        // Default TTL: 5 menit
        config()->set('filesystems.temporary_url_expiration_minutes', 5);
        $defaultResponse = $this->getJson("/api/v1/assets/{$asset->id}")->assertOk();

        $expectedDefaultExpiration = (string) $now->copy()->addMinutes(5)->getTimestamp();
        parse_str((string) parse_url((string) $defaultResponse->json('data.calibration_document.url'), PHP_URL_QUERY), $defaultCalibrationQuery);
        parse_str((string) parse_url((string) $defaultResponse->json('data.invoice_document.url'), PHP_URL_QUERY), $defaultInvoiceQuery);

        expect($defaultCalibrationQuery['expiration'] ?? null)->toBe($expectedDefaultExpiration)
            ->and($defaultInvoiceQuery['expiration'] ?? null)->toBe($expectedDefaultExpiration);

        // Custom TTL: 15 menit
        config()->set('filesystems.temporary_url_expiration_minutes', 15);
        $customResponse = $this->getJson("/api/v1/assets/{$asset->id}")->assertOk();

        $expectedCustomExpiration = (string) $now->copy()->addMinutes(15)->getTimestamp();
        parse_str((string) parse_url((string) $customResponse->json('data.calibration_document.url'), PHP_URL_QUERY), $customCalibrationQuery);
        parse_str((string) parse_url((string) $customResponse->json('data.invoice_document.url'), PHP_URL_QUERY), $customInvoiceQuery);

        expect($customCalibrationQuery['expiration'] ?? null)->toBe($expectedCustomExpiration)
            ->and($customInvoiceQuery['expiration'] ?? null)->toBe($expectedCustomExpiration);
    } finally {
        Carbon::setTestNow();
    }
});

test('detail aset menangani driver storage yang tidak mendukung temporaryUrl dengan aman', function (): void {
    Sanctum::actingAs(createAssetDocumentViewer());

    config()->set('filesystems.disks.local.serve', false);
    Storage::forgetDisk('local');

    $asset = createInventoryAssetWithDocuments([
        'calibration_object_key' => 'assets/calibrations/no-temp-url.pdf',
        'calibration_original_name' => 'no-temp-url.pdf',
        'calibration_mime_type' => 'application/pdf',
        'calibration_size' => 10,
        'invoice_object_key' => 'assets/invoices/no-temp-url.pdf',
        'invoice_original_name' => 'no-temp-url.pdf',
        'invoice_mime_type' => 'application/pdf',
        'invoice_size' => 10,
    ]);

    $this->getJson("/api/v1/assets/{$asset->id}")
        ->assertOk()
        ->assertJsonPath('data.calibration_document.original_name', 'no-temp-url.pdf')
        ->assertJsonPath('data.calibration_document.url', null)
        ->assertJsonPath('data.invoice_document.original_name', 'no-temp-url.pdf')
        ->assertJsonPath('data.invoice_document.url', null);
});
