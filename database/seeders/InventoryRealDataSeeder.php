<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetClassification;
use App\Models\AssetItem;
use App\Models\AssetLocation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

class InventoryRealDataSeeder extends Seeder
{
    private ?string $csvPath = null;

    /** @var array<int, string> */
    private const DEFAULT_CLASSIFICATIONS = [
        1 => 'Tanah',
        2 => 'Bangunan',
        3 => 'Alat Sarpras',
        4 => 'Alat Medis',
        5 => 'Alat Elektronik',
        6 => 'Alat IT',
        7 => 'Kendaraan',
    ];

    public function setCsvPath(string $csvPath): self
    {
        $this->csvPath = $csvPath;

        return $this;
    }

    public function getCsvPath(): string
    {
        if ($this->csvPath !== null) {
            return $this->csvPath;
        }

        foreach ($this->defaultCandidatePaths() as $candidatePath) {
            if (is_file($candidatePath) && is_readable($candidatePath)) {
                return $candidatePath;
            }
        }

        return $this->primaryDefaultCsvPath();
    }

    /**
     * @return list<string>
     */
    private function defaultCandidatePaths(): array
    {
        return [
            $this->primaryDefaultCsvPath(),
            storage_path('app/seed/inventory_clean.csv'),
            storage_path('app/inventory_clean.csv'),
        ];
    }

    private function primaryDefaultCsvPath(): string
    {
        return storage_path('app/imports/inventory_clean.csv');
    }

    public function run(?string $csvPath = null): void
    {
        $resolvedPath = $csvPath ?? $this->getCsvPath();

        if (! is_file($resolvedPath) || ! is_readable($resolvedPath)) {
            $primaryPath = $this->primaryDefaultCsvPath();
            $fallbackPath = storage_path('app/inventory_clean.csv');

            $this->command?->error(
                "File CSV tidak ditemukan atau tidak dapat dibaca di {$resolvedPath}. "
                ."Letakkan file inventory_clean.csv di {$primaryPath} (atau {$fallbackPath}) terlebih dahulu sebelum menjalankan seeder."
            );

            return;
        }

        if (Asset::exists()) {
            $this->command?->info('Tabel assets sudah terisi. InventoryRealDataSeeder dilewati untuk mencegah duplikasi.');

            return;
        }

        Schema::disableForeignKeyConstraints();
        try {
            AssetItem::query()->delete();
            AssetLocation::query()->delete();
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        foreach (self::DEFAULT_CLASSIFICATIONS as $code => $name) {
            AssetClassification::query()->firstOrCreate(
                ['code' => $code],
                ['name' => $name]
            );
        }

        $exitCode = Artisan::call('inventory:import', [
            'file' => $resolvedPath,
        ], $this->command?->getOutput());

        if ($exitCode !== 0) {
            $this->command?->error('InventoryRealDataSeeder gagal mengimpor data dari CSV.');

            return;
        }

        $totalAssets = Asset::count();
        $this->command?->info("InventoryRealDataSeeder selesai. Total aset berhasil di-seed: {$totalAssets}.");
    }
}
