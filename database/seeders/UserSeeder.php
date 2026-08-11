<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Akun sesuai docs/daftar_akun_pengujian.md.
 *
 * ⚠️ Password semua akun = "password" — INI AKUN UJI/UAT.
 * Untuk produksi nyata, ganti password atau jangan jalankan seeder ini.
 *
 * Idempotent: aman dijalankan ulang (updateOrCreate + syncRoles).
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pastikan semua role ada (guard 'web').
        $roles = [
            'super_admin', 'Administrator', 'Admin Koleksi', 'Data Entry',
            'Auditor', 'Peminjam', 'Pengunjung', 'panel_user', 'user',
            // Role workflow baru
            'Petugas Data Entry',
            'Kurator',
            'Verifikator',
            'Registrar',
            'Admin BMN',
        ];
        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        // 2. Akun sesuai docs (nama, email, type, nip, roles).
        $users = [
            // ─── Akun lama ────────────────────────────────────────────────────
            ['name' => 'Admin',                              'email' => 'admin@admin.com',            'type' => 'internal',  'nip' => '1234567890',         'roles' => ['Administrator', 'Admin Koleksi', 'Data Entry']],
            ['name' => 'Desrina Putri Mustikasari, M.MSI.',  'email' => 'desrina.putri@esdm.go.id',   'type' => 'internal',  'nip' => '198701012015032001', 'roles' => ['Administrator']],
            ['name' => 'Administrator',                      'email' => 'admin@kageo.id',             'type' => 'eksternal', 'nip' => null,                 'roles' => ['Administrator']],
            ['name' => 'Admin Koleksi',                      'email' => 'adminkoleksi@kageo.id',      'type' => 'internal',  'nip' => '9876543210',         'roles' => ['Admin Koleksi']],
            ['name' => 'Data Entry',                         'email' => 'dataentry@kageo.id',         'type' => 'internal',  'nip' => '1122334455',         'roles' => ['Data Entry']],
            ['name' => 'budi',                               'email' => 'budi1@mail',                 'type' => 'eksternal', 'nip' => null,                 'roles' => ['Data Entry']],
            ['name' => 'Peminjam',                           'email' => 'peminjam@kageo.id',          'type' => 'eksternal', 'nip' => null,                 'roles' => ['Peminjam']],
            ['name' => 'Auditor',                            'email' => 'auditor@kageo.id',           'type' => 'internal',  'nip' => '5566778899',         'roles' => ['Auditor']],
            ['name' => 'Pengunjung',                         'email' => 'pengunjung@kageo.id',        'type' => 'eksternal', 'nip' => null,                 'roles' => ['Pengunjung']],
            ['name' => 'Tri Haryanto, S.T.',                 'email' => 'tri.haryanto@esdm.go.id',    'type' => 'internal',  'nip' => '197505052003121001', 'roles' => ['Pengunjung']],

            // ─── Akun workflow baru (UAT) ─────────────────────────────────────
            ['name' => 'Petugas Data Entry',                 'email' => 'dataentry2@kageo.id',        'type' => 'internal',  'nip' => '2233445566',         'roles' => ['Petugas Data Entry']],
            ['name' => 'Kurator',                            'email' => 'kurator@kageo.id',           'type' => 'internal',  'nip' => '3344556677',         'roles' => ['Kurator']],
            ['name' => 'Verifikator Koleksi',                'email' => 'verifikator@kageo.id',       'type' => 'internal',  'nip' => '4455667788',         'roles' => ['Verifikator']],
            ['name' => 'Registrar',                          'email' => 'registrar@kageo.id',         'type' => 'internal',  'nip' => '5566778800',         'roles' => ['Registrar']],
            ['name' => 'Admin BMN',                          'email' => 'adminbmn@kageo.id',          'type' => 'internal',  'nip' => '6677889900',         'roles' => ['Admin BMN']],
        ];

        foreach ($users as $data) {
            $user = User::where('email', $data['email'])
                ->orWhere(fn ($q) => !empty($data['nip']) ? $q->where('nip', $data['nip']) : $q->whereRaw('1=0'))
                ->first();

            if ($user) {
                $user->update([
                    'name'                  => $data['name'],
                    'email'                 => $data['email'],
                    'nip'                   => $data['nip'],
                    'type'                  => $data['type'],
                    'password_changed_at'   => now(),
                    'force_password_change' => false,
                ]);
            } else {
                $user = User::create([
                    'name'                  => $data['name'],
                    'email'                 => $data['email'],
                    'nip'                   => $data['nip'],
                    'type'                  => $data['type'],
                    'password'              => Hash::make('password'),
                    'email_verified_at'     => now(),
                    'password_changed_at'   => now(),
                    'force_password_change' => false,
                ]);
            }

            $user->syncRoles($data['roles']);

            // Model User::setPasswordAttribute memaksa password user internal jadi null
            // (login via SSO). Untuk UAT — agar SEMUA akun (termasuk internal dgn NIP
            // dummy) bisa login pakai "password" sesuai docs — set langsung via query,
            // melewati mutator. Tidak mengganggu login SSO (SSO login by NIP, bukan password).
            DB::table('users')->where('id', $user->id)->update([
                'password' => Hash::make('password'),
            ]);

            // Seed sample collection scopes untuk Kurator & Verifikator
            if (in_array('Kurator', $data['roles']) || in_array('Verifikator', $data['roles'])) {
                $firstKelompok = \App\Models\KelompokKoleksi::first();
                if ($firstKelompok && $user->collectionScopes()->count() === 0) {
                    \App\Models\UserCollectionScope::create([
                        'user_id' => $user->id,
                        'kelompok_koleksi_id' => $firstKelompok->id,
                        'jenis_koleksi_id' => null,
                    ]);
                }
            }
        }

        // Bersihkan cache permission Spatie agar role langsung berlaku.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
