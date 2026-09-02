<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\KelompokKoleksi;
use App\Models\JenisKoleksi;
use App\Models\UserCollectionScope;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeder untuk 21 Akun ESDM & Scope Koleksi per Role.
 *
 * ⚠️ Password semua akun = "password" — INI AKUN UJI/UAT.
 * Idempotent: aman dijalankan ulang (updateOrCreate + syncRoles + collectionScopes).
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pastikan semua role ada (guard 'web').
        $roles = [
            'super_admin', 'Administrator', 'Admin Koleksi', 'Data Entry',
            'Auditor', 'Peminjam', 'Pengunjung', 'panel_user', 'user',
            'Petugas Data Entry',
            'Kurator',
            'Verifikator',
            'Registrar',
            'Admin BMN',
        ];
        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        // 2. Daftar 21 Akun Utama ESDM Sesuai Struktur Penugasan
        $esdmUsers = [
            // No 1: Super Admin
            [
                'name' => 'Raden Isnu Hajar Sulistyawan',
                'email' => 'isnu.sulistyawan@esdm.go.id',
                'roles' => ['super_admin'],
                'scopes' => [],
            ],
            // No 2: Administrator
            [
                'name' => 'M. Rifqi Nabil',
                'email' => 'muhammad.nabil@esdm.go.id',
                'roles' => ['Administrator'],
                'scopes' => [],
            ],
            // No 3: Registrar + Kurator
            [
                'name' => 'Ifan Yoga Pratama Suharyogi',
                'email' => 'ifan.suharyogi@esdm.go.id',
                'roles' => ['Registrar', 'Kurator'],
                'scopes' => [],
            ],
            // No 4: Verifikator + Kurator (Vertebrata)
            [
                'name' => 'Halmi Insani',
                'email' => 'halmi.insani@esdm.go.id',
                'roles' => ['Verifikator', 'Kurator'],
                'scopes' => [
                    ['roles' => ['Verifikator', 'Kurator'], 'koleksi' => 'Vertebrata'],
                ],
            ],
            // No 5: Verifikator + Kurator (Invertebrata)
            [
                'name' => 'Rahajeng Ayu Permana Sari',
                'email' => 'rahajeng.sari@esdm.go.id',
                'roles' => ['Verifikator', 'Kurator'],
                'scopes' => [
                    ['roles' => ['Verifikator', 'Kurator'], 'koleksi' => 'Invertebrata'],
                ],
            ],
            // No 6: Verifikator + Kurator (Paleobotani)
            [
                'name' => 'Fitri Ninda Kusumoningrum',
                'email' => 'fitri.kusumoningrum@esdm.go.id',
                'roles' => ['Verifikator', 'Kurator'],
                'scopes' => [
                    ['roles' => ['Verifikator', 'Kurator'], 'koleksi' => 'Paleobotani'],
                ],
            ],
            // No 7: Verifikator + Kurator (Batuan & Mineral)
            [
                'name' => 'Wilda Aini Nurlathifah',
                'email' => 'wilda.nurlathifah@esdm.go.id',
                'roles' => ['Verifikator', 'Kurator'],
                'scopes' => [
                    ['roles' => ['Verifikator', 'Kurator'], 'koleksi' => 'Batuan & Mineral'],
                ],
            ],
            // No 8: Verifikator + Kurator (Manfaat & Bencana Geologi)
            [
                'name' => 'Sheila Ayu Rachmadiena',
                'email' => 'sheila.rachmadiena@esdm.go.id',
                'roles' => ['Verifikator', 'Kurator'],
                'scopes' => [
                    ['roles' => ['Verifikator', 'Kurator'], 'koleksi' => 'Manfaat & Bencana Geologi'],
                ],
            ],
            // No 9-12: Kurator Umum (Semua Koleksi)
            [
                'name' => 'Unggul Prasetyo Wibowo',
                'email' => 'unggul.pw@esdm.go.id',
                'roles' => ['Kurator'],
                'scopes' => [],
            ],
            [
                'name' => 'Johan Budi Winarto',
                'email' => 'johan.winarto@esdm.go.id',
                'roles' => ['Kurator'],
                'scopes' => [],
            ],
            [
                'name' => 'Agustina',
                'email' => 'agustina@esdm.go.id',
                'roles' => ['Kurator'],
                'scopes' => [],
            ],
            [
                'name' => 'Aji Sopanji',
                'email' => 'aji.sopanji@esdm.go.id',
                'roles' => ['Kurator'],
                'scopes' => [],
            ],
            // No 13: Inventaris BMN
            [
                'name' => 'Hendra Hermawan',
                'email' => 'hendra.hermawan@esdm.go.id',
                'roles' => ['Admin BMN'],
                'scopes' => [],
            ],
            // No 14-15: Data Entry (Vertebrata)
            [
                'name' => 'Ade Supriatna',
                'email' => 'ade.supriatna@esdm.go.id',
                'roles' => ['Data Entry'],
                'scopes' => [
                    ['roles' => ['Data Entry'], 'koleksi' => 'Vertebrata'],
                ],
            ],
            [
                'name' => 'Endro Nanang Winardi',
                'email' => 'endro.winardi@esdm.go.id',
                'roles' => ['Data Entry'],
                'scopes' => [
                    ['roles' => ['Data Entry'], 'koleksi' => 'Vertebrata'],
                ],
            ],
            // No 16-17: Data Entry (Invertebrata)
            [
                'name' => 'Desty Kistiani',
                'email' => 'desty.kistiani@esdm.go.id',
                'roles' => ['Data Entry'],
                'scopes' => [
                    ['roles' => ['Data Entry'], 'koleksi' => 'Invertebrata'],
                ],
            ],
            [
                'name' => 'Firstando',
                'email' => 'firstando.1982@esdm.go.id',
                'roles' => ['Data Entry'],
                'scopes' => [
                    ['roles' => ['Data Entry'], 'koleksi' => 'Invertebrata'],
                ],
            ],
            // No 18-19: Data Entry (Batuan & Mineral)
            [
                'name' => 'Hadi Rudianto',
                'email' => 'hadi.rudiyanto@esdm.go.id',
                'roles' => ['Data Entry'],
                'scopes' => [
                    ['roles' => ['Data Entry'], 'koleksi' => 'Batuan & Mineral'],
                ],
            ],
            [
                'name' => 'Gun Gun Gunawan',
                'email' => 'gun.gunawan@esdm.go.id',
                'roles' => ['Data Entry'],
                'scopes' => [
                    ['roles' => ['Data Entry'], 'koleksi' => 'Batuan & Mineral'],
                ],
            ],
            // No 20: Data Entry (Manfaat & Bencana Geologi)
            [
                'name' => 'Dede Sulaeman',
                'email' => 'dede.sulaeman@esdm.go.id',
                'roles' => ['Data Entry'],
                'scopes' => [
                    ['roles' => ['Data Entry'], 'koleksi' => 'Manfaat & Bencana Geologi'],
                ],
            ],
            // No 21: Data Entry (Paleobotani)
            [
                'name' => 'Anugrah Harpah',
                'email' => 'anugrah.rostiadi@esdm.go.id',
                'roles' => ['Data Entry'],
                'scopes' => [
                    ['roles' => ['Data Entry'], 'koleksi' => 'Paleobotani'],
                ],
            ],
        ];

        // 3. Tambahkan juga akun testing dummy default jika belum ada
        $testUsers = [
            ['name' => 'Admin Test', 'email' => 'admin@admin.com', 'roles' => ['Administrator', 'Admin Koleksi', 'Data Entry']],
            ['name' => 'Data Entry Test', 'email' => 'dataentry@kageo.id', 'roles' => ['Data Entry']],
            ['name' => 'Kurator Utama Test', 'email' => 'kurator@kageo.id', 'roles' => ['Kurator']],
            ['name' => 'Verif Batuan Test', 'email' => 'verif.batuan@kageo.id', 'roles' => ['Verifikator']],
            ['name' => 'Registrar Test', 'email' => 'registrar@kageo.id', 'roles' => ['Registrar']],
        ];

        $allUserData = array_merge($testUsers, $esdmUsers);

        foreach ($allUserData as $data) {
            $user = User::where('email', $data['email'])->first();

            if ($user) {
                $user->update([
                    'name' => $data['name'],
                    'type' => 'internal',
                    'password_changed_at' => now(),
                    'force_password_change' => false,
                ]);
            } else {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'type' => 'internal',
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'password_changed_at' => now(),
                    'force_password_change' => false,
                ]);
            }

            $user->syncRoles($data['roles']);
            DB::table('users')->where('id', $user->id)->update([
                'password' => Hash::make('password'),
            ]);

            // Set up collection scopes jika ada
            if (isset($data['scopes'])) {
                $user->collectionScopes()->delete();
                foreach ($data['scopes'] as $scopeGroup) {
                    $targetRoles = $scopeGroup['roles'];
                    $koleksiCategory = $scopeGroup['koleksi'];

                    foreach ($targetRoles as $roleName) {
                        $this->createScopeForCategory($user->id, $roleName, $koleksiCategory);
                    }
                }
            }
        }

        // Bersihkan cache permission Spatie agar role langsung berlaku.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Helper untuk membuat UserCollectionScope berdasarkan nama kategori koleksi.
     */
    private function createScopeForCategory(int $userId, string $roleName, string $koleksiCategory): void
    {
        $batuan = KelompokKoleksi::where('name', 'Batuan')->first();
        $mineral = KelompokKoleksi::where('name', 'Mineral')->first();
        $fosil = KelompokKoleksi::where('name', 'Fosil')->first();
        $bencana = KelompokKoleksi::where('name', 'Manfaat dan Bencana Geologi')->first();

        if ($koleksiCategory === 'Batuan & Mineral') {
            if ($batuan) {
                UserCollectionScope::create([
                    'user_id' => $userId,
                    'role_name' => $roleName,
                    'kelompok_koleksi_id' => $batuan->id,
                    'jenis_koleksi_id' => null,
                ]);
            }
            if ($mineral) {
                UserCollectionScope::create([
                    'user_id' => $userId,
                    'role_name' => $roleName,
                    'kelompok_koleksi_id' => $mineral->id,
                    'jenis_koleksi_id' => null,
                ]);
            }
            return;
        }

        if ($koleksiCategory === 'Manfaat & Bencana Geologi' && $bencana) {
            UserCollectionScope::create([
                'user_id' => $userId,
                'role_name' => $roleName,
                'kelompok_koleksi_id' => $bencana->id,
                'jenis_koleksi_id' => null,
            ]);
            return;
        }

        if (in_array($koleksiCategory, ['Vertebrata', 'Invertebrata', 'Paleobotani']) && $fosil) {
            $jenisName = match ($koleksiCategory) {
                'Vertebrata' => 'Fosil Vertebrata',
                'Invertebrata' => 'Fosil Invertebrata',
                'Paleobotani' => 'Fosil Paleobotani',
            };

            $jenis = JenisKoleksi::where('kelompok_koleksi_id', $fosil->id)
                ->where('nama_jenis_koleksi', $jenisName)
                ->first();

            UserCollectionScope::create([
                'user_id' => $userId,
                'role_name' => $roleName,
                'kelompok_koleksi_id' => $fosil->id,
                'jenis_koleksi_id' => $jenis?->id,
            ]);
        }
    }
}
