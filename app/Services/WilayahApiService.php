<?php

namespace App\Services;

use App\Models\Wilayah;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class WilayahApiService
{
  protected $baseUrl;
  protected $clientId;
  protected $clientSecret;
  protected $verifySSL = false;

  public function __construct()
  {
    $this->baseUrl = config('services.wilayah.url', 'https://apicdev.esdm.go.id/development/dev-sandbox');
    $this->clientId = config('services.wilayah.client_id', '748b5d0a12f15ecefa7bcfdeb0dff549');
    $this->clientSecret = config('services.wilayah.client_secret', 'afea0e5bc08952be1043405b884c6bbd');
    $this->verifySSL = config('services.wilayah.verify_ssl', false);
  }

  /**
   * Centralized method to make API requests with retry logic
   * 
   * @param string $endpoint The API endpoint (e.g., '/data-wilayah/provinsi')
   * @param array $params Query parameters
   * @param int $maxRetries Maximum number of retry attempts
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
          ->timeout(4)
          ->get($this->baseUrl . $endpoint, $params);

        if ($response->successful()) {
          return $response->json();
        }

        if ($response->status() === 403) {
          Log::warning('API request forbidden (403), aborting retries', [
            'endpoint' => $endpoint,
            'params' => $params
          ]);
          return null;
        }

        Log::warning('API request failed', [
          'endpoint' => $endpoint,
          'params' => $params,
          'status' => $response->status(),
          'attempt' => $retries + 1
        ]);
      } catch (\Exception $e) {
        Log::warning('API request exception', [
          'endpoint' => $endpoint,
          'params' => $params,
          'error' => $e->getMessage(),
          'attempt' => $retries + 1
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
   * Caches for 30 days if from API, or falls back to Database
   * 
   * @return array Associative array [kode => nama]
   */
  public function getProvinsi(): array
  {
    $cacheKey = 'wilayah_provinsi';
    $cached = Cache::get($cacheKey);

    if (is_array($cached) && !empty($cached)) {
      return $cached;
    }

    try {
      Log::info('Fetching all provinces from API');

      $allProvinces = [];
      $page = 1;
      $maxPage = 10;

      do {
        $data = $this->makeRequest('/data-wilayah/provinsi', ['page' => $page]);

        if (!$data || !isset($data['data'])) {
          break;
        }

        foreach ($data['data'] as $item) {
          $kode = $item['kode'] ?? $item['id'] ?? null;
          $nama = $item['nama'] ?? '';

          if ($kode && $nama) {
            $allProvinces[$kode] = strtoupper($nama);
          }
        }

        $hasMore = isset($data['meta']['current_page'])
          && isset($data['meta']['last_page'])
          && $data['meta']['current_page'] < $data['meta']['last_page'];

        if (!$hasMore || $page >= $maxPage) {
          break;
        }

        $page++;
      } while (true);

      if (!empty($allProvinces)) {
        Cache::put($cacheKey, $allProvinces, now()->addDays(30));
        Log::info('Provinces fetched from API', ['count' => count($allProvinces)]);
        return $allProvinces;
      }
    } catch (\Exception $e) {
      Log::error('Error fetching provinsi from API', ['error' => $e->getMessage()]);
    }

    // Fallback to Database
    Log::warning('Wilayah API failed or returned empty for provinsi. Falling back to database.');
    return $this->getProvinsiFromDb($cacheKey);
  }

  /**
   * Fallback method to get provinces from Database
   */
  protected function getProvinsiFromDb(string $cacheKey): array
  {
    try {
      $provinces = Wilayah::provinsi()
        ->orderBy('nama')
        ->pluck('nama', 'kode')
        ->map(fn ($nama) => strtoupper($nama))
        ->toArray();

      if (!empty($provinces)) {
        Cache::put($cacheKey, $provinces, now()->addHours(24));
        Log::info('Provinces loaded from DB fallback', ['count' => count($provinces)]);
      }

      return $provinces;
    } catch (\Exception $e) {
      Log::error('Error fetching provinsi from DB fallback', ['error' => $e->getMessage()]);
      return [];
    }
  }

  /**
   * Get cities by province ID
   * Filters cities that start with province code
   * 
   * @param string|int $provinsiId Province code (e.g., "32")
   * @return array Associative array [kode => nama]
   */
  public function getKotaByProvinsi($provinsiId): array
  {
    if (empty($provinsiId)) {
      return [];
    }

    $cacheKey = "wilayah_kota_{$provinsiId}";
    $cached = Cache::get($cacheKey);

    if (is_array($cached) && !empty($cached)) {
      return $cached;
    }

    try {
      Log::info('Fetching cities for province from API', ['provinsi_id' => $provinsiId]);

      $cities = [];
      $page = 1;
      $maxPage = 100;
      $noMatchPages = 0;
      $consecutiveErrors = 0;
      $maxConsecutiveErrors = 3;

      do {
        $data = $this->makeRequest('/data-wilayah/kab-kota', ['page' => $page], 2);

        if (!$data || !isset($data['data'])) {
          $consecutiveErrors++;

          if ($consecutiveErrors >= $maxConsecutiveErrors) {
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

          if ($kode && str_starts_with($kode, $provinsiId . '.')) {
            $cities[$kode] = strtoupper($nama);
            $foundInPage++;
          }
        }

        if ($foundInPage === 0) {
          $noMatchPages++;
          if (count($cities) > 0 && $noMatchPages >= 5) {
            break;
          }
        } else {
          $noMatchPages = 0;
        }

        $hasMore = isset($data['meta']['current_page'])
          && isset($data['meta']['last_page'])
          && $data['meta']['current_page'] < $data['meta']['last_page'];

        if (!$hasMore || $page >= $maxPage) {
          break;
        }

        $page++;
        usleep(150000);
      } while (true);

      if (!empty($cities)) {
        Cache::put($cacheKey, $cities, now()->addDays(30));
        Log::info('Cities fetched from API', ['provinsi_id' => $provinsiId, 'count' => count($cities)]);
        return $cities;
      }
    } catch (\Exception $e) {
      Log::error('Error fetching kota from API', [
        'provinsi_id' => $provinsiId,
        'error' => $e->getMessage()
      ]);
    }

    // Fallback to Database
    Log::warning('Wilayah API failed or returned empty for kota. Falling back to database.', ['provinsi_id' => $provinsiId]);
    return $this->getKotaFromDb($provinsiId, $cacheKey);
  }

  /**
   * Fallback method to get cities from Database
   */
  protected function getKotaFromDb($provinsiId, string $cacheKey): array
  {
    try {
      $cities = Wilayah::kota()
        ->byParent((string) $provinsiId)
        ->orderBy('nama')
        ->pluck('nama', 'kode')
        ->map(fn ($nama) => strtoupper($nama))
        ->toArray();

      if (!empty($cities)) {
        Cache::put($cacheKey, $cities, now()->addHours(24));
        Log::info('Cities loaded from DB fallback', ['provinsi_id' => $provinsiId, 'count' => count($cities)]);
      }

      return $cities;
    } catch (\Exception $e) {
      Log::error('Error fetching kota from DB fallback', ['provinsi_id' => $provinsiId, 'error' => $e->getMessage()]);
      return [];
    }
  }

  /**
   * Get districts by city ID
   * 
   * @param string|int $kotaId City code (e.g., "32.01")
   * @return array Associative array [kode => nama]
   */
  public function getKecamatanByKota($kotaId): array
  {
    if (empty($kotaId)) {
      return [];
    }

    $cacheKey = "wilayah_kec_{$kotaId}";
    $cached = Cache::get($cacheKey);

    if (is_array($cached) && !empty($cached)) {
      return $cached;
    }

    try {
      Log::info('Fetching districts for city from API', ['kota_id' => $kotaId]);

      $districts = [];
      $page = 1;
      $maxPage = 150;
      $noMatchPages = 0;
      $consecutiveErrors = 0;
      $maxConsecutiveErrors = 3;

      do {
        $data = $this->makeRequest('/data-wilayah/kecamatan', ['page' => $page], 2);

        if (!$data || !isset($data['data'])) {
          $consecutiveErrors++;

          if ($consecutiveErrors >= $maxConsecutiveErrors) {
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

          if ($kode && str_starts_with($kode, $kotaId . '.')) {
            $districts[$kode] = strtoupper($nama);
            $foundInPage++;
          }
        }

        if ($foundInPage === 0) {
          $noMatchPages++;
          if (count($districts) > 0 && $noMatchPages >= 5) {
            break;
          }
        } else {
          $noMatchPages = 0;
        }

        $hasMore = isset($data['meta']['current_page'])
          && isset($data['meta']['last_page'])
          && $data['meta']['current_page'] < $data['meta']['last_page'];

        if (!$hasMore || $page >= $maxPage) {
          break;
        }

        $page++;
        usleep(150000);
      } while (true);

      if (!empty($districts)) {
        Cache::put($cacheKey, $districts, now()->addDays(30));
        return $districts;
      }
    } catch (\Exception $e) {
      Log::error('Error fetching kecamatan from API', [
        'kota_id' => $kotaId,
        'error' => $e->getMessage()
      ]);
    }

    // Fallback to Database
    Log::warning('Wilayah API failed or returned empty for kecamatan. Falling back to database.', ['kota_id' => $kotaId]);
    return $this->getKecamatanFromDb($kotaId, $cacheKey);
  }

  /**
   * Fallback method to get districts from Database
   */
  protected function getKecamatanFromDb($kotaId, string $cacheKey): array
  {
    try {
      $districts = Wilayah::kecamatan()
        ->byParent((string) $kotaId)
        ->orderBy('nama')
        ->pluck('nama', 'kode')
        ->map(fn ($nama) => strtoupper($nama))
        ->toArray();

      if (!empty($districts)) {
        Cache::put($cacheKey, $districts, now()->addHours(24));
      }

      return $districts;
    } catch (\Exception $e) {
      Log::error('Error fetching kecamatan from DB fallback', ['kota_id' => $kotaId, 'error' => $e->getMessage()]);
      return [];
    }
  }

  /**
   * Get villages by district ID
   * 
   * @param string|int $kecamatanId District code (e.g., "32.01.01")
   * @return array Associative array [kode => nama]
   */
  public function getDesaByKecamatan($kecamatanId): array
  {
    if (empty($kecamatanId)) {
      return [];
    }

    $cacheKey = "wilayah_desa_{$kecamatanId}";
    $cached = Cache::get($cacheKey);

    if (is_array($cached) && !empty($cached)) {
      return $cached;
    }

    try {
      Log::info('Fetching villages for district from API', ['kecamatan_id' => $kecamatanId]);

      $villages = [];
      $page = 1;
      $maxPage = 200;
      $noMatchPages = 0;
      $consecutiveErrors = 0;
      $maxConsecutiveErrors = 3;

      do {
        $data = $this->makeRequest('/data-wilayah/kelurahan', ['page' => $page], 2);

        if (!$data || !isset($data['data'])) {
          $consecutiveErrors++;

          if ($consecutiveErrors >= $maxConsecutiveErrors) {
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

          if ($kode && str_starts_with($kode, $kecamatanId . '.')) {
            $villages[$kode] = strtoupper($nama);
            $foundInPage++;
          }
        }

        if ($foundInPage === 0) {
          $noMatchPages++;
          if (count($villages) > 0 && $noMatchPages >= 5) {
            break;
          }
        } else {
          $noMatchPages = 0;
        }

        $hasMore = isset($data['meta']['current_page'])
          && isset($data['meta']['last_page'])
          && $data['meta']['current_page'] < $data['meta']['last_page'];

        if (!$hasMore || $page >= $maxPage) {
          break;
        }

        $page++;
        usleep(150000);
      } while (true);

      if (!empty($villages)) {
        Cache::put($cacheKey, $villages, now()->addDays(30));
        return $villages;
      }
    } catch (\Exception $e) {
      Log::error('Error fetching desa from API', [
        'kecamatan_id' => $kecamatanId,
        'error' => $e->getMessage()
      ]);
    }

    // Fallback to Database
    Log::warning('Wilayah API failed or returned empty for desa. Falling back to database.', ['kecamatan_id' => $kecamatanId]);
    return $this->getDesaFromDb($kecamatanId, $cacheKey);
  }

  /**
   * Fallback method to get villages from Database
   */
  protected function getDesaFromDb($kecamatanId, string $cacheKey): array
  {
    try {
      $villages = Wilayah::desa()
        ->byParent((string) $kecamatanId)
        ->orderBy('nama')
        ->pluck('nama', 'kode')
        ->map(fn ($nama) => strtoupper($nama))
        ->toArray();

      if (!empty($villages)) {
        Cache::put($cacheKey, $villages, now()->addHours(24));
      }

      return $villages;
    } catch (\Exception $e) {
      Log::error('Error fetching desa from DB fallback', ['kecamatan_id' => $kecamatanId, 'error' => $e->getMessage()]);
      return [];
    }
  }

  /**
   * Clear all wilayah cache
   */
  public function clearCache(): void
  {
    Cache::forget('wilayah_provinsi');
    Cache::flush();

    Log::info('Wilayah cache cleared');
  }
}
