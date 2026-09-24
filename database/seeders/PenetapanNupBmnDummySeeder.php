<?php

namespace Database\Seeders;

use App\Models\DataKoleksi;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\SubJenisKoleksi;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data dummy untuk menu Penetapan NUP BMN: koleksi berstatus selesai
 * (sudah punya no. registrasi), sebagian belum dan sebagian sudah ber-NUP.
 *
 * Jalankan mandiri: php artisan db:seed --class=PenetapanNupBmnDummySeeder
 * Aman dijalankan berulang (updateOrCreate per nama koleksi).
 */
class PenetapanNupBmnDummySeeder extends Seeder
{
    public function run(): void
    {
        $kelompok = KelompokKoleksi::firstOrCreate(
            ['name' => 'Batuan & Mineral'],
            ['kategori_bmn' => '6.06.01.05.005']
        );

        $jenis = JenisKoleksi::firstOrCreate(
            ['nama_jenis_koleksi' => 'Mineral', 'kelompok_koleksi_id' => $kelompok->id]
        );

        $subJenis = SubJenisKoleksi::firstOrCreate(
            ['nama_subjenis_koleksi' => 'Mineral Silikat', 'jenis_koleksi_id' => $jenis->id, 'kelompok_koleksi_id' => $kelompok->id],
            ['kode' => 'BMI']
        );

        $kodeKoleksi = $subJenis->kode ?: 'BMI';
        $adminId = (User::where('email', 'admin@kageo.id')->first() ?? User::first())?->id;

        // [nama koleksi, NUP BMN (null = belum ditetapkan)]
        $items = [
            ['Kuarsa Bening Pacitan', null],
            ['Kalsit Kristal Padalarang', null],
            ['Pirit Kubik Cikotok', null],
            ['Galena Tasikmalaya', null],
            ['Malakit Bogor', null],
            ['Feldspar Ortoklas Bangka', null],
            ['Kasiterit Belitung', '6060105005000101'],
            ['Magnetit Lampung', '6060105005000102'],
            ['Kalkopirit Grasberg', '6060105005000103'],
            ['Obsidian Garut', '6060105005000104'],
        ];

        foreach ($items as [$nama, $nup]) {
            $nama = '[DUMMY NUP] '.$nama;
            $existing = DataKoleksi::where('nama_koleksi', $nama)->first();

            DataKoleksi::updateOrCreate(
                ['nama_koleksi' => $nama],
                [
                    'kategori_bmn' => $kelompok->kategori_bmn,
                    'kelompok_koleksi_id' => $kelompok->id,
                    'jenis_koleksi_id' => $jenis->id,
                    'sub_jenis_koleksi_id' => $subJenis->id,
                    'kode_koleksi' => $kodeKoleksi,
                    'workflow_status' => DataKoleksi::WORKFLOW_SELESAI,
                    'no_registrasi' => $existing?->no_registrasi ?: DataKoleksi::generateNextNoRegistrasi(),
                    'no_inventaris' => $existing?->no_inventaris ?: DataKoleksi::generateNextNoInventaris($kodeKoleksi),
                    'nup_bmn' => $nup,
                    'satuan' => 'Buah',
                    'kondisi' => 'Baik',
                    'ditemukan' => 'Dalam Negeri',
                    'propinsi' => 'Jawa Barat',
                    'kota' => 'Bandung',
                    'created_by' => $existing?->created_by ?? $adminId,
                    'updated_by' => $adminId,
                ]
            );
        }

        $this->command?->info('PenetapanNupBmnDummySeeder: 10 koleksi dummy (6 belum NUP, 4 sudah NUP) berhasil di-seed.');
    }
}
