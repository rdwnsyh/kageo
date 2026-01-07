<?php

namespace Database\Seeders;

use App\Models\DataKoleksi;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Storage;
use App\Models\SubJenisKoleksi;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DataKoleksiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all kelompok koleksi
        $kelompokKoleksis = KelompokKoleksi::all();

        // Sample data arrays
        $pulauas = ['SUMATERA', 'JAWA', 'BALI dan NUSA TENGGARA', 'KALIMANTAN', 'SULAWESI', 'MALUKU dan PAPUA'];
        $provinsis = ['11', '31', '51', '61', '71', '81']; // Sample province codes
        $provinsiNames = ['ACEH', 'DKI JAKARTA', 'BALI', 'KALIMANTAN BARAT', 'SULAWESI UTARA', 'MALUKU'];
        $kotas = ['11.01', '31.71', '51.01', '61.01', '71.01', '81.01']; // Sample city codes
        $kotaNames = ['KAB. ACEH SELATAN', 'KOTA JAKARTA SELATAN', 'KOTA DENPASAR', 'KAB. SAMBAS', 'KOTA MANADO', 'KAB. MALUKU TENGAH'];

        $namaKoleksis = [
            'Batuan Granit',
            'Fosil Trilobita',
            'Mineral Kuarsa',
            'Batuan Basalt',
            'Kristal Ametis',
            'Batuan Sedimen',
        ];

        $formasiNames = [
            'Formasi Rajamandala',
            'Formasi Klapanunggal',
            'Formasi Sentolo',
            'Formasi Warukin',
            'Formasi Latimojong',
            'Formasi Kais',
        ];

        $counter = 0;

        foreach ($kelompokKoleksis as $index => $kelompok) {
            // Get first jenis_koleksi for this kelompok
            $jenisKoleksi = JenisKoleksi::where('kelompok_koleksi_id', $kelompok->id)->first();

            if (!$jenisKoleksi) {
                continue; // Skip if no jenis_koleksi found
            }

            // Get first sub_jenis_koleksi for this jenis
            $subJenisKoleksi = SubJenisKoleksi::where('jenis_koleksi_id', $jenisKoleksi->id)->first();

            if (!$subJenisKoleksi) {
                continue; // Skip if no sub_jenis_koleksi found
            }

            // Get first storage
            $storage = Storage::first();

            $pulauIndex = $counter % count($pulauas);
            $noReg = str_pad($counter + 1, 12, '0', STR_PAD_LEFT);
            $noInv = str_pad($counter + 1, 9, '0', STR_PAD_LEFT);

            DataKoleksi::create([
                'kategori_bmn' => $kelompok->kategori_bmn ?? '13.02.05.01.01',
                'nup_bmn' => 1000 + $counter,
                'no_registrasi' => $noReg,
                'no_inventaris' => $noInv,
                'no_awal' => 'AWAL-' . str_pad($counter + 1, 5, '0', STR_PAD_LEFT),
                'satuan' => ['Buah', 'Unit', 'Set'][rand(0, 2)],
                'kelompok_koleksi_id' => $kelompok->id,
                'jenis_koleksi_id' => $jenisKoleksi->id,
                'sub_jenis_koleksi_id' => $subJenisKoleksi->id,
                'kode_koleksi' => $subJenisKoleksi->kode ?? 'KOL',
                'storage_id' => $storage?->id,
                'lantai_id' => null,
                'no_lajur' => rand(1, 10),
                'no_lemari' => rand(1, 20),
                'no_laci' => rand(1, 15),
                'no_slot' => rand(1, 30),
                'ruang_penyimpanan' => 'Storage',
                'lokasi' => null,
                'kondisi' => ['Baik', 'Rusak Ringan', 'Rusak Berat'][rand(0, 2)],
                'nama_koleksi' => $namaKoleksis[$pulauIndex],
                'deskripsi_koleksi' => 'Deskripsi koleksi ' . $namaKoleksis[$pulauIndex] . ' yang ditemukan di wilayah ' . $provinsiNames[$pulauIndex] . '. Koleksi ini memiliki nilai ilmiah yang tinggi untuk penelitian geologi.',
                'nama_formasi' => $formasiNames[$pulauIndex],
                'umur_geologi' => ['Paleozoikum', 'Mesozoikum', 'Kenozoikum', 'Tersier', 'Kuarter'][rand(0, 4)],
                'ditemukan' => 'Dalam Negeri',
                'pulau' => $pulauas[$pulauIndex],
                'propinsi' => $provinsis[$pulauIndex],
                'kota' => $kotas[$pulauIndex],
                'alamat' => 'Jl. Geologi No. ' . rand(1, 100) . ', ' . $kotaNames[$pulauIndex],
                'latitude' => '-' . rand(1, 8) . '.' . rand(100000, 999999),
                'longitude' => rand(95, 141) . '.' . rand(100000, 999999),
                'elevasi' => rand(0, 3000) . ' mdpl',
                'skala' => ['1:10000', '1:25000', '1:50000', '1:100000', '1:250000'][rand(0, 4)],
                'lembar_peta_geologi' => 'Lembar ' . $kotaNames[$pulauIndex],
                'cara_perolehan' => ['Pembelian', 'Pembuatan', 'Hibah', 'Penyelidikan Geologi', 'Ekskavasi'][rand(0, 4)],
                'tahun_perolehan' => (string)rand(2010, 2024),
                'kolektor' => 'Dr. Geolog ' . chr(65 + $counter),
                'kepemilikan_awal' => 'Museum Geologi',
                'publikasi' => 'Jurnal Geologi Indonesia Vol.' . rand(1, 50) . ' No.' . rand(1, 4) . ' Tahun ' . rand(2015, 2024),
                'url' => 'https://museumgeologi.id/koleksi/' . $noInv,
                'determinator' => 'Prof. ' . ['Ahmad', 'Budi', 'Citra', 'Dedi', 'Eka', 'Faisal'][$pulauIndex],
                'keterangan' => 'Koleksi dalam kondisi baik dan terawat. Memerlukan perawatan rutin setiap 6 bulan sekali.',
                'status_koleksi' => ['Disimpan', 'Dipinjam', 'Dikonservasi/ Diperbaiki'][rand(0, 2)],
            ]);

            $counter++;
        }

        $this->command->info('✅ Berhasil membuat ' . $counter . ' data koleksi dummy (satu untuk setiap kelompok koleksi)');
    }
}
