<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Store storage-location numbers as two-digit strings (e.g. 3 => "03").
 * Applies to No. Lajur / Lemari / Laci / Slot and (numeric) No. Storage.
 * Lantai (floor) is intentionally left unchanged.
 */
return new class extends Migration
{
    private array $koleksiFields = ['no_lajur', 'no_lemari', 'no_laci', 'no_slot'];

    public function up(): void
    {
        // 1. Widen the integer columns to short strings so leading zeros persist.
        Schema::table('data_koleksis', function (Blueprint $table) {
            foreach ($this->koleksiFields as $field) {
                $table->string($field, 2)->nullable()->change();
            }
        });

        // 2. Backfill existing rows to zero-padded two-digit values.
        foreach ($this->koleksiFields as $field) {
            DB::table('data_koleksis')
                ->whereNotNull($field)
                ->where($field, '!=', '')
                ->update([$field => DB::raw("LPAD(`{$field}`, 2, '0')")]);
        }

        // 3. Pad purely-numeric storage names (No. Storage) to two digits.
        DB::table('storages')
            ->whereRaw("`nama` REGEXP '^[0-9]+$'")
            ->update(['nama' => DB::raw("LPAD(`nama`, 2, '0')")]);
    }

    public function down(): void
    {
        Schema::table('data_koleksis', function (Blueprint $table) {
            foreach ($this->koleksiFields as $field) {
                $table->integer($field)->nullable()->change();
            }
        });
    }
};
