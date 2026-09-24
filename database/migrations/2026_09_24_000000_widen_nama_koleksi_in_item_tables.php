<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * nama_koleksi disalin dari data_koleksis.nama_koleksi (TEXT), jadi varchar(35)
     * membuat checkout gagal untuk nama spesies yang panjang.
     */
    public function up(): void
    {
        foreach (['loan_items', 'inbound_items', 'outbound_items'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->text('nama_koleksi')->change();
            });
        }
    }

    public function down(): void
    {
        foreach (['loan_items', 'inbound_items', 'outbound_items'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->string('nama_koleksi', 35)->change();
            });
        }
    }
};
