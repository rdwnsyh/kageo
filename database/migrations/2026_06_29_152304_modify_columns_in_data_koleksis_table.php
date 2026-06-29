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
            $table->string('no_inventaris', 50)->nullable()->change();
            $table->string('no_awal', 50)->nullable()->change();
            $table->string('satuan', 50)->nullable()->change();
            $table->string('lokasi', 255)->nullable()->change();
            $table->string('nama_formasi', 255)->nullable()->change();
            $table->string('umur_geologi', 100)->nullable()->change();
            $table->string('kolektor', 100)->nullable()->change(); // converted from char(50) to string(100)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_koleksis', function (Blueprint $table) {
            $table->string('no_inventaris', 9)->nullable()->change();
            $table->string('no_awal', 27)->nullable()->change();
            $table->string('satuan', 5)->nullable()->change();
            $table->string('lokasi', 35)->nullable()->change();
            $table->string('nama_formasi', 50)->nullable()->change();
            $table->string('umur_geologi', 35)->nullable()->change();
            $table->char('kolektor', 50)->nullable()->change();
        });
    }
};
