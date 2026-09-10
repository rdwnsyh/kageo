<?php

use App\Filament\Widgets\StatsOverview;
use App\Models\KelompokKoleksi;
use App\Models\JenisKoleksi;
use App\Models\User;
use App\Models\UserCollectionScope;
use Filament\Facades\Filament;
use Livewire\Livewire;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('renders StatsOverview widget without error when user has collection scopes with jenis koleksi', function () {
    $kelompok = KelompokKoleksi::firstOrCreate([
        'name' => 'Batuan Test Widget',
    ], [
        'kategori_bmn' => 'Aset Lain-Lain',
    ]);

    $jenis = JenisKoleksi::firstOrCreate([
        'kelompok_koleksi_id' => $kelompok->id,
        'nama_jenis_koleksi' => 'Jenis Batuan Test Widget',
    ]);

    $user = User::factory()->create([
        'type' => 'internal',
    ]);

    UserCollectionScope::create([
        'user_id' => $user->id,
        'kelompok_koleksi_id' => null,
        'jenis_koleksi_id' => $jenis->id,
    ]);

    $this->actingAs($user);

    Livewire::test(StatsOverview::class)
        ->assertSuccessful();

    // Clean up
    UserCollectionScope::where('user_id', $user->id)->delete();
    $user->delete();
    $jenis->delete();
    $kelompok->delete();
});
