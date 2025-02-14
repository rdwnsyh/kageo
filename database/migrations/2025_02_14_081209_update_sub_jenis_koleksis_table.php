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
        Schema::table('sub_jenis_koleksis', function (Blueprint $table) {
            // Ubah nama kolom 'nama_jenis_koleksi' menjadi 'nama_subjenis_koleksi'
            $table->renameColumn('nama_jenis_koleksi', 'nama_subjenis_koleksi');

            // Tambahkan kolom 'kode' setelah 'jenis_koleksi_id'
            $table->string('kode', length: 3)->after('jenis_koleksi_id');

            // Tambahkan kolom baru 'kelompok_koleksi_id'
            $table->unsignedBigInteger('kelompok_koleksi_id')->after('jenis_koleksi_id');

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
        Schema::table('sub_jenis_koleksis', function (Blueprint $table) {
            // Ubah kembali nama kolom ke 'nama_jenis_koleksi'
            $table->renameColumn('nama_subjenis_koleksi', 'nama_jenis_koleksi');

            // Hapus kolom 'kode'
            $table->dropColumn('kode');
        });
    }
};
