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
            $table->index('no_registrasi');
            $table->index('no_inventaris');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_koleksis', function (Blueprint $table) {
            $table->dropIndex(['no_registrasi']);
            $table->dropIndex(['no_inventaris']);
        });
    }
};
