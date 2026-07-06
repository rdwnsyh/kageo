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
        Schema::table('data_koleksis', function (Blueprint $table) {
            $table->foreignId('umur_geologi_bawah_id')
                ->nullable()
                ->after('umur_geologi')
                ->constrained('umur_geologis')
                ->nullOnDelete();
            $table->foreignId('umur_geologi_atas_id')
                ->nullable()
                ->after('umur_geologi_bawah_id')
                ->constrained('umur_geologis')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_koleksis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('umur_geologi_bawah_id');
            $table->dropConstrainedForeignId('umur_geologi_atas_id');
        });
    }
};
