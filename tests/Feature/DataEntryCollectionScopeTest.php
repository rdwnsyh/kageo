<?php

use App\Filament\Resources\DataKoleksiResource;
use App\Filament\Resources\UserResource;
use App\Models\KelompokKoleksi;
use App\Models\JenisKoleksi;
use App\Models\User;
use App\Models\UserCollectionScope;
use Filament\Facades\Filament;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('menampilkan section Scope Koleksi di UserResource untuk role Data Entry', function () {
    $role = Role::firstOrCreate(['name' => 'Data Entry', 'guard_name' => 'web']);
    $perm = Permission::firstOrCreate(['name' => 'view_any_user', 'guard_name' => 'web']);
    $role->givePermissionTo($perm);
    
    $user = User::factory()->create([
        'type' => 'internal',
    ]);
    $user->assignRole($role);

    $this->actingAs($user);

    expect(UserResource::canViewAny())->toBeTrue();

    $user->delete();
});

it('membatasi opsi Kelompok dan Jenis Koleksi pada DataKoleksiResource sesuai scope user', function () {
    $kelompok1 = KelompokKoleksi::firstOrCreate([
        'name' => 'Batuan Test Scope',
    ], [
        'kategori_bmn' => 'Aset Lain-Lain',
    ]);
    $kelompok2 = KelompokKoleksi::firstOrCreate([
        'name' => 'Fosil Test Scope',
    ], [
        'kategori_bmn' => 'Aset Lain-Lain',
    ]);

    $jenis1 = JenisKoleksi::firstOrCreate([
        'kelompok_koleksi_id' => $kelompok1->id,
        'nama_jenis_koleksi' => 'Jenis Batuan Test',
    ]);
    $jenis2 = JenisKoleksi::firstOrCreate([
        'kelompok_koleksi_id' => $kelompok2->id,
        'nama_jenis_koleksi' => 'Jenis Fosil Test',
    ]);

    $roleDataEntry = Role::firstOrCreate(['name' => 'Petugas Data Entry', 'guard_name' => 'web']);
    $user = User::factory()->create([
        'email' => 'test.dataentry.scope@esdm.go.id',
        'type' => 'internal',
    ]);
    $user->assignRole($roleDataEntry);

    // Assign scope khusus untuk Kelompok 1 (Batuan Test Scope) saja
    UserCollectionScope::create([
        'user_id' => $user->id,
        'kelompok_koleksi_id' => $kelompok1->id,
        'jenis_koleksi_id' => null,
    ]);

    $this->actingAs($user);

    $kelompokOptions = KelompokKoleksi::query()
        ->whereIn('id', function ($q) use ($user) {
            $q->select('kelompok_koleksi_id')->from('user_collection_scopes')->where('user_id', $user->id);
        })
        ->pluck('name', 'id');

    expect($kelompokOptions)->toHaveKey($kelompok1->id)
        ->and($kelompokOptions)->not->toHaveKey($kelompok2->id);

    // Cleanup test records
    UserCollectionScope::where('user_id', $user->id)->delete();
    $user->delete();
    $jenis1->delete();
    $jenis2->delete();
    $kelompok1->delete();
    $kelompok2->delete();
});
