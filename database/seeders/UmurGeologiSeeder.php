<?php

namespace Database\Seeders;

use App\Models\UmurGeologi;
use Illuminate\Database\Seeder;

class UmurGeologiSeeder extends Seeder
{
    /**
     * Seed master data Kala umur geologi.
     *
     * Idempotent: aman dijalankan berulang (updateOrCreate berdasarkan urutan).
     */
    public function run(): void
    {
        foreach (UmurGeologi::seedData() as $item) {
            UmurGeologi::updateOrCreate(
                ['urutan' => $item['urutan']],
                $item,
            );
        }
    }
}
