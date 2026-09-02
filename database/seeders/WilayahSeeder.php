<?php

namespace Database\Seeders;

use App\Models\Wilayah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WilayahSeeder extends Seeder
{
    /**
     * Seed master data Wilayah Indonesia (38 Provinsi, 514 Kota/Kabupaten).
     *
     * Idempotent: aman dijalankan berulang.
     */
    public function run(): void
    {
        $dataPath = __DIR__ . '/data/wilayah_data.php';

        if (! file_exists($dataPath)) {
            $this->command->error("Data file not found: {$dataPath}");
            return;
        }

        $data = require $dataPath;

        DB::transaction(function () use ($data) {
            // Seed Provinsi
            if (isset($data['provinsi']) && is_array($data['provinsi'])) {
                foreach ($data['provinsi'] as $item) {
                    Wilayah::updateOrCreate(
                        ['kode' => $item['kode']],
                        [
                            'nama' => strtoupper($item['nama']),
                            'level' => 'provinsi',
                            'parent_kode' => null,
                        ]
                    );
                }
            }

            // Seed Kota / Kabupaten
            if (isset($data['kota']) && is_array($data['kota'])) {
                foreach ($data['kota'] as $item) {
                    Wilayah::updateOrCreate(
                        ['kode' => $item['kode']],
                        [
                            'nama' => strtoupper($item['nama']),
                            'level' => 'kota',
                            'parent_kode' => $item['parent_kode'] ?? null,
                        ]
                    );
                }
            }
        });

        $provinsiCount = Wilayah::where('level', 'provinsi')->count();
        $kotaCount = Wilayah::where('level', 'kota')->count();

        if (isset($this->command)) {
            $this->command->info("Seeded Wilayah successfully: {$provinsiCount} Provinsi, {$kotaCount} Kota/Kabupaten.");
        }
    }
}
