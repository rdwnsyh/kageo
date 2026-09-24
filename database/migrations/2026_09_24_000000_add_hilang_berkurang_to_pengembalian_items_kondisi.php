<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->setKondisiOptions(['Baik', 'Rusak Ringan', 'Rusak Berat', 'Berkurang', 'Hilang']);
    }

    public function down(): void
    {
        $this->setKondisiOptions(['Baik', 'Rusak Ringan', 'Rusak Berat']);
    }

    private function setKondisiOptions(array $options): void
    {
        // Postgres menyimpan enum Laravel sebagai varchar + CHECK constraint,
        // dan ->change() pada enum menghasilkan SQL yang tidak valid di pgsql.
        if (DB::getDriverName() === 'pgsql') {
            $constraints = DB::select(<<<'SQL'
                select conname from pg_constraint
                where conrelid = 'pengembalian_items'::regclass
                  and contype = 'c'
                  and pg_get_constraintdef(oid) like '%kondisi%'
            SQL);

            foreach ($constraints as $constraint) {
                DB::statement(sprintf('alter table pengembalian_items drop constraint "%s"', $constraint->conname));
            }

            $list = collect($options)->map(fn ($option) => DB::getPdo()->quote($option))->implode(', ');
            DB::statement("alter table pengembalian_items add constraint pengembalian_items_kondisi_check check (kondisi::text in ({$list}))");

            return;
        }

        Schema::table('pengembalian_items', function (Blueprint $table) use ($options) {
            $table->enum('kondisi', $options)->change();
        });
    }
};
