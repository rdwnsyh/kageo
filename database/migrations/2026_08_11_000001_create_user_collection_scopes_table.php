<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel user_collection_scopes menyimpan scope koleksi per user.
     *
     * Digunakan untuk Kurator dan Verifikator:
     * - Jika hanya kelompok_koleksi_id diisi → user menghandle semua jenis dalam kelompok itu
     * - Jika hanya jenis_koleksi_id diisi   → user menghandle jenis koleksi tersebut saja
     * - Jika keduanya diisi                 → user menghandle jenis tersebut dalam kelompok tersebut
     * - Bisa multiple baris per user        → union semua scope
     */
    public function up(): void
    {
        Schema::create('user_collection_scopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kelompok_koleksi_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('jenis_koleksi_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_collection_scopes');
    }
};
