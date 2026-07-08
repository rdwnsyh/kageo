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
        if (DB::getDriverName() === 'pgsql') {
            // Postgres tidak bisa cast integer -> varchar otomatis; butuh USING.
            foreach ($this->koleksiFields as $field) {
                DB::statement("ALTER TABLE data_koleksis ALTER COLUMN {$field} TYPE VARCHAR(2) USING {$field}::VARCHAR");
                DB::statement("ALTER TABLE data_koleksis ALTER COLUMN {$field} DROP NOT NULL");
            }
        } else {
            Schema::table('data_koleksis', function (Blueprint $table) {
                foreach ($this->koleksiFields as $field) {
                    $table->string($field, 2)->nullable()->change();
                }
            });
        }

        // 2. Backfill existing rows to zero-padded two-digit values (portabel, di PHP).
        foreach ($this->koleksiFields as $field) {
            DB::table('data_koleksis')
                ->whereNotNull($field)
                ->where($field, '!=', '')
                ->pluck($field, 'id')
                ->each(function ($value, $id) use ($field) {
                    DB::table('data_koleksis')->where('id', $id)
                        ->update([$field => str_pad((string) $value, 2, '0', STR_PAD_LEFT)]);
                });
        }

        // 3. Pad purely-numeric storage names (No. Storage) to two digits.
        DB::table('storages')
            ->whereNotNull('nama')
            ->pluck('nama', 'id')
            ->each(function ($nama, $id) {
                if (ctype_digit((string) $nama)) {
                    DB::table('storages')->where('id', $id)
                        ->update(['nama' => str_pad((string) $nama, 2, '0', STR_PAD_LEFT)]);
                }
            });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach ($this->koleksiFields as $field) {
                DB::statement("ALTER TABLE data_koleksis ALTER COLUMN {$field} TYPE INTEGER USING NULLIF({$field}, '')::INTEGER");
            }
        } else {
            Schema::table('data_koleksis', function (Blueprint $table) {
                foreach ($this->koleksiFields as $field) {
                    $table->integer($field)->nullable()->change();
                }
            });
        }
    }
};
