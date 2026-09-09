<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            ShieldSeeder::class,                // Role + permission (harus pertama)
            UserSeeder::class,                  // User + assign role
            KategoriBmnSeeder::class,           // Master Kategori BMN
            UmurGeologiSeeder::class,           // Master Umur Geologi
            WilayahSeeder::class,               // Master Wilayah (38 Provinsi, 514 Kota/Kabupaten)
            MasterDataDummySeeder::class,       // Master Storage, Lantai, Kelompok, Jenis, SubJenis
            DataKoleksiSeeder::class,           // Data Koleksi (semua kolom terisi 100%)
            InboundOutboundSeeder::class,       // Transaksi Inbound & Outbound
            PeminjamanPengembalianSeeder::class,// Transaksi Peminjaman & Pengembalian
        ]);
    }
}
