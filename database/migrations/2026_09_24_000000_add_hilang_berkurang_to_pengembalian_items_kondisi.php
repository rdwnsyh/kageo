<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengembalian_items', function (Blueprint $table) {
            $table->enum('kondisi', ['Baik', 'Rusak Ringan', 'Rusak Berat', 'Berkurang', 'Hilang'])->change();
        });
    }

    public function down(): void
    {
        Schema::table('pengembalian_items', function (Blueprint $table) {
            $table->enum('kondisi', ['Baik', 'Rusak Ringan', 'Rusak Berat'])->change();
        });
    }
};
