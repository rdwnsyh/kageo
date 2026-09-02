<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * Seeder khusus untuk membuat / memastikan akun user testing per-role.
 * Password semua akun = "password"
 *
 * Jalankan mandiri: php artisan db:seed --class=TestingUserSeeder
 */
class TestingUserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pastikan role ada
        $roles = [
            'super_admin',
            'Administrator',
            'Petugas Data Entry',
            'Data Entry',
            'Kurator',
            'Verifikator',
            'Registrar',
            'Admin BMN',
            'Manajemen',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // 2. Daftar Akun Testing
        $testingUsers = [
            [
                'name'     => 'Super Admin Testing',
                'email'    => 'superadmin@kageo.id',
                'nip'      => '9999999901',
                'type'     => 'internal',
                'roles'    => ['super_admin'],
            ],
            [
                'name'     => 'Administrator Testing',
                'email'    => 'admin@kageo.id',
                'nip'      => '9999999902',
                'type'     => 'internal',
                'roles'    => ['Administrator'],
            ],
            [
                'name'     => 'Petugas Data Entry Testing',
                'email'    => 'dataentry@kageo.id',
                'nip'      => '9999999903',
                'type'     => 'internal',
                'roles'    => ['Petugas Data Entry', 'Data Entry'],
            ],
            [
                'name'     => 'Kurator Testing',
                'email'    => 'kurator@kageo.id',
                'nip'      => '9999999904',
                'type'     => 'internal',
                'roles'    => ['Kurator'],
            ],
            [
                'name'     => 'Verifikator Testing',
                'email'    => 'verifikator@kageo.id',
                'nip'      => '9999999905',
                'type'     => 'internal',
                'roles'    => ['Verifikator'],
            ],
            [
                'name'     => 'Registrar Testing',
                'email'    => 'registrar@kageo.id',
                'nip'      => '9999999906',
                'type'     => 'internal',
                'roles'    => ['Registrar'],
            ],
            [
                'name'     => 'Admin BMN Testing',
                'email'    => 'adminbmn@kageo.id',
                'nip'      => '9999999907',
                'type'     => 'internal',
                'roles'    => ['Admin BMN'],
            ],
            [
                'name'     => 'Manajemen Testing',
                'email'    => 'manajemen@kageo.id',
                'nip'      => '9999999908',
                'type'     => 'internal',
                'roles'    => ['Manajemen'],
            ],
        ];

        foreach ($testingUsers as $u) {
            $user = User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name'                  => $u['name'],
                    'password'              => Hash::make('password'),
                    'nip'                   => $u['nip'],
                    'type'                  => $u['type'],
                    'password_changed_at'   => now(),
                    'force_password_change' => false,
                ]
            );

            $user->syncRoles($u['roles']);

            // Mutator User::setPasswordAttribute mengosongkan password untuk user
            // `internal` (login via SSO) dan cast `hashed` akan meng-hash ulang nilai
            // yang sudah di-hash. Tulis hash langsung ke DB — pola yang sama dipakai
            // UserSeeder — supaya akun testing tetap bisa login lokal dgn "password".
            DB::table('users')->where('id', $user->id)->update([
                'password' => Hash::make('password'),
            ]);
        }

        if (isset($this->command)) {
            $this->command->info('TestingUserSeeder: 8 Akun user testing berhasil dibuat / diperbarui. (Password: password)');
        }
    }
}
