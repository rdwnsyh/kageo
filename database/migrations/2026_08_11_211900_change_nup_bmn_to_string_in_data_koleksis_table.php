<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `data_koleksis` MODIFY `nup_bmn` VARCHAR(100) NULL");
        } else {
            Schema::table('data_koleksis', function (Blueprint $table) {
                $table->string('nup_bmn', 100)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `data_koleksis` MODIFY `nup_bmn` INT NULL");
        } else {
            Schema::table('data_koleksis', function (Blueprint $table) {
                $table->integer('nup_bmn')->nullable()->change();
            });
        }
    }
};
