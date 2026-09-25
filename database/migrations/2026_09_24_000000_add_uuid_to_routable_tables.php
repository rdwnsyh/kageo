<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Tambah kolom `uuid` ke setiap tabel yang record-nya muncul di URL
 * (halaman publik dan panel admin), agar URL tidak lagi membuka ID
 * auto-increment. Lihat App\Models\Concerns\HasPublicUuid.
 */
return new class extends Migration
{
    private function tables(): array
    {
        return [
            'data_koleksis',
            'inbounds',
            'outbounds',
            'jenis_koleksis',
            'kelompok_koleksis',
            'sub_jenis_koleksis',
            'lantais',
            'storages',
            'umur_geologis',
            'loans',
            'pengembalians',
            'users',
            'exports',
            'imports',
            config('permission.table_names.roles', 'roles'),
            config('activitylog.table_name', 'activity_log'),
        ];
    }

    public function up(): void
    {
        foreach ($this->tables() as $table) {
            if (! Schema::hasColumn($table, 'uuid')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->uuid('uuid')->nullable()->after('id');
                });
            }

            $this->backfill($table);

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->uuid('uuid')->nullable(false)->change();
                $blueprint->unique('uuid');
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables() as $table) {
            if (Schema::hasColumn($table, 'uuid')) {
                Schema::table($table, function (Blueprint $blueprint) use ($table) {
                    $blueprint->dropUnique($table.'_uuid_unique');
                    $blueprint->dropColumn('uuid');
                });
            }
        }
    }

    private function backfill(string $table): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement("UPDATE {$table} SET uuid = gen_random_uuid() WHERE uuid IS NULL");

            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'])) {
            DB::statement("UPDATE {$table} SET uuid = UUID() WHERE uuid IS NULL");

            return;
        }

        DB::table($table)->whereNull('uuid')->orderBy('id')->chunkById(500, function ($rows) use ($table) {
            foreach ($rows as $row) {
                DB::table($table)->where('id', $row->id)->update(['uuid' => (string) Str::uuid7()]);
            }
        });
    }
};
