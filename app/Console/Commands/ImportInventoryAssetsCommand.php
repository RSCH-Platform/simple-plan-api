<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\AssetClassification;
use App\Models\AssetItem;
use App\Models\AssetLocation;
use App\Services\AssetService;
use DateTimeImmutable;
use Illuminate\Console\Command;

class ImportInventoryAssetsCommand extends Command
{
    protected $signature = 'inventory:import
                            {file : Path ke file CSV bersih}
                            {--dry-run : Simulasi validasi tanpa menulis ke database}';

    protected $description = 'Import data inventaris aset secara massal dari file CSV bersih';

    /** @var list<string> */
    private const REQUIRED_HEADERS = [
        'classification_name',
        'location_name',
        'item_name',
        'purchase_year',
        'status',
        'condition',
    ];

    /** @var list<string> */
    private const MAX_255_FIELDS = [
        'classification_name',
        'location_name',
        'item_name',
        'detail_item',
        'brand',
        'model_specification',
        'serial_number',
        'location_detail',
    ];

    public function handle(AssetService $assetService): int
    {
        $filePath = (string) $this->argument('file');
        $isDryRun = (bool) $this->option('dry-run');

        if (! is_file($filePath) || ! is_readable($filePath)) {
            $this->error("File CSV tidak ditemukan atau tidak dapat dibaca: {$filePath}");

            return self::FAILURE;
        }

        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            $this->error("Gagal membuka file CSV: {$filePath}");

            return self::FAILURE;
        }

        try {
            $rawHeaders = fgetcsv($handle);
            if ($rawHeaders === false || $rawHeaders === [null]) {
                $this->error('File CSV kosong atau tidak memiliki header.');

                return self::FAILURE;
            }

            $headers = $this->normalizeHeaders($rawHeaders);
            $missingHeaders = array_values(array_diff(self::REQUIRED_HEADERS, $headers));

            if ($missingHeaders !== []) {
                $this->error('Header wajib tidak lengkap: '.implode(', ', $missingHeaders));

                return self::FAILURE;
            }

            $validStatuses = array_map(static fn (AssetStatus $status): string => $status->value, AssetStatus::cases());
            $validConditions = array_map(static fn (AssetCondition $condition): string => $condition->value, AssetCondition::cases());

            /** @var list<array<string, mixed>> $validatedRows */
            $validatedRows = [];
            /** @var list<array{0: int, 1: string}> $errorRows */
            $errorRows = [];

            $lineNumber = 1;
            while (($rawRow = fgetcsv($handle)) !== false) {
                $lineNumber++;

                if ($this->isBlankRow($rawRow)) {
                    continue;
                }

                $row = $this->mapRowToHeaders($headers, $rawRow);
                $rowErrors = $this->validateRow($row, $validStatuses, $validConditions);

                if ($rowErrors !== []) {
                    $errorRows[] = [$lineNumber, implode('; ', $rowErrors)];

                    continue;
                }

                $validatedRows[] = [
                    'classification_name' => $row['classification_name'],
                    'location_name' => $row['location_name'],
                    'item_name' => $row['item_name'],
                    'purchase_year' => (int) $row['purchase_year'],
                    'status' => $row['status'],
                    'condition' => $row['condition'],
                    'detail_item' => $this->nullableString($row['detail_item'] ?? ''),
                    'brand' => $this->nullableString($row['brand'] ?? ''),
                    'model_specification' => $this->nullableString($row['model_specification'] ?? ''),
                    'serial_number' => $this->nullableString($row['serial_number'] ?? ''),
                    'location_detail' => $this->nullableString($row['location_detail'] ?? ''),
                    'warranty_until' => $this->nullableString($row['warranty_until'] ?? ''),
                    'notes' => $this->nullableString($row['notes'] ?? ''),
                ];
            }
        } finally {
            fclose($handle);
        }

        if ($errorRows !== []) {
            $this->error('Validasi gagal. Proses import dibatalkan dan tidak ada data yang ditulis ke database.');
            $this->table(['Baris', 'Penyebab Error'], $errorRows);

            return self::FAILURE;
        }

        if ($validatedRows === []) {
            $this->warn('Tidak ada baris data yang ditemukan pada file CSV.');

            return self::FAILURE;
        }

        if ($isDryRun) {
            return $this->runDryRun($validatedRows);
        }

        return $this->runImport($validatedRows, $assetService);
    }

    /**
     * @param  array<int, string|null>  $rawHeaders
     * @return list<string>
     */
    private function normalizeHeaders(array $rawHeaders): array
    {
        $headers = [];
        foreach ($rawHeaders as $index => $header) {
            $value = (string) ($header ?? '');
            if ($index === 0) {
                $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
            }
            $headers[] = trim($value);
        }

        return $headers;
    }

    /**
     * @param  array<int, string|null>  $rawRow
     */
    private function isBlankRow(array $rawRow): bool
    {
        foreach ($rawRow as $cell) {
            if (trim((string) ($cell ?? '')) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $headers
     * @param  array<int, string|null>  $rawRow
     * @return array<string, string>
     */
    private function mapRowToHeaders(array $headers, array $rawRow): array
    {
        $mapped = [];
        foreach ($headers as $index => $header) {
            if ($header === '') {
                continue;
            }

            $mapped[$header] = trim((string) ($rawRow[$index] ?? ''));
        }

        return $mapped;
    }

    /**
     * @param  array<string, string>  $row
     * @param  list<string>  $validStatuses
     * @param  list<string>  $validConditions
     * @return list<string>
     */
    private function validateRow(array $row, array $validStatuses, array $validConditions): array
    {
        $errors = [];

        foreach (self::REQUIRED_HEADERS as $field) {
            if (($row[$field] ?? '') === '') {
                $errors[] = "Kolom {$field} wajib diisi";
            }
        }

        $purchaseYear = $row['purchase_year'] ?? '';
        if ($purchaseYear !== '') {
            if (preg_match('/^\d+$/', $purchaseYear) !== 1 || (int) $purchaseYear < 1900 || (int) $purchaseYear > 2100) {
                $errors[] = 'purchase_year harus berupa bilangan bulat antara 1900 hingga 2100';
            }
        }

        $status = $row['status'] ?? '';
        if ($status !== '' && ! in_array($status, $validStatuses, true)) {
            $errors[] = 'status tidak valid (nilai valid: '.implode(', ', $validStatuses).')';
        }

        $condition = $row['condition'] ?? '';
        if ($condition !== '' && ! in_array($condition, $validConditions, true)) {
            $errors[] = 'condition tidak valid (nilai valid: '.implode(', ', $validConditions).')';
        }

        $warrantyUntil = $row['warranty_until'] ?? '';
        if ($warrantyUntil !== '' && ! $this->isValidDate($warrantyUntil)) {
            $errors[] = 'warranty_until harus menggunakan format tanggal valid Y-m-d';
        }

        foreach (self::MAX_255_FIELDS as $field) {
            $value = $row[$field] ?? '';
            if ($value !== '' && mb_strlen($value) > 255) {
                $errors[] = "Kolom {$field} melebihi batas maksimal 255 karakter";
            }
        }

        return $errors;
    }

    private function isValidDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function nullableString(string $value): ?string
    {
        return $value === '' ? null : $value;
    }

    private function normalizeKey(string $value): string
    {
        return mb_strtolower(trim($value));
    }

    /**
     * @param  list<array<string, mixed>>  $validatedRows
     */
    private function runDryRun(array $validatedRows): int
    {
        $existingClassifications = [];
        foreach (AssetClassification::query()->get(['id', 'name']) as $classification) {
            $existingClassifications[$this->normalizeKey($classification->name)] = $classification->id;
        }

        $existingLocations = [];
        foreach (AssetLocation::query()->get(['id', 'name']) as $location) {
            $existingLocations[$this->normalizeKey($location->name)] = $location->id;
        }

        $existingItems = [];
        foreach (AssetItem::query()->get(['asset_classification_id', 'name']) as $item) {
            $existingItems["{$item->asset_classification_id}|{$this->normalizeKey($item->name)}"] = true;
        }

        $newClassifications = [];
        $newLocations = [];
        $newItems = [];

        foreach ($validatedRows as $row) {
            $classKey = $this->normalizeKey((string) $row['classification_name']);
            $locKey = $this->normalizeKey((string) $row['location_name']);
            $itemKeyName = $this->normalizeKey((string) $row['item_name']);

            if (! isset($existingClassifications[$classKey])) {
                $newClassifications[$classKey] = true;
                $classificationRef = "new:{$classKey}";
            } else {
                $classificationRef = (string) $existingClassifications[$classKey];
            }

            if (! isset($existingLocations[$locKey])) {
                $newLocations[$locKey] = true;
            }

            $compositeItemKey = "{$classificationRef}|{$itemKeyName}";
            if (! isset($existingItems[$compositeItemKey])) {
                $newItems[$compositeItemKey] = true;
            }
        }

        $this->info('Mode --dry-run aktif. Seluruh baris valid dan tidak ada data yang ditulis ke database.');
        $this->table(
            ['Metrik', 'Jumlah'],
            [
                ['Baris aset valid', count($validatedRows)],
                ['Klasifikasi baru akan dibuat', count($newClassifications)],
                ['Lokasi baru akan dibuat', count($newLocations)],
                ['Barang (item) baru akan dibuat', count($newItems)],
            ]
        );

        return self::SUCCESS;
    }

    /**
     * @param  list<array<string, mixed>>  $validatedRows
     */
    private function runImport(array $validatedRows, AssetService $assetService): int
    {
        /** @var array<string, int> $classificationMap */
        $classificationMap = [];
        foreach (AssetClassification::query()->get(['id', 'name']) as $classification) {
            $classificationMap[$this->normalizeKey($classification->name)] = (int) $classification->id;
        }

        /** @var array<string, int> $locationMap */
        $locationMap = [];
        foreach (AssetLocation::query()->get(['id', 'name']) as $location) {
            $locationMap[$this->normalizeKey($location->name)] = (int) $location->id;
        }

        /** @var array<string, int> $itemMap */
        $itemMap = [];
        foreach (AssetItem::query()->get(['id', 'asset_classification_id', 'name']) as $item) {
            $itemMap["{$item->asset_classification_id}|{$this->normalizeKey($item->name)}"] = (int) $item->id;
        }

        $newClassificationsCount = 0;
        $newLocationsCount = 0;
        $newItemsCount = 0;
        $importedAssetsCount = 0;

        $progressBar = $this->output->createProgressBar(count($validatedRows));
        $progressBar->start();

        foreach ($validatedRows as $row) {
            $classificationName = (string) $row['classification_name'];
            $classificationKey = $this->normalizeKey($classificationName);

            if (! isset($classificationMap[$classificationKey])) {
                $classification = AssetClassification::create(['name' => $classificationName]);
                $classificationMap[$classificationKey] = (int) $classification->id;
                $newClassificationsCount++;
            }
            $classificationId = $classificationMap[$classificationKey];

            $locationName = (string) $row['location_name'];
            $locationKey = $this->normalizeKey($locationName);

            if (! isset($locationMap[$locationKey])) {
                $location = AssetLocation::create(['name' => $locationName]);
                $locationMap[$locationKey] = (int) $location->id;
                $newLocationsCount++;
            }
            $locationId = $locationMap[$locationKey];

            $itemName = (string) $row['item_name'];
            $itemCompositeKey = "{$classificationId}|{$this->normalizeKey($itemName)}";

            if (! isset($itemMap[$itemCompositeKey])) {
                $item = AssetItem::create([
                    'asset_classification_id' => $classificationId,
                    'name' => $itemName,
                ]);
                $itemMap[$itemCompositeKey] = (int) $item->id;
                $newItemsCount++;
            }
            $itemId = $itemMap[$itemCompositeKey];

            $assetService->create([
                'asset_classification_id' => $classificationId,
                'asset_location_id' => $locationId,
                'asset_item_id' => $itemId,
                'purchase_year' => $row['purchase_year'],
                'status' => $row['status'],
                'condition' => $row['condition'],
                'detail_item' => $row['detail_item'],
                'brand' => $row['brand'],
                'model_specification' => $row['model_specification'],
                'serial_number' => $row['serial_number'],
                'location_detail' => $row['location_detail'],
                'warranty_until' => $row['warranty_until'],
                'notes' => $row['notes'],
            ]);

            $importedAssetsCount++;
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        $this->info('Import inventaris aset selesai.');
        $this->table(
            ['Ringkasan', 'Jumlah'],
            [
                ['Aset berhasil diimpor', $importedAssetsCount],
                ['Klasifikasi baru ditambahkan', $newClassificationsCount],
                ['Lokasi baru ditambahkan', $newLocationsCount],
                ['Barang (item) baru ditambahkan', $newItemsCount],
            ]
        );

        return self::SUCCESS;
    }
}
