<?php

use App\Filament\Pages\LaporanKoleksi;
use App\Filament\Resources\DataKoleksiResource;
use App\Filament\Widgets\Laporan\LaporanPerKelompokChart;
use App\Filament\Widgets\Laporan\LaporanPerPetugasChart;
use App\Filament\Widgets\Laporan\LaporanRingkasanStats;
use App\Filament\Widgets\Laporan\LaporanStatusRegistrasiStats;
use App\Filament\Widgets\Laporan\LaporanTrenInputChart;
use App\Models\DataKoleksi;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

/**
 * Smoke test halaman Laporan Input Koleksi (role Manajemen).
 * Berjalan di atas database aplikasi — hanya membaca, tidak menulis data.
 */
uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\ShieldSeeder::class);
    $this->seed(\Database\Seeders\TestingUserSeeder::class);

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->manajemen = User::where('email', 'manajemen@kageo.id')->first();
});

it('role Manajemen bisa membuka halaman laporan', function () {
    Livewire::actingAs($this->manajemen)
        ->test(LaporanKoleksi::class)
        ->assertOk()
        ->assertSee('Rincian Progres per Petugas')
        ->assertSee('Rincian Progres per Kelompok Koleksi');
});

it('halaman laporan bisa diakses lewat rute panel beserta menunya', function () {
    $this->actingAs($this->manajemen)
        ->get('/admin/laporan-koleksi')
        ->assertOk()
        ->assertSee('Laporan Input Koleksi')
        ->assertSee('Filter Laporan')
        ->assertSee('Total Semua Data Koleksi')
        ->assertSee('Sudah Teregistrasi')
        ->assertSee('Sudah Ada NUP BMN')
        ->assertSee('Belum Ada NUP BMN');
});

it('filter rentang tanggal mengubah data laporan', function () {
    Livewire::actingAs($this->manajemen)
        ->test(LaporanKoleksi::class)
        ->set('filters.startDate', now()->subYears(5)->toDateString())
        ->set('filters.endDate', now()->toDateString())
        ->assertOk()
        ->call('terapkanPeriode', 'bulan_ini')
        ->assertSet(
            'filters.startDate',
            fn ($value) => str_starts_with((string) $value, now()->startOfMonth()->toDateString())
        )
        ->assertOk();
});

it('widget laporan bisa dirender dengan filter halaman', function (string $widget) {
    Livewire::actingAs($this->manajemen)
        ->test($widget, [
            'filters' => [
                'startDate' => now()->subYears(5)->toDateString(),
                'endDate' => now()->toDateString(),
            ],
        ])
        ->assertOk();
})->with([
    LaporanStatusRegistrasiStats::class,
    LaporanRingkasanStats::class,
    LaporanTrenInputChart::class,
    LaporanPerPetugasChart::class,
    LaporanPerKelompokChart::class,
]);

it('role Manajemen melihat Data Koleksi secara read-only', function () {
    $this->actingAs($this->manajemen)
        ->get('/admin/data-koleksi')
        ->assertOk();

    $record = DataKoleksi::first();

    expect(DataKoleksiResource::canViewAny())->toBeTrue()
        ->and(DataKoleksiResource::canCreate())->toBeFalse();

    if ($record) {
        expect(DataKoleksiResource::canEdit($record))->toBeFalse()
            ->and(DataKoleksiResource::canDelete($record))->toBeFalse();
    }
});

it('role tanpa izin tidak melihat menu laporan', function () {
    $dataEntry = User::where('email', 'dataentry@kageo.id')->first();

    if (! $dataEntry) {
        $this->markTestSkipped('User dataentry@kageo.id belum ada.');
    }

    $this->actingAs($dataEntry);

    expect(LaporanKoleksi::canAccess())->toBeFalse();

    $this->actingAs($this->manajemen);

    expect(LaporanKoleksi::canAccess())->toBeTrue();
});
