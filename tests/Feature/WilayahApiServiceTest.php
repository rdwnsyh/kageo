<?php

use App\Models\Wilayah;
use App\Services\WilayahApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Wilayah::insert([
        ['kode' => '32', 'nama' => 'JAWA BARAT', 'level' => 'provinsi', 'parent_kode' => null],
        ['kode' => '11', 'nama' => 'ACEH', 'level' => 'provinsi', 'parent_kode' => null],
        ['kode' => '32.73', 'nama' => 'KOTA BANDUNG', 'level' => 'kota', 'parent_kode' => '32'],
        ['kode' => '32.01', 'nama' => 'KABUPATEN BOGOR', 'level' => 'kota', 'parent_kode' => '32'],
        ['kode' => '11.01', 'nama' => 'KABUPATEN SIMEULUE', 'level' => 'kota', 'parent_kode' => '11'],
    ]);
});

it('reads provinsi and kota from the database without calling the API', function () {
    Http::fake();

    $service = app(WilayahApiService::class);

    expect($service->getProvinsi())->toBe(['11' => 'ACEH', '32' => 'JAWA BARAT'])
        ->and($service->getKotaByProvinsi('32'))->toBe(['32.01' => 'KABUPATEN BOGOR', '32.73' => 'KOTA BANDUNG']);

    Http::assertNothingSent();
});

it('clears only wilayah cache entries', function () {
    Cache::put('unrelated_key', 'keep-me');
    $service = app(WilayahApiService::class);
    $service->getProvinsi();

    Wilayah::where('kode', '11')->update(['nama' => 'NANGGROE ACEH DARUSSALAM']);
    expect($service->getProvinsi()['11'])->toBe('ACEH');

    $service->clearCache();

    expect($service->getProvinsi()['11'])->toBe('NANGGROE ACEH DARUSSALAM')
        ->and(Cache::get('unrelated_key'))->toBe('keep-me');
});

it('syncs provinsi and kota from the API into the database', function () {
    Http::fake([
        '*/data-wilayah/provinsi*' => Http::response([
            'data' => [['kode' => '32', 'nama' => 'Jawa Barat'], ['kode' => '36', 'nama' => 'Banten']],
            'meta' => ['current_page' => 1, 'last_page' => 1],
        ]),
        '*/data-wilayah/kab-kota*' => Http::sequence()
            ->push(['data' => [['kode' => '32.01', 'nama' => 'Kab. Bogor']], 'meta' => ['current_page' => 1, 'last_page' => 2]])
            ->push(['data' => [['kode' => '36.71', 'nama' => 'Kota Tangerang']], 'meta' => ['current_page' => 2, 'last_page' => 2]]),
    ]);

    $service = app(WilayahApiService::class);
    $service->getKotaByProvinsi('36'); // cache kosong tidak disimpan

    $this->artisan('wilayah:sync')->assertSuccessful();

    expect(Wilayah::where('kode', '32.01')->value('nama'))->toBe('KAB. BOGOR')
        ->and(Wilayah::where('kode', '36.71')->first()->only(['level', 'parent_kode']))->toBe(['level' => 'kota', 'parent_kode' => '36'])
        ->and(Wilayah::where('kode', '11.01')->exists())->toBeTrue()
        ->and($service->getKotaByProvinsi('36'))->toBe(['36.71' => 'KOTA TANGERANG']);
});

it('leaves the table untouched when a page fails during sync', function () {
    Http::fake([
        '*/data-wilayah/provinsi*' => Http::response([
            'data' => [['kode' => '32', 'nama' => 'Jawa Barat Baru']],
            'meta' => ['current_page' => 1, 'last_page' => 1],
        ]),
        '*/data-wilayah/kab-kota*' => Http::response(null, 403),
    ]);

    $this->artisan('wilayah:sync')->assertFailed();

    expect(Wilayah::where('kode', '32')->value('nama'))->toBe('JAWA BARAT');
});
