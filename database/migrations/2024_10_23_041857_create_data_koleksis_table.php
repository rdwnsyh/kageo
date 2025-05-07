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
            $table->string('kategori_bmn', length: 14);
            $table->integer('nup_bmn');
            $table->string('no_registrasi', length: 12);
            $table->string('no_inventaris', length: 9);
            $table->string('no_awal', length: 10);
            $table->string('satuan', length: 5);
            $table->foreignId('kelompok_koleksi_id')->constrained()->cascadeOnDelete();
            $table->foreignId('jenis_koleksi_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sub_jenis_koleksi_id')->constrained()->cascadeOnDelete();
            $table->string('kode_koleksi', length: 3);
            $table->foreignId('storage_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lantai_id')->constrained()->cascadeOnDelete();
            $table->integer('no_lajur');
            $table->integer('no_lemari');
            $table->integer('no_laci');
            $table->integer('no_slot');
            $table->string('ruang_penyimpanan', length: 12);
            $table->enum('kondisi', ['Baik', 'Rusak Ringan', 'Rusak Berat']);
            $table->string('nama_koleksi', length: 35);
            $table->text('deskripsi_koleksi');
            $table->string('nama_formasi', length: 50);
            $table->string('umur_geologi', length: 25);
            $table->enum('ditemukan', ['Dalam Negeri', 'Luar Negeri', 'TD']);
            $table->string('pulau', length: 25);
            $table->string('propinsi', length: 25);
            $table->string('kota', length: 35);
            $table->string('alamat');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->decimal('elevasi', 11, 8);
            $table->json('peta');
            $table->enum('skala', ['1:10000', '1:25000', '1:50000', '1:100000', '1:250000', '1:500000', '1:1000000']);
            $table->string('lembar_peta', length: 50);
            $table->enum('cara_perolehan', ['Pembelian', 'Pembuatan', 'Hibah', 'Barter', 'Penyelidikan Geologi', 'Ekskavasi']);
            $table->year('tahun_perolehan');
            $table->char('kolektor', length: 50);
            $table->char('kepemilikan_awal', length: 50);
            $table->text('publikasi');
            $table->string('url');
            $table->string('determinator');
            $table->text('keterangan');
            $table->binary('gambar');
            $table->binary('audio');
            $table->binary('video');
            $table->enum('status_koleksi', ['Disimpan', 'Dipinjam', 'Dikonservasi/ Diperbaiki', 'Dihapus']);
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
