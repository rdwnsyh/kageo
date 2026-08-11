<?php

namespace Database\Seeders;

use App\Models\DataKoleksi;
use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\SubJenisKoleksi;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder khusus untuk mengisi data koleksi dummy ke setiap tahapan role workflow (Kurator, Verifikator, Registrar, Admin BMN).
 *
 * Jalankan mandiri: php artisan db:seed --class=WorkflowDataTestingSeeder
 */
class WorkflowDataTestingSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ambil atau buat Master Kelompok, Jenis, SubJenis
        $kelompok = KelompokKoleksi::firstOrCreate(
            ['name' => 'Batuan'],
            ['kategori_bmn' => '13.02.05.01.01']
        );

        $jenis = JenisKoleksi::firstOrCreate(
            ['nama_jenis_koleksi' => 'Batuan Sedimen', 'kelompok_koleksi_id' => $kelompok->id]
        );

        $subJenis = SubJenisKoleksi::firstOrCreate(
            ['nama_subjenis_koleksi' => 'Batu Pasir', 'jenis_koleksi_id' => $jenis->id, 'kelompok_koleksi_id' => $kelompok->id],
            ['kode' => 'BT']
        );

        $adminUser = User::where('email', 'admin@kageo.id')->first() ?? User::first();
        $adminId = $adminUser?->id;
        $dataEntryUser = User::where('email', 'dataentry@kageo.id')->first() ?? $adminUser;

        $dataEntryUser2 = User::where('email', 'dataentry2@kageo.id')->first();

        // 2. Data Testing Per Tahapan Workflow
        $dummyItems = [
            // ─── 1. Antrian Data Entry (Draft) ──────────────────────────────────
            [
                'nama_koleksi'    => '[DRAFT] Sampel Batuan Sedimen Formasi Cidadap #1',
                'workflow_status' => DataKoleksi::WORKFLOW_DRAFT,
                'no_registrasi'   => null,
                'no_inventaris'   => null,
                'nup_bmn'         => null,
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser?->id,
            ],
            [
                'nama_koleksi'    => '[DRAFT] Sampel Mineral Galena Sukabumi #2',
                'workflow_status' => DataKoleksi::WORKFLOW_DRAFT,
                'no_registrasi'   => null,
                'no_inventaris'   => null,
                'nup_bmn'         => null,
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser?->id,
            ],
            [
                'nama_koleksi'    => '[DRAFT] Sampel Fosil Leaf Impression Majalengka #3',
                'workflow_status' => DataKoleksi::WORKFLOW_DRAFT,
                'no_registrasi'   => null,
                'no_inventaris'   => null,
                'nup_bmn'         => null,
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser?->id,
            ],
            [
                'nama_koleksi'    => '[DRAFT] Sampel Batuan Andesit Karangbolong #4',
                'workflow_status' => DataKoleksi::WORKFLOW_DRAFT,
                'no_registrasi'   => null,
                'no_inventaris'   => null,
                'nup_bmn'         => null,
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser2?->id ?? $dataEntryUser?->id,
            ],
            [
                'nama_koleksi'    => '[DRAFT] Sampel Mineral Belerang Kawah Ijen #5',
                'workflow_status' => DataKoleksi::WORKFLOW_DRAFT,
                'no_registrasi'   => null,
                'no_inventaris'   => null,
                'nup_bmn'         => null,
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser2?->id ?? $dataEntryUser?->id,
            ],

            // ─── 2. Antrian Kurator (Menunggu Kurator) ─────────────────────────
            [
                'nama_koleksi'    => '[KURATOR] Sampel Fosil Vertebrata Sangiran #1',
                'workflow_status' => DataKoleksi::WORKFLOW_KURATOR,
                'no_registrasi'   => null,
                'no_inventaris'   => null,
                'nup_bmn'         => null,
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser?->id,
            ],
            [
                'nama_koleksi'    => '[KURATOR] Sampel Mineral Kuarsa Gunung Ceremai #2',
                'workflow_status' => DataKoleksi::WORKFLOW_KURATOR,
                'no_registrasi'   => null,
                'no_inventaris'   => null,
                'nup_bmn'         => null,
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser?->id,
            ],

            // ─── 3. Antrian Verifikator (Menunggu Verifikasi) ─────────────────
            [
                'nama_koleksi'    => '[VERIFIKATOR] Batuan Basalt Volkanik Gunung Gede #1',
                'workflow_status' => DataKoleksi::WORKFLOW_VERIFIKATOR,
                'no_registrasi'   => null,
                'no_inventaris'   => null,
                'nup_bmn'         => null,
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser?->id,
            ],
            [
                'nama_koleksi'    => '[VERIFIKATOR] Batuan Gamping Karst Padalarang #2',
                'workflow_status' => DataKoleksi::WORKFLOW_VERIFIKATOR,
                'no_registrasi'   => null,
                'no_inventaris'   => null,
                'nup_bmn'         => null,
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser?->id,
            ],

            // ─── 4. Antrian Registrar (Menunggu Registrar) ────────────────────
            [
                'nama_koleksi'    => '[REGISTRAR] Sampel Diorit Kuarsa Purwakarta #1',
                'workflow_status' => DataKoleksi::WORKFLOW_REGISTRAR,
                'no_registrasi'   => null,
                'no_inventaris'   => null,
                'nup_bmn'         => null,
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser?->id,
            ],
            [
                'nama_koleksi'    => '[REGISTRAR] Sampel Granit Geopark Belitung #2',
                'workflow_status' => DataKoleksi::WORKFLOW_REGISTRAR,
                'no_registrasi'   => null,
                'no_inventaris'   => null,
                'nup_bmn'         => null,
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser?->id,
            ],

            // ─── 5. Admin BMN - Belum Ditetapkan NUP ───────────────────────────
            [
                'nama_koleksi'    => '[ADMIN BMN - BELUM NUP] Batuan Metamorf Slate Subang #1',
                'workflow_status' => DataKoleksi::WORKFLOW_SELESAI,
                'no_registrasi'   => 'MGB00000088',
                'no_inventaris'   => 'BT000088',
                'nup_bmn'         => null,
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser?->id,
            ],
            [
                'nama_koleksi'    => '[ADMIN BMN - BELUM NUP] Fosil Ammonit Sukabumi #2',
                'workflow_status' => DataKoleksi::WORKFLOW_SELESAI,
                'no_registrasi'   => 'MGB00000089',
                'no_inventaris'   => 'BT000089',
                'nup_bmn'         => null,
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser?->id,
            ],

            // ─── 6. Admin BMN - Sudah Ditetapkan NUP ───────────────────────────
            [
                'nama_koleksi'    => '[ADMIN BMN - SUDAH NUP] Batuan Obsidian Garut #1',
                'workflow_status' => DataKoleksi::WORKFLOW_SELESAI,
                'no_registrasi'   => 'MGB00000090',
                'no_inventaris'   => 'BT000090',
                'nup_bmn'         => '100293848123',
                'catatan_return'  => null,
                'created_by'      => $dataEntryUser?->id,
            ],

            // ─── 7. Dikembalikan ke Kurator ───────────────────────────────────
            [
                'nama_koleksi'    => '[REVISI KURATOR] Fosil Jejak Karangsambung',
                'workflow_status' => DataKoleksi::WORKFLOW_KEMBALI_KE_KURATOR,
                'no_registrasi'   => null,
                'no_inventaris'   => null,
                'nup_bmn'         => null,
                'catatan_return'  => 'Harap perbaiki koordinat lokasi dan foto sampel koleksi.',
                'created_by'      => $dataEntryUser?->id,
            ],

            // ─── 8. Dikembalikan ke Verifikator ───────────────────────────────
            [
                'nama_koleksi'    => '[REVISI VERIFIKATOR] Batuan Andesit Gunung Tangkuban Parahu',
                'workflow_status' => DataKoleksi::WORKFLOW_KEMBALI_KE_VERIFIKATOR,
                'no_registrasi'   => null,
                'no_inventaris'   => null,
                'nup_bmn'         => null,
                'catatan_return'  => 'Data perolehan dan nomor awal belum sesuai dokumen verifikasi.',
                'created_by'      => $dataEntryUser?->id,
            ],
        ];

        foreach ($dummyItems as $item) {
            DataKoleksi::updateOrCreate(
                ['nama_koleksi' => $item['nama_koleksi']],
                [
                    'kelompok_koleksi_id' => $kelompok->id,
                    'jenis_koleksi_id'    => $jenis->id,
                    'sub_jenis_koleksi_id' => $subJenis->id,
                    'kode_koleksi'        => 'BT',
                    'workflow_status'     => $item['workflow_status'],
                    'no_registrasi'       => $item['no_registrasi'],
                    'no_inventaris'       => $item['no_inventaris'],
                    'nup_bmn'             => $item['nup_bmn'],
                    'catatan_return'      => $item['catatan_return'],
                    'satuan'              => 'Buah',
                    'kondisi'             => 'Baik',
                    'ditemukan'           => 'Dalam Negeri',
                    'propinsi'            => 'Jawa Barat',
                    'kota'                => 'Bandung',
                    'created_by'          => $item['created_by'] ?? $adminId,
                    'updated_by'          => $adminId,
                ]
            );
        }

        if (isset($this->command)) {
            $this->command->info('WorkflowDataTestingSeeder: Data dummy untuk setiap role workflow berhasil di-seed.');
        }
    }
}
