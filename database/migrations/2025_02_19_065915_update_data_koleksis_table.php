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
            // Ubah nama kolom jenis_koleksi_id menjadi kelompok_koleksi_id
            $table->renameColumn('jenis_koleksi_id', 'kelompok_koleksi_id');

            // Ubah nama kolom sub_jenis_koleksi_id menjadi jenis_koleksi_id
            $table->renameColumn('sub_jenis_koleksi_id', 'jenis_koleksi_id');

            // Tambahkan kolom baru sub_jenis_koleksi_id
            $table->unsignedBigInteger('sub_jenis_koleksi_id')->after('jenis_koleksi_id')->nullable();

            // Tambahkan foreign key constraints
            $table->foreign('kelompok_koleksi_id')->references('id')->on('kelompok_koleksis')->onDelete('cascade');
            $table->foreign('jenis_koleksi_id')->references('id')->on('jenis_koleksis')->onDelete('cascade');
            $table->foreign('sub_jenis_koleksi_id')->references('id')->on('sub_jenis_koleksis')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_koleksis', function (Blueprint $table) {
            // Hapus foreign key constraint
            $table->dropForeign(['kelompok_koleksi_id']);
            $table->dropForeign(['jenis_koleksi_id']);
            $table->dropForeign(['sub_jenis_koleksi_id']);

            // Hapus kolom baru sub_jenis_koleksi_id
            $table->dropColumn('sub_jenis_koleksi_id');

            // Kembalikan nama kolom kelompok_koleksi_id menjadi jenis_koleksi_id
            $table->renameColumn('kelompok_koleksi_id', 'jenis_koleksi_id');

            // Kembalikan nama kolom jenis_koleksi_id menjadi sub_jenis_koleksi_id
            $table->renameColumn('jenis_koleksi_id', 'sub_jenis_koleksi_id');
        });
    }
};
