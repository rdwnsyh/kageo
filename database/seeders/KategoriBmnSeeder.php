<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KategoriBmnSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kategoriList = [
            ['id' => '13.02.05.01.01', 'nama_kategori' => 'Batuan Beku'],
            ['id' => '13.02.05.01.02', 'nama_kategori' => 'Batuan Sedimen'],
            ['id' => '13.02.05.01.03', 'nama_kategori' => 'Batuan Metamorf'],
            ['id' => '13.02.05.02.01', 'nama_kategori' => 'Fosil Vertebrata'],
            ['id' => '13.02.05.02.02', 'nama_kategori' => 'Fosil Invertebrata'],
            ['id' => '13.02.05.03.01', 'nama_kategori' => 'Mineral Logam'],
            ['id' => '13.02.05.03.02', 'nama_kategori' => 'Mineral Non-Logam'],
        ];

        foreach ($kategoriList as $kategori) {
            DB::table('kategori_bmns')->updateOrInsert(
                ['id' => $kategori['id']],
                [
                    'nama_kategori' => $kategori['nama_kategori'],
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]
            );
        }
    }
}
