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
        Schema::create('umur_geologis', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('urutan')->index();
            $table->string('kala');
            // Nilai dalam Juta Tahun Lalu (Jtl).
            $table->decimal('batas_bawah', 12, 4); // Mulai / umur tertua (nilai lebih besar)
            $table->decimal('batas_atas', 12, 4);  // Berakhir / umur termuda (nilai lebih kecil)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('umur_geologis');
    }
};
