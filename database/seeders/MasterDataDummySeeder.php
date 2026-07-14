<?php

namespace Database\Seeders;

use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Lantai;
use App\Models\Storage;
use App\Models\SubJenisKoleksi;
use Illuminate\Database\Seeder;

/**
 * Master data minimal untuk pengujian / bootstrap awal.
 *
 * Mengisi tabel yang jadi FK wajib pada import Data Koleksi:
 *   kelompok_koleksis -> jenis_koleksis -> sub_jenis_koleksis, serta storages -> lantais.
 *
 * Idempotent (firstOrCreate), aman dijalankan berulang:
 *   php artisan db:seed --class=MasterDataDummySeeder
 */
class MasterDataDummySeeder extends Seeder
{
    public function run(): void
    {
        // 1. Storage & Lantai
        $gudang = Storage::firstOrCreate(['nama' => 'Gudang Utama']);
        Lantai::firstOrCreate(['storage_id' => $gudang->id, 'nama' => 'Lantai 1']);
        Lantai::firstOrCreate(['storage_id' => $gudang->id, 'nama' => 'Lantai 2']);

        // 2. Kelompok -> Jenis -> SubJenis (kode = maks 3 karakter)
        $struktur = [
            'Batuan' => [
                'Batuan Beku'     => [['nama' => 'Granit', 'kode' => 'BBG'], ['nama' => 'Basalt', 'kode' => 'BBB']],
                'Batuan Sedimen'  => [['nama' => 'Batupasir', 'kode' => 'BSP']],
            ],
            'Fosil' => [
                'Fosil Vertebrata' => [['nama' => 'Tulang', 'kode' => 'FVT']],
            ],
            'Mineral' => [
                'Mineral Logam' => [['nama' => 'Emas', 'kode' => 'MLE']],
            ],
        ];

        foreach ($struktur as $namaKelompok => $jenisList) {
            $kelompok = KelompokKoleksi::firstOrCreate(
                ['name' => $namaKelompok],
                ['kategori_bmn' => 'Aset Tetap'],
            );

            foreach ($jenisList as $namaJenis => $subList) {
                $jenis = JenisKoleksi::firstOrCreate([
                    'nama_jenis_koleksi'  => $namaJenis,
                    'kelompok_koleksi_id' => $kelompok->id,
                ]);

                foreach ($subList as $sub) {
                    SubJenisKoleksi::firstOrCreate([
                        'nama_subjenis_koleksi' => $sub['nama'],
                        'jenis_koleksi_id'      => $jenis->id,
                        'kelompok_koleksi_id'   => $kelompok->id,
                    ], [
                        'kode' => $sub['kode'],
                    ]);
                }
            }
        }
    }
}
