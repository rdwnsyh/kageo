<?php

namespace Database\Seeders;

use App\Models\JenisKoleksi;
use App\Models\KelompokKoleksi;
use App\Models\Lantai;
use App\Models\Storage;
use App\Models\SubJenisKoleksi;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Master data lengkap untuk pengujian / bootstrap awal.
 *
 * Mengisi tabel master:
 *   kelompok_koleksis -> jenis_koleksis -> sub_jenis_koleksis, serta storages -> lantais.
 */
class MasterDataDummySeeder extends Seeder
{
    public function run(): void
    {
        $adminUser = User::first();
        $adminId = $adminUser ? $adminUser->id : null;

        // 1. Storage & Lantai (dengan semua kolom terisi)
        $storagesData = [
            ['nama' => 'Gudang Utama - Gedung A', 'lantais' => ['Lantai 1 Utama', 'Lantai 2 Utama']],
            ['nama' => 'Gudang Penyimpanan B',     'lantais' => ['Lantai 1 Gudang B', 'Lantai 2 Gudang B']],
            ['nama' => 'Ruang Konservasi C',      'lantais' => ['Lantai Dasar Ruang C']],
        ];

        foreach ($storagesData as $sData) {
            $gudang = Storage::firstOrCreate(
                ['nama' => $sData['nama']],
                [
                    'created_by' => $adminId,
                    'updated_by' => $adminId,
                ]
            );

            foreach ($sData['lantais'] as $lantaiNama) {
                Lantai::firstOrCreate(
                    [
                        'storage_id' => $gudang->id,
                        'nama'       => $lantaiNama,
                    ],
                    [
                        'created_by' => $adminId,
                        'updated_by' => $adminId,
                    ]
                );
            }
        }

        // 2. Kelompok -> Jenis -> SubJenis (lengkap dengan semua kolom)
        $struktur = [
            'Batuan' => [
                'kategori_bmn' => '13.02.05.01.01',
                'gambar'       => 'kelompok/batuan.png',
                'jenis' => [
                    'Batuan Beku' => [
                        ['nama' => 'Granit', 'kode' => 'BBG'],
                        ['nama' => 'Basalt', 'kode' => 'BBB'],
                        ['nama' => 'Andesit', 'kode' => 'BBA'],
                    ],
                    'Batuan Sedimen' => [
                        ['nama' => 'Batupasir', 'kode' => 'BSP'],
                        ['nama' => 'Batu gamping', 'kode' => 'BSG'],
                    ],
                    'Batuan Metamorf' => [
                        ['nama' => 'Marmer', 'kode' => 'BMM'],
                        ['nama' => 'Gneis', 'kode' => 'BMG'],
                    ],
                    'Batuan Lain (Tanpa Sub Jenis)' => []
                ],
            ],
            'Fosil' => [
                'kategori_bmn' => '13.02.05.02.01',
                'gambar'       => 'kelompok/fosil.png',
                'jenis' => [
                    'Fosil Vertebrata' => [
                        ['nama' => 'Tulang', 'kode' => 'FVT'],
                        ['nama' => 'Gigi Mammut', 'kode' => 'FVG'],
                    ],
                    'Fosil Invertebrata' => [
                        ['nama' => 'Mollusca', 'kode' => 'FIM'],
                    ],
                    'Fosil Paleobotani' => [
                        ['nama' => 'Daun Purba', 'kode' => 'FPD'],
                    ],
                    'Fosil Mikrofosil' => [
                        ['nama' => 'Foraminifera', 'kode' => 'FMF'],
                    ],
                ],
            ],
            'Mineral' => [
                'kategori_bmn' => '13.02.05.03.01',
                'gambar'       => 'kelompok/mineral.png',
                'jenis' => [
                    'Mineral Logam' => [
                        ['nama' => 'Emas', 'kode' => 'MLE'],
                        ['nama' => 'Pirit', 'kode' => 'MLP'],
                    ],
                    'Mineral Non-Logam' => [
                        ['nama' => 'Kuarsa', 'kode' => 'MNK'],
                        ['nama' => 'Kalsit', 'kode' => 'MNL'],
                    ]
                ],
            ],
            'Manfaat dan Bencana Geologi' => [
                'kategori_bmn' => '13.02.05.04.01',
                'gambar'       => 'kelompok/bencana.png',
                'jenis' => [
                    'Bencana Geologi' => [
                        ['nama' => 'Gunung Api', 'kode' => 'MGB'],
                    ],
                    'Manfaat Geologi' => [
                        ['nama' => 'Geowisata', 'kode' => 'MGM'],
                    ],
                ],
            ],
        ];

        foreach ($struktur as $namaKelompok => $dataKelompok) {
            $kelompok = KelompokKoleksi::firstOrCreate(
                ['name' => $namaKelompok],
                [
                    'kategori_bmn' => $dataKelompok['kategori_bmn'],
                    'gambar'       => $dataKelompok['gambar'],
                    'created_by'   => $adminId,
                    'updated_by'   => $adminId,
                ]
            );

            foreach ($dataKelompok['jenis'] as $namaJenis => $subList) {
                $jenis = JenisKoleksi::firstOrCreate(
                    [
                        'nama_jenis_koleksi'  => $namaJenis,
                        'kelompok_koleksi_id' => $kelompok->id,
                    ],
                    [
                        'created_by' => $adminId,
                        'updated_by' => $adminId,
                    ]
                );

                foreach ($subList as $sub) {
                    SubJenisKoleksi::firstOrCreate(
                        [
                            'nama_subjenis_koleksi' => $sub['nama'],
                            'jenis_koleksi_id'      => $jenis->id,
                            'kelompok_koleksi_id'   => $kelompok->id,
                        ],
                        [
                            'kode'       => $sub['kode'],
                            'created_by' => $adminId,
                            'updated_by' => $adminId,
                        ]
                    );
                }
            }
        }

        // 3. Data Koleksi Dummy untuk Antrian Registrar
        $batuanKelompok = KelompokKoleksi::where('name', 'Batuan')->first() ?? KelompokKoleksi::first();
        if ($batuanKelompok) {
            $jenisFirst = JenisKoleksi::where('kelompok_koleksi_id', $batuanKelompok->id)->first();
            $subFirst = $jenisFirst ? SubJenisKoleksi::where('jenis_koleksi_id', $jenisFirst->id)->first() : null;
            $kode = $subFirst ? $subFirst->kode : 'BT';

            for ($i = 1; $i <= 3; $i++) {
                \App\Models\DataKoleksi::firstOrCreate(
                    ['nama_koleksi' => "Sampel Koleksi UAT Registrar #{$i}"],
                    [
                        'kelompok_koleksi_id' => $batuanKelompok->id,
                        'jenis_koleksi_id'    => $jenisFirst?->id,
                        'sub_jenis_koleksi_id' => $subFirst?->id,
                        'kode_koleksi'        => $kode,
                        'workflow_status'     => \App\Models\DataKoleksi::WORKFLOW_REGISTRAR,
                        'satuan'              => 'Buah',
                        'kondisi'             => 'Baik',
                        'ditemukan'           => 'Dalam Negeri',
                        'propinsi'            => 'Jawa Barat',
                        'kota'                => 'Bandung',
                        'no_registrasi'       => null,
                        'no_inventaris'       => null,
                        'created_by'          => $adminId,
                        'updated_by'          => $adminId,
                    ]
                );
            }
        }
    }
}
