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
        Schema::create('inbounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('number')->unique();
            $table->longText('notes');
            $table->date('tanggal_inbound');
            $table->string('surat');
            $table->enum('asal_koleksi', ['Pembelian', 'Pembuatan', 'Hibah', 'Barter', 'Penyelidikan Geologi', 'Ekskavasi', 'Peminjaman'])
                ->default('Penyelidikan Geologi');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inbounds');
    }
};
