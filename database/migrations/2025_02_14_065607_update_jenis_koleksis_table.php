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
        Schema::table('jenis_koleksis', function (Blueprint $table) {
            // Ubah nama kolom 'nama' menjadi 'nama_jenis_koleksi' (pastikan pakai doctrine/dbal)
            $table->renameColumn('nama', 'nama_jenis_koleksi');
        });

        Schema::table('jenis_koleksis', function (Blueprint $table) {
            // Hapus kolom yang tidak diperlukan
            $table->dropColumn(['kategori_bmn', 'gambar']);

            // Tambahkan kolom baru 'kelompok_koleksi_id'
            $table->unsignedBigInteger('kelompok_koleksi_id')->after('nama_jenis_koleksi');

            // Tambahkan foreign key constraint
            $table->foreign('kelompok_koleksi_id')
                ->references('id')
                ->on('kelompok_koleksis')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jenis_koleksis', function (Blueprint $table) {
            // Hapus foreign key constraint sebelum menghapus kolom
            $table->dropForeign(['kelompok_koleksi_id']);
            $table->dropColumn('kelompok_koleksi_id');
        });

        Schema::table('jenis_koleksis', function (Blueprint $table) {
            // Kembalikan nama kolom 'nama_jenis_koleksi' menjadi 'nama'
            $table->renameColumn('nama_jenis_koleksi', 'nama');
        });

        Schema::table('jenis_koleksis', function (Blueprint $table) {
            // Tambahkan kembali kolom yang dihapus
            $table->string('kategori_bmn')->nullable();
            $table->string('gambar')->nullable();
        });
    }
};
