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
        Schema::create('sub_jenis_koleksis', function (Blueprint $table) {
            $table->id();
            $table->string('nama_subjenis_koleksi');
            $table->foreignId('jenis_koleksi_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kelompok_koleksi_id')->constrained()->cascadeOnDelete();
            $table->string('kode', length: 3);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sub_jenis_koleksis');
    }
};
