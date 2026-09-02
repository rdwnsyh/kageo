<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom workflow ke tabel data_koleksis.
     *
     * workflow_status  : status posisi data dalam alur kurator (terpisah dari status_koleksi fisik)
     * verifikator_type : role verifikator yang bertanggung jawab untuk data ini
     * catatan_return   : catatan ketika data dikembalikan (dari verifikator/registrar)
     */
    public function up(): void
    {
        Schema::table('data_koleksis', function (Blueprint $table) {
            $table->string('workflow_status', 30)->default('draft')->after('status_koleksi');
            $table->string('verifikator_type', 60)->nullable()->after('workflow_status');
            $table->text('catatan_return')->nullable()->after('verifikator_type');
        });
    }

    public function down(): void
    {
        Schema::table('data_koleksis', function (Blueprint $table) {
            $table->dropColumn(['workflow_status', 'verifikator_type', 'catatan_return']);
        });
    }
};
