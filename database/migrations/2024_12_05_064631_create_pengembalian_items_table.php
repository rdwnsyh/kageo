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
        Schema::create('pengembalian_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengembalian_id')
                ->constrained('pengembalians')
                ->cascadeOnDelete();
            $table->foreignId('loan_item_id')
                ->constrained('loan_items')
                ->cascadeOnDelete();
            $table->foreignId('koleksi_id')
                ->constrained('data_koleksis')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('jumlah');
            $table->enum('kondisi', ['Baik', 'Rusak Ringan', 'Rusak Berat']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengembalian_items');
    }
};
