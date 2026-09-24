<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Checkout dulu mengisi notes otomatis "Peminjaman sedang diproses",
     * sehingga teks itu tampil sebagai "Catatan petugas" di email status.
     */
    public function up(): void
    {
        DB::table('loans')
            ->where('notes', 'Peminjaman sedang diproses')
            ->update(['notes' => null]);
    }

    public function down(): void
    {
        // Tidak dikembalikan: teks default tidak bisa dibedakan dari catatan petugas.
    }
};
