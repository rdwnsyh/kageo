<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * force_delete/force_delete_any permission tidak lagi ditawarkan (lihat
     * config/filament-shield.php). Hapus permission lama supaya role yang
     * sebelumnya sudah punya izin ini otomatis kehilangannya (cascade FK di
     * role_has_permissions), konsisten dengan checkbox yang kini disembunyikan.
     */
    public function up(): void
    {
        DB::table('permissions')->where('name', 'like', 'force_delete%')->delete();

        if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        // Sengaja tidak reversible: permission force_delete dihapus by design.
    }
};
