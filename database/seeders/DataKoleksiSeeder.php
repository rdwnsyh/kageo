<?php

namespace Database\Seeders;

use App\Models\DataKoleksi;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Lantai;
use App\Models\Storage;
use App\Models\SubJenisKoleksi;
use App\Models\UmurGeologi;
use App\Models\User;
use Illuminate\Database\Seeder;

class DataKoleksiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminUser = User::first();
        $adminId = $adminUser ? $adminUser->id : null;

        $storages = Storage::all();
        $umurGeologis = UmurGeologi::all();

        $subJenisKoleksis = SubJenisKoleksi::with(['jenis_koleksi', 'kelompok_koleksi'])->get();

        if ($subJenisKoleksis->isEmpty()) {
            $this->command->warn('⚠️ Tidak ada SubJenisKoleksi. Jalankan MasterDataDummySeeder terlebih dahulu.');
            return;
        }

        $pulauas = ['SUMATERA', 'JAWA', 'BALI dan NUSA TENGGARA', 'KALIMANTAN', 'SULAWESI', 'MALUKU dan PAPUA'];
        $provinsiNames = ['Aceh', 'Jawa Barat', 'Bali', 'Kalimantan Barat', 'Sulawesi Utara', 'Papua'];
        $kotaNames = ['Kab. Aceh Selatan', 'Kota Bandung', 'Kota Denpasar', 'Kab. Sambas', 'Kota Manado', 'Kab. Timika'];

        $namaKoleksis = [
            'Batuan Granit Sampel A1',
            'Fosil Trilobita Koleksi Museum',
            'Mineral Kuarsa Murni',
            'Batuan Basalt Formasi Kuno',
            'Kristal Ametis Alami',
            'Batuan Sedimen Batupasir',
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

        foreach ($subJenisKoleksis as $index => $subJenis) {
            $kelompok = $subJenis->kelompok_koleksi;
            $jenis = $subJenis->jenis_koleksi;

            $storage = $storages[$counter % count($storages)] ?? $storages->first();
            $lantai = Lantai::where('storage_id', $storage?->id)->first();

            $umurBawah = $umurGeologis->skip($counter % 5)->first();
            $umurAtas = $umurGeologis->skip(($counter % 5) + 1)->first() ?? $umurBawah;

            $pulauIndex = $counter % count($pulauas);
            $noReg = str_pad($counter + 1, 12, '0', STR_PAD_LEFT);
            $noInv = str_pad($counter + 1, 9, '0', STR_PAD_LEFT);

            DataKoleksi::create([
                'kategori_bmn' => $kelompok->kategori_bmn ?? '13.02.05.01.01',
                'nup_bmn' => 1000 + $counter,
                'no_registrasi' => $noReg,
                'no_inventaris' => $noInv,
                'no_awal' => 'AWAL-' . str_pad($counter + 1, 5, '0', STR_PAD_LEFT),
                'satuan' => ['Buah', 'Unit', 'Set'][$counter % 3],
                'kelompok_koleksi_id' => $kelompok->id,
                'jenis_koleksi_id' => $jenis->id,
                'sub_jenis_koleksi_id' => $subJenis->id,
                'kode_koleksi' => $subJenis->kode ?? 'KOL',
                'storage_id' => $storage?->id,
                'lantai_id' => $lantai?->id,
                'no_lajur' => (string)(($counter % 10) + 1),
                'no_lemari' => (string)(($counter % 20) + 1),
                'no_laci' => (string)(($counter % 15) + 1),
                'no_slot' => (string)(($counter % 30) + 1),
                'ruang_penyimpanan' => substr($storage?->nama ?? 'Storage', 0, 12),
                'lokasi' => 'Rak Penyimpanan Utama Sektor ' . chr(65 + $pulauIndex),
                'kondisi' => ['Baik', 'Rusak Ringan', 'Rusak Berat'][$counter % 3],
                'nama_koleksi' => $namaKoleksis[$counter % count($namaKoleksis)],
                'deskripsi_koleksi' => 'Deskripsi rinci koleksi ' . $namaKoleksis[$counter % count($namaKoleksis)] . ' yang ditemukan di wilayah ' . $provinsiNames[$pulauIndex] . '. Memiliki signifikansi sejarah geologi.',
                'nama_formasi' => $formasiNames[$counter % count($formasiNames)],
                'umur_geologi' => ($umurBawah?->nama ?? 'Plistosen Bawah') . ' - ' . ($umurAtas?->nama ?? 'Plistosen Atas'),
                'umur_geologi_bawah_id' => $umurBawah?->id,
                'umur_geologi_atas_id' => $umurAtas?->id,
                'ditemukan' => 'Dalam Negeri',
                'pulau' => $pulauas[$pulauIndex],
                'propinsi' => $provinsiNames[$pulauIndex],
                'kota' => $kotaNames[$pulauIndex],
                'alamat' => 'Jl. Geologi No. ' . ($counter + 10) . ', ' . $kotaNames[$pulauIndex],
                'latitude' => '-' . (6 + ($counter % 3)) . '.' . (175400 + ($counter * 123)),
                'longitude' => (106 + ($counter % 10)) . '.' . (827200 + ($counter * 456)),
                'elevasi' => (string)(250 + ($counter * 50)),
                'skala' => ['1:10000', '1:25000', '1:50000', '1:100000', '1:250000'][$counter % 5],
                'lembar_peta_geologi' => ['Lembar ' . $kotaNames[$pulauIndex], 'No. Sheet ' . (1208 + $counter)],
                'cara_perolehan' => ['Pembelian', 'Pembuatan', 'Hibah', 'Penyelidikan Geologi', 'Ekskavasi'][$counter % 5],
                'tahun_perolehan' => (string)(2010 + ($counter % 14)),
                'kolektor' => 'Dr. Geolog ' . chr(65 + $counter),
                'kepemilikan_awal' => 'Museum Geologi ESDM',
                'publikasi' => 'Jurnal Geologi Indonesia Vol.' . ($counter + 1) . ' No.' . (($counter % 4) + 1) . ' Tahun ' . (2015 + ($counter % 9)),
                'url' => 'https://museumgeologi.id/koleksi/' . $noInv,
                'determinator' => 'Prof. Dr. ' . ['Ahmad', 'Budi', 'Citra', 'Dedi', 'Eka', 'Faisal'][$pulauIndex],
                'keterangan' => 'Koleksi dalam kondisi terpelihara baik. Rutin divalidasi oleh tim kurator.',
                'gambar' => ['koleksi/sample_' . ($counter + 1) . '.jpg'],
                'audio' => 'koleksi/audio_' . ($counter + 1) . '.mp3',
                'video' => 'koleksi/video_' . ($counter + 1) . '.mp4',
                'document' => 'koleksi/doc_' . ($counter + 1) . '.pdf',
                'status_koleksi' => ['Disimpan', 'Dipinjam', 'Dikonservasi/ Diperbaiki'][$counter % 3],
                'workflow_status' => DataKoleksi::WORKFLOW_KURATOR,
                'created_by' => $adminId,
                'updated_by' => $adminId,
            ]);

            $counter++;
        }

        $this->command->info('✅ Berhasil membuat ' . $counter . ' data koleksi dummy dengan kolom terisi 100%');
    }
}
