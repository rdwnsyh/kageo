<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('koleksis', function (Blueprint $table) {
            $table->string('kategori_bmn', length: 14);
            $table->integer('nup_bmn');
            $table->string('no_registrasi', length: 12);
            $table->string('no_inventaris', length: 9);
            $table->string('no_awal', length: 10);
            $table->string('satuan', length: 5);
            $table->foreignId('jenis_koleksi_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sub_jenis_koleksi_id')->constrained()->cascadeOnDelete();
            $table->string('kode_koleksi', length: 3);
            $table->foreignId('storage_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lantai_id')->constrained()->cascadeOnDelete();
            $table->integer('no_lajur');
            $table->integer('no_lemari');
            $table->integer('no_laci');
            $table->integer('no_slot');
            $table->string('ruang_penyimpanan', length: 12);
            $table->string('kondisi', length: 25);
            $table->string('nama_koleksi', length: 35);
            $table->text('deskripsi_koleksi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('koleksis');
    }
};
