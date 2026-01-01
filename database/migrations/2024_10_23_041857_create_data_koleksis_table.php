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
        Schema::create('data_koleksis', function (Blueprint $table) {
            $table->id();
            $table->string('kategori_bmn', 14)->nullable();
            $table->integer('nup_bmn')->nullable();
            $table->string('no_registrasi', 12)->nullable();
            $table->string('no_inventaris', 9)->nullable();
            $table->string('no_awal', 27)->nullable();
            $table->string('satuan', 5)->nullable();
            $table->foreignId('kelompok_koleksi_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('jenis_koleksi_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sub_jenis_koleksi_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kode_koleksi', 3)->nullable();
            $table->foreignId('storage_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lantai_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('no_lajur')->nullable();
            $table->integer('no_lemari')->nullable();
            $table->integer('no_laci')->nullable();
            $table->integer('no_slot')->nullable();
            $table->string('lokasi', 35)->nullable();
            $table->string('ruang_penyimpanan', 12)->nullable();
            $table->enum('kondisi', ['Baik', 'Rusak Ringan', 'Rusak Berat'])->nullable();
            $table->text('nama_koleksi')->nullable();
            $table->text('deskripsi_koleksi')->nullable();
            $table->string('nama_formasi', 50)->nullable();
            $table->string('umur_geologi', 35)->nullable();
            $table->enum('ditemukan', ['Dalam Negeri', 'Luar Negeri', 'TD'])->nullable();
            $table->string('pulau', 25)->nullable();
            $table->string('propinsi', 25)->nullable();
            $table->string('kota', 35)->nullable();
            // $table->string('kecamatan', 50)->nullable();
            // $table->string('desa', 50)->nullable();
            $table->string('alamat')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->string('elevasi')->nullable();
            $table->enum('skala', ['1:10000', '1:25000', '1:50000', '1:100000', '1:250000', '1:500000', '1:1000000'])->nullable();
            $table->string('lembar_peta_geologi', 50)->nullable();
            $table->enum('cara_perolehan', ['Pembelian', 'Pembuatan', 'Hibah', 'Barter', 'Penyelidikan Geologi', 'Ekskavasi'])->nullable();
            $table->string('tahun_perolehan')->nullable();
            $table->char('kolektor', length: 50)->nullable();
            $table->string('kepemilikan_awal')->nullable();
            $table->text('publikasi')->nullable();
            $table->string('url')->nullable();
            $table->string('determinator')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('gambar')->nullable();
            $table->string('audio')->nullable();
            $table->string('video')->nullable();
            $table->string('document')->nullable();
            $table->enum('status_koleksi', ['Disimpan', 'Dipinjam', 'Dikonservasi/ Diperbaiki', 'Dihapus'])->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_koleksis');
    }
};
