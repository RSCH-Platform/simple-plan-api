<?php

namespace Database\Seeders;

use App\Models\AssetClassification;
use App\Models\AssetItem;
use App\Models\AssetLocation;
use Illuminate\Database\Seeder;

class InventoryMasterSeeder extends Seeder
{
    public function run(): void
    {
        $classifications = $this->seedClassifications([
            'Tanah',
            'Bangunan',
            'Alat Sarpras',
            'Alat Medis',
            'Alat Elektronik',
            'Alat IT',
            'Kendaraan',
        ]);

        $this->seedLocations([
            'IGD',
            'Ruang IT',
            'ICU',
            'Poli Umum',
            'Radiologi',
            'Laboratorium',
            'Farmasi Rawat Jalan',
            'Farmasi Rawat Inap',
            'Gudang Farmasi',
            'Kamar Operasi',
            'CSSD',
            'Gizi',
            'Laundry',
            'Hemodialisis',
            'Perinatologi',
            'Ruang Bersalin',
            'Rekam Medis',
            'Keuangan',
            'Administrasi',
            'Gudang Umum',
        ]);

        $itemsByClassification = [
            'Alat Sarpras' => [
                'Meja',
                'Kursi',
                'Lemari',
                'AC 1 PK',
                'AC 2 PK',
                'Kulkas',
                'Dispenser',
                'Genset',
                'Pompa Air',
            ],
            'Alat Medis' => [
                'Bed Pasien',
                'Kursi Roda',
                'Brankar',
                'Infusion Pump',
                'Syringe Pump',
                'Patient Monitor',
                'EKG',
                'Defibrillator',
                'Tensimeter Digital',
                'Timbangan',
                'Lampu Periksa',
                'Lampu Operasi',
                'Suction Pump',
                'Nebulizer',
                'Autoclave',
            ],
            'Alat IT' => [
                'Komputer Desktop',
                'Laptop',
                'Monitor',
                'Printer',
                'Scanner',
                'UPS',
                'Server',
                'Switch',
                'Router',
                'Access Point',
                'Telepon IP',
                'Proyektor',
                'Televisi',
                'CCTV',
                'Mesin Absensi',
                'Handy Talky',
            ],
        ];

        foreach ($itemsByClassification as $classificationName => $itemNames) {
            $classification = $classifications[$classificationName];

            foreach ($itemNames as $itemName) {
                AssetItem::query()->firstOrCreate([
                    'asset_classification_id' => $classification->id,
                    'name' => $itemName,
                ]);
            }
        }
    }

    /**
     * @param  array<int, string>  $names
     * @return array<string, AssetClassification>
     */
    private function seedClassifications(array $names): array
    {
        $seeded = [];

        foreach ($names as $name) {
            $seeded[$name] = AssetClassification::query()->firstOrCreate([
                'name' => $name,
            ]);
        }

        return $seeded;
    }

    /**
     * @param  array<int, string>  $names
     */
    private function seedLocations(array $names): void
    {
        foreach ($names as $name) {
            AssetLocation::query()->firstOrCreate([
                'name' => $name,
            ]);
        }
    }
}
