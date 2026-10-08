<?php

namespace Database\Seeders;

use App\Models\DataKoleksi;
use App\Models\Lantai;
use App\Models\Storage;
use App\Models\SubJenisKoleksi;
use App\Models\User;
use Illuminate\Database\Seeder;

class KoleksiLuarNegeriSeeder extends Seeder
{
    /**
     * Seed beberapa koleksi dummy dengan lokasi temuan di luar negeri.
     */
    public function run(): void
    {
        $adminId = User::first()?->id;
        $storage = Storage::first();
        $lantai = Lantai::where('storage_id', $storage?->id)->first();
        $subJenisKoleksis = SubJenisKoleksi::with(['jenis_koleksi', 'kelompok_koleksi'])->get();

        if ($subJenisKoleksis->isEmpty()) {
            $this->command->warn('⚠️ Tidak ada SubJenisKoleksi. Jalankan MasterDataDummySeeder terlebih dahulu.');

            return;
        }

        $items = [
            [
                'nama_koleksi' => 'Fosil Amonit Dorset',
                'pulau' => 'Eropa',
                'propinsi' => 'Dorset',
                'kota' => 'Lyme Regis',
                'alamat' => 'Jurassic Coast, Dorset',
                'latitude' => '50.7250',
                'longitude' => '-2.9360',
                'nama_formasi' => 'Blue Lias Formation',
                'deskripsi_koleksi' => 'Fosil amonit dari tebing Jurassic Coast, Inggris. Hibah pertukaran koleksi dengan museum mitra di Eropa.',
            ],
            [
                'nama_koleksi' => 'Batuan Obsidian Islandia',
                'pulau' => 'Eropa',
                'propinsi' => 'Suðurland',
                'kota' => 'Landmannalaugar',
                'alamat' => 'Kawasan Fjallabak',
                'latitude' => '63.9900',
                'longitude' => '-19.0600',
                'nama_formasi' => 'Torfajökull Volcanic Complex',
                'deskripsi_koleksi' => 'Obsidian hitam mengilap hasil pembekuan cepat lava riolitik di kompleks vulkanik Torfajökull, Islandia.',
            ],
            [
                'nama_koleksi' => 'Mineral Kuarsa Arkansas',
                'pulau' => 'Amerika',
                'propinsi' => 'Arkansas',
                'kota' => 'Hot Springs',
                'alamat' => 'Ouachita Mountains',
                'latitude' => '34.5037',
                'longitude' => '-93.0552',
                'nama_formasi' => 'Crystal Mountain Sandstone',
                'deskripsi_koleksi' => 'Kristal kuarsa bening dari Pegunungan Ouachita, Arkansas, Amerika Serikat.',
            ],
        ];

        foreach ($items as $i => $item) {
            $subJenis = $subJenisKoleksis[$i % $subJenisKoleksis->count()];
            $nomor = 900 + $i + 1;

            DataKoleksi::updateOrCreate(
                ['no_registrasi' => str_pad($nomor, 12, '0', STR_PAD_LEFT)],
                $item + [
                    'kategori_bmn' => $subJenis->kelompok_koleksi->kategori_bmn ?? '13.02.05.01.01',
                    'no_inventaris' => str_pad($nomor, 9, '0', STR_PAD_LEFT),
                    'satuan' => 'Buah',
                    'kelompok_koleksi_id' => $subJenis->kelompok_koleksi->id,
                    'jenis_koleksi_id' => $subJenis->jenis_koleksi->id,
                    'sub_jenis_koleksi_id' => $subJenis->id,
                    'kode_koleksi' => $subJenis->kode ?? 'KOL',
                    'storage_id' => $storage?->id,
                    'lantai_id' => $lantai?->id,
                    'no_lajur' => '1',
                    'no_lemari' => '2',
                    'no_laci' => (string) ($i + 1),
                    'no_slot' => (string) ($i + 1),
                    'kondisi' => 'Baik',
                    'ditemukan' => 'Luar Negeri',
                    'cara_perolehan' => 'Hibah',
                    'tahun_perolehan' => '2022',
                    'kepemilikan_awal' => 'Museum Mitra Luar Negeri',
                    'status_koleksi' => 'Disimpan',
                    'workflow_status' => DataKoleksi::WORKFLOW_SELESAI,
                    'created_by' => $adminId,
                    'updated_by' => $adminId,
                ]
            );
        }

        $this->command->info('✅ Berhasil membuat '.count($items).' data koleksi luar negeri dummy');
    }
}
