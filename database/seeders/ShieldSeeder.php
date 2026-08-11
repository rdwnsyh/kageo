<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use BezhanSalleh\FilamentShield\Support\Utils;
use Spatie\Permission\PermissionRegistrar;

class ShieldSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // ─── Permission set shortcuts ─────────────────────────────────────────
        // Semua permission CRUD standar untuk data_koleksi
        $dataKoleksiAll = [
            'view_data::koleksi', 'view_any_data::koleksi',
            'create_data::koleksi', 'update_data::koleksi',
            'restore_data::koleksi', 'restore_any_data::koleksi',
            'replicate_data::koleksi', 'reorder_data::koleksi',
            'delete_data::koleksi', 'delete_any_data::koleksi',
            'force_delete_data::koleksi', 'force_delete_any_data::koleksi',
        ];

        // Permission read-only data_koleksi (untuk verifikator, kurator, registrar)
        $dataKoleksiReadUpdate = [
            'view_data::koleksi', 'view_any_data::koleksi',
            'update_data::koleksi',
        ];

        // Permission workflow actions
        $workflowDataEntry  = ['workflow_kirim_ke_kurator'];
        $workflowKurator    = ['workflow_teruskan_ke_verifikator', 'workflow_kembalikan_ke_draft'];
        $workflowVerifikator = ['workflow_teruskan_ke_registrar', 'workflow_kembalikan_ke_kurator'];
        $workflowRegistrar  = ['workflow_approve_registrar', 'workflow_kembalikan_ke_verifikator'];

        // Dashboard
        $dashboard = ['page_Dashboard', 'widget_StatsOverview', 'widget_PeminjamanChartWidget', 'widget_PengembalianChartWidget', 'widget_LoanReturnChartWidget'];

        // Activity log
        $activityAll = [
            'view_custom::activitylog', 'view_any_custom::activitylog',
            'create_custom::activitylog', 'update_custom::activitylog',
            'restore_custom::activitylog', 'restore_any_custom::activitylog',
            'replicate_custom::activitylog', 'reorder_custom::activitylog',
            'delete_custom::activitylog', 'delete_any_custom::activitylog',
            'force_delete_custom::activitylog', 'force_delete_any_custom::activitylog',
        ];

        // Full CRUD termasuk inbound, loan, outbound, pengembalian, storage, dll.
        $fullAdminPerms = array_merge($activityAll, $dataKoleksiAll, [
            'view_inbound', 'view_any_inbound', 'create_inbound', 'update_inbound',
            'restore_inbound', 'restore_any_inbound', 'replicate_inbound', 'reorder_inbound',
            'delete_inbound', 'delete_any_inbound', 'force_delete_inbound', 'force_delete_any_inbound',
            'view_jenis::koleksi', 'view_any_jenis::koleksi', 'create_jenis::koleksi', 'update_jenis::koleksi',
            'restore_jenis::koleksi', 'restore_any_jenis::koleksi', 'replicate_jenis::koleksi', 'reorder_jenis::koleksi',
            'delete_jenis::koleksi', 'delete_any_jenis::koleksi', 'force_delete_jenis::koleksi', 'force_delete_any_jenis::koleksi',
            'view_kelompok::koleksi', 'view_any_kelompok::koleksi', 'create_kelompok::koleksi', 'update_kelompok::koleksi',
            'restore_kelompok::koleksi', 'restore_any_kelompok::koleksi', 'replicate_kelompok::koleksi', 'reorder_kelompok::koleksi',
            'delete_kelompok::koleksi', 'delete_any_kelompok::koleksi', 'force_delete_kelompok::koleksi', 'force_delete_any_kelompok::koleksi',
            'view_lantai', 'view_any_lantai', 'create_lantai', 'update_lantai',
            'restore_lantai', 'restore_any_lantai', 'replicate_lantai', 'reorder_lantai',
            'delete_lantai', 'delete_any_lantai', 'force_delete_lantai', 'force_delete_any_lantai',
            'view_loan', 'view_any_loan', 'create_loan', 'update_loan',
            'restore_loan', 'restore_any_loan', 'replicate_loan', 'reorder_loan',
            'delete_loan', 'delete_any_loan', 'force_delete_loan', 'force_delete_any_loan',
            'view_outbound', 'view_any_outbound', 'create_outbound', 'update_outbound',
            'restore_outbound', 'restore_any_outbound', 'replicate_outbound', 'reorder_outbound',
            'delete_outbound', 'delete_any_outbound', 'force_delete_outbound', 'force_delete_any_outbound',
            'view_pengembalian', 'view_any_pengembalian', 'create_pengembalian', 'update_pengembalian',
            'restore_pengembalian', 'restore_any_pengembalian', 'replicate_pengembalian', 'reorder_pengembalian',
            'delete_pengembalian', 'delete_any_pengembalian', 'force_delete_pengembalian', 'force_delete_any_pengembalian',
            'view_shield::role', 'view_any_shield::role', 'create_shield::role', 'update_shield::role',
            'delete_shield::role', 'delete_any_shield::role',
            'view_storage', 'view_any_storage', 'create_storage', 'update_storage',
            'restore_storage', 'restore_any_storage', 'replicate_storage', 'reorder_storage',
            'delete_storage', 'delete_any_storage', 'force_delete_storage', 'force_delete_any_storage',
            'view_sub::jenis::koleksi', 'view_any_sub::jenis::koleksi', 'create_sub::jenis::koleksi', 'update_sub::jenis::koleksi',
            'restore_sub::jenis::koleksi', 'restore_any_sub::jenis::koleksi', 'replicate_sub::jenis::koleksi', 'reorder_sub::jenis::koleksi',
            'delete_sub::jenis::koleksi', 'delete_any_sub::jenis::koleksi', 'force_delete_sub::jenis::koleksi', 'force_delete_any_sub::jenis::koleksi',
            'view_umur::geologi', 'view_any_umur::geologi', 'create_umur::geologi', 'update_umur::geologi',
            'restore_umur::geologi', 'restore_any_umur::geologi', 'replicate_umur::geologi', 'reorder_umur::geologi',
            'delete_umur::geologi', 'delete_any_umur::geologi', 'force_delete_umur::geologi', 'force_delete_any_umur::geologi',
            'view_user', 'view_any_user', 'create_user', 'update_user',
            'restore_user', 'restore_any_user', 'replicate_user', 'reorder_user',
            'delete_user', 'delete_any_user', 'force_delete_user', 'force_delete_any_user',
            'view_view::storage', 'view_any_view::storage', 'create_view::storage', 'update_view::storage',
            'restore_view::storage', 'restore_any_view::storage', 'replicate_view::storage', 'reorder_view::storage',
            'delete_view::storage', 'delete_any_view::storage', 'force_delete_view::storage', 'force_delete_any_view::storage',
            ...$dashboard,
        ]);

        $rolesWithPermissions = [
            // ─── Super Admin ──────────────────────────────────────────────────
            [
                'name' => 'super_admin',
                'guard_name' => 'web',
                'permissions' => $fullAdminPerms,
            ],

            // ─── Administrator ────────────────────────────────────────────────
            [
                'name' => 'Administrator',
                'guard_name' => 'web',
                'permissions' => $fullAdminPerms,
            ],

            // ─── Admin Koleksi ────────────────────────────────────────────────
            [
                'name' => 'Admin Koleksi',
                'guard_name' => 'web',
                'permissions' => $fullAdminPerms,
            ],

            // ─── Petugas Data Entry ───────────────────────────────────────────
            // Bisa membuat data baru dan mengedit data miliknya yg masih draft.
            // Bisa mengirim ke Kurator. Tidak bisa melihat data orang lain.
            [
                'name' => 'Petugas Data Entry',
                'guard_name' => 'web',
                'permissions' => array_merge(
                    $dataKoleksiAll,
                    $workflowDataEntry,
                    $dashboard,
                ),
            ],

            // ─── Data Entry (alias lama, tetap dipertahankan) ─────────────────
            [
                'name' => 'Data Entry',
                'guard_name' => 'web',
                'permissions' => array_merge(
                    $dataKoleksiAll,
                    $workflowDataEntry,
                    $dashboard,
                ),
            ],

            // ─── Kurator ─────────────────────────────────────────────────────
            // Bisa lihat semua koleksi, bisa filter per jenis, teruskan ke verifikator
            [
                'name' => 'Kurator',
                'guard_name' => 'web',
                'permissions' => array_merge(
                    $dataKoleksiReadUpdate,
                    $workflowKurator,
                    $dashboard,
                ),
            ],

            // ─── Verifikator Batuan & Mineral ─────────────────────────────────
            [
                'name' => 'Verifikator Batuan & Mineral',
                'guard_name' => 'web',
                'permissions' => array_merge(
                    $dataKoleksiReadUpdate,
                    $workflowVerifikator,
                    $dashboard,
                ),
            ],

            // ─── Verifikator Manfaat dan Bencana Geologi ──────────────────────
            [
                'name' => 'Verifikator Manfaat dan Bencana Geologi',
                'guard_name' => 'web',
                'permissions' => array_merge(
                    $dataKoleksiReadUpdate,
                    $workflowVerifikator,
                    $dashboard,
                ),
            ],

            // ─── Verifikator Vertebrata ───────────────────────────────────────
            [
                'name' => 'Verifikator Vertebrata',
                'guard_name' => 'web',
                'permissions' => array_merge(
                    $dataKoleksiReadUpdate,
                    $workflowVerifikator,
                    $dashboard,
                ),
            ],

            // ─── Verifikator Invertebrata & Mikrofosil ────────────────────────
            // Satu role untuk Invertebrata DAN Mikrofosil (sesuai requirement poin 3)
            [
                'name' => 'Verifikator Invertebrata & Mikrofosil',
                'guard_name' => 'web',
                'permissions' => array_merge(
                    $dataKoleksiReadUpdate,
                    $workflowVerifikator,
                    $dashboard,
                ),
            ],

            // ─── Verifikator Paleobotani ──────────────────────────────────────
            [
                'name' => 'Verifikator Paleobotani',
                'guard_name' => 'web',
                'permissions' => array_merge(
                    $dataKoleksiReadUpdate,
                    $workflowVerifikator,
                    $dashboard,
                ),
            ],

            // ─── Registrar ────────────────────────────────────────────────────
            // Approve final → generate nomor registrasi & inventaris
            // Bisa kembalikan ke Verifikator, tidak bisa ke Kurator
            [
                'name' => 'Registrar',
                'guard_name' => 'web',
                'permissions' => array_merge(
                    $dataKoleksiReadUpdate,
                    $workflowRegistrar,
                    $dashboard,
                ),
            ],

            // ─── Admin BMN ────────────────────────────────────────────────────
            // Hanya mengisi NUP BMN pada menu Penetapan NUP BMN
            [
                'name' => 'Admin BMN',
                'guard_name' => 'web',
                'permissions' => [
                    'view_penetapan_nup_bmn',
                    'update_penetapan_nup_bmn',
                    ...$dashboard,
                ],
            ],

            // ─── Non-panel roles ──────────────────────────────────────────────
            ['name' => 'Auditor',    'guard_name' => 'web', 'permissions' => $fullAdminPerms],
            ['name' => 'Peminjam',   'guard_name' => 'web', 'permissions' => []],
            ['name' => 'Pengunjung', 'guard_name' => 'web', 'permissions' => []],
            ['name' => 'panel_user', 'guard_name' => 'web', 'permissions' => []],
            ['name' => 'user',       'guard_name' => 'web', 'permissions' => []],
        ];

        $directPermissions = '[]';

        static::makeRolesWithPermissions(json_encode($rolesWithPermissions));
        static::makeDirectPermissions($directPermissions);

        $this->command->info('Shield Seeding Completed.');
    }

    protected static function makeRolesWithPermissions(string $rolesWithPermissions): void
    {
        if (! blank($rolePlusPermissions = json_decode($rolesWithPermissions, true))) {
            /** @var Model $roleModel */
            $roleModel = Utils::getRoleModel();
            /** @var Model $permissionModel */
            $permissionModel = Utils::getPermissionModel();

            foreach ($rolePlusPermissions as $rolePlusPermission) {
                $role = $roleModel::firstOrCreate([
                    'name' => $rolePlusPermission['name'],
                    'guard_name' => $rolePlusPermission['guard_name'],
                ]);

                if (! blank($rolePlusPermission['permissions'])) {
                    $permissionModels = collect($rolePlusPermission['permissions'])
                        ->map(fn ($permission) => $permissionModel::firstOrCreate([
                            'name' => $permission,
                            'guard_name' => $rolePlusPermission['guard_name'],
                        ]))
                        ->all();

                    $role->syncPermissions($permissionModels);
                }
            }
        }
    }

    public static function makeDirectPermissions(string $directPermissions): void
    {
        if (! blank($permissions = json_decode($directPermissions, true))) {
            /** @var Model $permissionModel */
            $permissionModel = Utils::getPermissionModel();

            foreach ($permissions as $permission) {
                if ($permissionModel::whereName($permission)->doesntExist()) {
                    $permissionModel::create([
                        'name' => $permission['name'],
                        'guard_name' => $permission['guard_name'],
                    ]);
                }
            }
        }
    }
}
