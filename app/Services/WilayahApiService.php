<?php

namespace App\Services;

use App\Models\Wilayah;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Master data wilayah Indonesia.
 *
 * Form membaca dari tabel `wilayahs` (lewat cache), BUKAN dari API ESDM.
 * API tidak bisa difilter per provinsi, sehingga mencari kota satu provinsi
 * berarti menelusuri puluhan halaman secara berurutan — dropdown sempat
 * "Loading..." puluhan detik. API kini hanya dipakai `wilayah:sync`
 * (terjadwal) untuk memperbarui tabel.
 */
class WilayahApiService
{
    protected $baseUrl;

    protected $clientId;

    protected $clientSecret;

    protected $verifySSL = false;

    /** Masa berlaku cache hasil query; `clearCache()` menaikkan versi kunci. */
    protected const CACHE_TTL_HOURS = 24;

    /** Jumlah item per halaman API (default API hanya 10 → 52 request untuk kab/kota). */
    protected const PAGE_LIMIT = 100;

    public function __construct()
    {
        $this->baseUrl = config('services.wilayah.base_url');
        $this->clientId = config('services.wilayah.client_id');
        $this->clientSecret = config('services.wilayah.client_secret');
        $this->verifySSL = config('services.wilayah.verify_ssl', false);
    }

    /**
     * Centralized method to make API requests with retry logic
     *
     * @param  string  $endpoint  The API endpoint (e.g., '/data-wilayah/provinsi')
     * @param  array  $params  Query parameters
     * @param  int  $maxRetries  Maximum number of retry attempts
     * @return array|null Returns response data or null on failure
     */
    protected function makeRequest(string $endpoint, array $params = [], int $maxRetries = 2): ?array
    {
        $retries = 0;

        while ($retries < $maxRetries) {
            try {
                $response = Http::withHeaders([
                    'client-id' => $this->clientId,
                    'client-secret' => $this->clientSecret,
                ])
                    ->withOptions(['verify' => $this->verifySSL])
                    ->timeout(10)
                    ->get($this->baseUrl.$endpoint, $params);

                if ($response->successful()) {
                    return $response->json();
                }

                if ($response->status() === 403) {
                    Log::warning('API request forbidden (403), aborting retries', [
                        'endpoint' => $endpoint,
                        'params' => $params,
                    ]);

                    return null;
                }

                Log::warning('API request failed', [
                    'endpoint' => $endpoint,
                    'params' => $params,
                    'status' => $response->status(),
                    'attempt' => $retries + 1,
                ]);
            } catch (\Exception $e) {
                Log::warning('API request exception', [
                    'endpoint' => $endpoint,
                    'params' => $params,
                    'error' => $e->getMessage(),
                    'attempt' => $retries + 1,
                ]);
            }

            $retries++;
            if ($retries < $maxRetries) {
                usleep(300000); // Wait 300ms before retry
            }
        }

        return null;
    }

    /**
     * Get all provinces
     *
     * @return array Associative array [kode => nama]
     */
    public function getProvinsi(): array
    {
        return $this->rememberNonEmpty('provinsi', fn () => Wilayah::provinsi()
            ->orderBy('kode')
            ->pluck('nama', 'kode')
            ->toArray());
    }

    /**
     * Get cities by province ID
     *
     * @param  string|int  $provinsiId  Province code (e.g., "32")
     * @return array Associative array [kode => nama]
     */
    public function getKotaByProvinsi($provinsiId): array
    {
        if (empty($provinsiId)) {
            return [];
        }

        return $this->rememberNonEmpty("kota_{$provinsiId}", fn () => Wilayah::kota()
            ->byParent((string) $provinsiId)
            ->orderBy('kode')
            ->pluck('nama', 'kode')
            ->toArray());
    }

    /**
     * Get districts by city ID
     *
     * Tabel `wilayahs` belum berisi kecamatan; selama kosong, data diambil dari
     * API (lambat — tidak dipakai di form mana pun saat ini).
     *
     * @param  string|int  $kotaId  City code (e.g., "32.01")
     * @return array Associative array [kode => nama]
     */
    public function getKecamatanByKota($kotaId): array
    {
        if (empty($kotaId)) {
            return [];
        }

        return $this->rememberNonEmpty("kec_{$kotaId}", function () use ($kotaId) {
            $districts = Wilayah::kecamatan()
                ->byParent((string) $kotaId)
                ->orderBy('kode')
                ->pluck('nama', 'kode')
                ->toArray();

            return $districts ?: $this->scanApiForChildren('/data-wilayah/kecamatan', (string) $kotaId, 150);
        });
    }

    /**
     * Get villages by district ID
     *
     * Sama seperti kecamatan: API hanya dipakai selama tabel belum berisi desa.
     *
     * @param  string|int  $kecamatanId  District code (e.g., "32.01.01")
     * @return array Associative array [kode => nama]
     */
    public function getDesaByKecamatan($kecamatanId): array
    {
        if (empty($kecamatanId)) {
            return [];
        }

        return $this->rememberNonEmpty("desa_{$kecamatanId}", function () use ($kecamatanId) {
            $villages = Wilayah::desa()
                ->byParent((string) $kecamatanId)
                ->orderBy('kode')
                ->pluck('nama', 'kode')
                ->toArray();

            return $villages ?: $this->scanApiForChildren('/data-wilayah/kelurahan', (string) $kecamatanId, 200);
        });
    }

    /**
     * Perbarui provinsi & kota/kabupaten di tabel `wilayahs` dari API.
     *
     * Tabel hanya ditulis bila SEMUA halaman berhasil diambil, supaya gangguan
     * API di tengah jalan tidak meninggalkan data setengah jadi. Baris yang
     * tidak ada di API tidak dihapus (bisa jadi masih dirujuk data koleksi).
     *
     * @return array{provinsi: int, kota: int}
     *
     * @throws \RuntimeException bila API gagal atau mengembalikan data kosong
     */
    public function syncFromApi(): array
    {
        $provinsi = $this->fetchAllPages('/data-wilayah/provinsi', 10);
        $kota = $this->fetchAllPages('/data-wilayah/kab-kota', 500);

        if (empty($provinsi) || empty($kota)) {
            throw new \RuntimeException('Gagal mengambil data wilayah dari API (lihat log untuk detail).');
        }

        $now = now();
        $rows = [];

        foreach ($provinsi as $kode => $nama) {
            $rows[] = ['kode' => (string) $kode, 'nama' => $nama, 'level' => 'provinsi', 'parent_kode' => null, 'created_at' => $now, 'updated_at' => $now];
        }

        foreach ($kota as $kode => $nama) {
            $rows[] = ['kode' => (string) $kode, 'nama' => $nama, 'level' => 'kota', 'parent_kode' => strtok((string) $kode, '.'), 'created_at' => $now, 'updated_at' => $now];
        }

        DB::transaction(function () use ($rows) {
            foreach (array_chunk($rows, 200) as $chunk) {
                Wilayah::upsert($chunk, ['kode'], ['nama', 'level', 'parent_kode', 'updated_at']);
            }
        });

        $this->clearCache();

        return ['provinsi' => count($provinsi), 'kota' => count($kota)];
    }

    /**
     * Ambil seluruh halaman sebuah endpoint.
     *
     * @return array|null [kode => nama], atau null bila ada halaman yang gagal
     */
    protected function fetchAllPages(string $endpoint, int $maxPage): ?array
    {
        $items = [];
        $page = 1;

        do {
            $data = $this->makeRequest($endpoint, ['page' => $page, 'limit' => self::PAGE_LIMIT]);

            if (! $data || ! isset($data['data'])) {
                Log::error('Wilayah sync: gagal mengambil halaman', ['endpoint' => $endpoint, 'page' => $page]);

                return null;
            }

            foreach ($data['data'] as $item) {
                $kode = $item['kode'] ?? $item['id'] ?? null;
                $nama = $item['nama'] ?? '';

                if ($kode && $nama) {
                    $items[(string) $kode] = strtoupper($nama);
                }
            }

            $hasMore = isset($data['meta']['current_page'], $data['meta']['last_page'])
              && $data['meta']['current_page'] < $data['meta']['last_page'];

            if ($hasMore && $page >= $maxPage) {
                Log::error('Wilayah sync: jumlah halaman melebihi batas', ['endpoint' => $endpoint, 'max_page' => $maxPage]);

                return null;
            }

            $page++;
        } while ($hasMore);

        return $items;
    }

    /**
     * Telusuri endpoint berhalaman dan kumpulkan item yang kodenya berawalan
     * `{$parentKode}.` — API tidak menyediakan filter berdasarkan induk.
     */
    protected function scanApiForChildren(string $endpoint, string $parentKode, int $maxPage): array
    {
        Log::info('Fetching wilayah children from API', ['endpoint' => $endpoint, 'parent' => $parentKode]);

        $children = [];
        $page = 1;
        $noMatchPages = 0;
        $consecutiveErrors = 0;

        do {
            $data = $this->makeRequest($endpoint, ['page' => $page, 'limit' => self::PAGE_LIMIT], 2);

            if (! $data || ! isset($data['data'])) {
                if (++$consecutiveErrors >= 3) {
                    break;
                }

                $page++;

                continue;
            }

            $consecutiveErrors = 0;
            $foundInPage = 0;

            foreach ($data['data'] as $item) {
                $kode = $item['kode'] ?? '';
                $nama = $item['nama'] ?? '';

                if ($kode && str_starts_with($kode, $parentKode.'.')) {
                    $children[$kode] = strtoupper($nama);
                    $foundInPage++;
                }
            }

            if ($foundInPage === 0) {
                if (count($children) > 0 && ++$noMatchPages >= 5) {
                    break;
                }
            } else {
                $noMatchPages = 0;
            }

            $hasMore = isset($data['meta']['current_page'], $data['meta']['last_page'])
              && $data['meta']['current_page'] < $data['meta']['last_page'];

            $page++;
        } while ($hasMore && $page <= $maxPage);

        return $children;
    }

    /**
     * Cache hasil `$resolver` — hasil kosong tidak di-cache agar data yang
     * baru diisi langsung terbaca.
     */
    protected function rememberNonEmpty(string $key, \Closure $resolver): array
    {
        $cacheKey = $this->cacheKey($key);
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && ! empty($cached)) {
            return $cached;
        }

        $value = $resolver();

        if (! empty($value)) {
            Cache::put($cacheKey, $value, now()->addHours(self::CACHE_TTL_HOURS));
        }

        return $value;
    }

    protected function cacheKey(string $key): string
    {
        $version = (int) Cache::get('wilayah_cache_version', 1);

        return "wilayah_v{$version}_{$key}";
    }

    /**
     * Clear all wilayah cache
     *
     * Hanya cache wilayah yang dibuang (dengan menaikkan versi kunci) — dulu
     * memanggil `Cache::flush()` yang ikut menghapus seluruh cache aplikasi.
     */
    public function clearCache(): void
    {
        Cache::forever('wilayah_cache_version', (int) Cache::get('wilayah_cache_version', 1) + 1);

        Log::info('Wilayah cache cleared');
    }
}
