<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Trait to automatically sync PostgreSQL primary key sequences with the maximum table ID.
 * This prevents unique constraint violations when manual/seeded entries exist.
 */
trait SyncsPostgresSequence
{
    public static function bootSyncsPostgresSequence(): void
    {
        static::creating(function ($model) {
            // Only run on pgsql connections
            if (DB::getDriverName() === 'pgsql') {
                $table = $model->getTable();
                $key = $model->getKeyName();
                
                // Get the maximum ID currently in the table
                $maxId = DB::table($table)->max($key);
                
                if ($maxId !== null) {
                    // Update sequence value to match the max ID
                    DB::statement("SELECT setval('{$table}_{$key}_seq', ?, true)", [$maxId]);
                }
            }
        });
    }
}
