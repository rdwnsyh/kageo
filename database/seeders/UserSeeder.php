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

            // ─── Akun workflow UAT sesuai SOP & aturan penugasan ─────────────
            ['name' => 'Petugas Data Entry',                 'email' => 'dataentry2@kageo.id',        'type' => 'internal',  'nip' => '2233445566',         'roles' => ['Petugas Data Entry']],
            ['name' => 'Kurator Utama',                      'email' => 'kurator@kageo.id',           'type' => 'internal',  'nip' => '3344556677',         'roles' => ['Kurator']],
            ['name' => 'Verif Batuan & Mineral',             'email' => 'verif.batuan@kageo.id',      'type' => 'internal',  'nip' => '4455667788',         'roles' => ['Verifikator']],
            ['name' => 'Verif Manfaat & Bencana Geologi',    'email' => 'verif.manfaat@kageo.id',     'type' => 'internal',  'nip' => '4455667789',         'roles' => ['Verifikator']],
            ['name' => 'Verif Vertebrata',                   'email' => 'verif.vertebrata@kageo.id',  'type' => 'internal',  'nip' => '4455667790',         'roles' => ['Verifikator']],
            ['name' => 'Verif Invertebrata & Mikrofosil',    'email' => 'verif.invert@kageo.id',      'type' => 'internal',  'nip' => '4455667791',         'roles' => ['Verifikator']],
            ['name' => 'Verif Paleobotani',                  'email' => 'verif.paleo@kageo.id',       'type' => 'internal',  'nip' => '4455667792',         'roles' => ['Verifikator']],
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

            DB::table('users')->where('id', $user->id)->update([
                'password' => Hash::make('password'),
            ]);
        }

        // ─── Setup Scope Koleksi Spesifik per User (Kurator & Verifikator) ────────
        $batuan     = \App\Models\KelompokKoleksi::where('name', 'Batuan')->first();
        $mineral    = \App\Models\KelompokKoleksi::where('name', 'Mineral')->first();
        $fosil      = \App\Models\KelompokKoleksi::where('name', 'Fosil')->first();
        $bencana    = \App\Models\KelompokKoleksi::where('name', 'Manfaat dan Bencana Geologi')->first();

        $vert   = $fosil ? \App\Models\JenisKoleksi::where('kelompok_koleksi_id', $fosil->id)->where('nama_jenis_koleksi', 'Fosil Vertebrata')->first() : null;
        $invert = $fosil ? \App\Models\JenisKoleksi::where('kelompok_koleksi_id', $fosil->id)->where('nama_jenis_koleksi', 'Fosil Invertebrata')->first() : null;
        $paleo  = $fosil ? \App\Models\JenisKoleksi::where('kelompok_koleksi_id', $fosil->id)->where('nama_jenis_koleksi', 'Fosil Paleobotani')->first() : null;
        $mikro  = $fosil ? \App\Models\JenisKoleksi::where('kelompok_koleksi_id', $fosil->id)->where('nama_jenis_koleksi', 'Fosil Mikrofosil')->first() : null;

        // 1. Kurator (mengkurasi semua kelompok koleksi)
        $uKurator = User::where('email', 'kurator@kageo.id')->first();
        if ($uKurator) {
            $uKurator->collectionScopes()->delete();
            foreach ([$batuan, $mineral, $fosil, $bencana] as $k) {
                if ($k) {
                    \App\Models\UserCollectionScope::create([
                        'user_id' => $uKurator->id,
                        'kelompok_koleksi_id' => $k->id,
                        'jenis_koleksi_id' => null,
                    ]);
                }
            }
        }

        // 2. Verifikator Batuan & Mineral (semua jenis koleksi Batuan & Mineral)
        $uVerifBatuan = User::where('email', 'verif.batuan@kageo.id')->first();
        if ($uVerifBatuan) {
            $uVerifBatuan->collectionScopes()->delete();
            foreach ([$batuan, $mineral] as $k) {
                if ($k) {
                    \App\Models\UserCollectionScope::create([
                        'user_id' => $uVerifBatuan->id,
                        'kelompok_koleksi_id' => $k->id,
                        'jenis_koleksi_id' => null,
                    ]);
                }
            }
        }

        // 3. Verifikator Manfaat & Bencana Geologi (semua jenis koleksi Manfaat dan Bencana Geologi)
        $uVerifManfaat = User::where('email', 'verif.manfaat@kageo.id')->first();
        if ($uVerifManfaat && $bencana) {
            $uVerifManfaat->collectionScopes()->delete();
            \App\Models\UserCollectionScope::create([
                'user_id' => $uVerifManfaat->id,
                'kelompok_koleksi_id' => $bencana->id,
                'jenis_koleksi_id' => null,
            ]);
        }

        // 4. Verifikator Vertebrata (Fosil Vertebrata)
        $uVerifVert = User::where('email', 'verif.vertebrata@kageo.id')->first();
        if ($uVerifVert && $fosil && $vert) {
            $uVerifVert->collectionScopes()->delete();
            \App\Models\UserCollectionScope::create([
                'user_id' => $uVerifVert->id,
                'kelompok_koleksi_id' => $fosil->id,
                'jenis_koleksi_id' => $vert->id,
            ]);
        }

        // 5. Verifikator Invertebrata & Mikrofosil (satu orang yang sama untuk Invertebrata & Mikrofosil)
        $uVerifInvertMikro = User::where('email', 'verif.invert@kageo.id')->first();
        if ($uVerifInvertMikro && $fosil) {
            $uVerifInvertMikro->collectionScopes()->delete();
            if ($invert) {
                \App\Models\UserCollectionScope::create([
                    'user_id' => $uVerifInvertMikro->id,
                    'kelompok_koleksi_id' => $fosil->id,
                    'jenis_koleksi_id' => $invert->id,
                ]);
            }
            if ($mikro) {
                \App\Models\UserCollectionScope::create([
                    'user_id' => $uVerifInvertMikro->id,
                    'kelompok_koleksi_id' => $fosil->id,
                    'jenis_koleksi_id' => $mikro->id,
                ]);
            }
        }

        // 6. Verifikator Paleobotani (Fosil Paleobotani)
        $uVerifPaleo = User::where('email', 'verif.paleo@kageo.id')->first();
        if ($uVerifPaleo && $fosil && $paleo) {
            $uVerifPaleo->collectionScopes()->delete();
            \App\Models\UserCollectionScope::create([
                'user_id' => $uVerifPaleo->id,
                'kelompok_koleksi_id' => $fosil->id,
                'jenis_koleksi_id' => $paleo->id,
            ]);
        }

        // Bersihkan cache permission Spatie agar role langsung berlaku.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
