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
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('number')->unique();
            $table->longText('deskripsi');
            $table->date('loan_date');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('ktp');
            $table->string('surat');
            $table->enum('status', ['Diproses', 'Disetujui', 'Ditolak', 'Dikembalikan', 'Baru'])->default('Diproses');
            $table->longText('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
