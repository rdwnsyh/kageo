<?php

namespace App\Services;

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
    $this->baseUrl = 'https://apicdev.esdm.go.id/development/dev-sandbox';
    $this->clientId = '748b5d0a12f15ecefa7bcfdeb0dff549';
    $this->clientSecret = 'afea0e5bc08952be1043405b884c6bbd';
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
          ->timeout(5)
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
        usleep(500000); // Wait 500ms before retry
      }
    }

    return null;
  }

  /**
   * Get all provinces
   * Caches for 30 days
   * 
   * @return array Associative array [kode => nama]
   */
  public function getProvinsi(): array
  {
    $cacheKey = 'wilayah_provinsi';
    $cached = Cache::get($cacheKey);

    if (is_array($cached)) {
      return $cached;
    }

    try {
      Log::info('Fetching all provinces from API');

      $allProvinces = [];
      $page = 1;
      $maxPage = 10; // API has 38 provinces, should fit in ~4 pages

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

        // Check pagination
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
      } else {
        Cache::put($cacheKey, [], now()->addMinutes(10));

        if (class_exists(\Filament\Notifications\Notification::class)) {
          try {
            \Filament\Notifications\Notification::make()
              ->title('Koneksi API Wilayah Gagal')
              ->body('Gagal mengambil data provinsi dari server ESDM.')
              ->warning()
              ->send();
          } catch (\Exception $e) {
            // Ignore
          }
        }
      }

      Log::info('Provinces fetched', ['count' => count($allProvinces)]);
      return $allProvinces;
    } catch (\Exception $e) {
      Log::error('Error fetching provinsi', [
        'error' => $e->getMessage()
      ]);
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

    if (is_array($cached)) {
      return $cached;
    }

    try {
      Log::info('Fetching cities for province', ['provinsi_id' => $provinsiId]);

      $cities = [];
      $page = 1;
      $maxPage = 100; // Safety limit
      $noMatchPages = 0; // Track pages with no matches
      $consecutiveErrors = 0; // Track consecutive errors
      $maxConsecutiveErrors = 5; // Allow 5 consecutive errors before giving up

      do {
        $data = $this->makeRequest('/data-wilayah/kab-kota', ['page' => $page], 2);

        // If request failed after all retries
        if (!$data || !isset($data['data'])) {
          $consecutiveErrors++;

          Log::warning('Failed to fetch kota page', [
            'provinsi_id' => $provinsiId,
            'page' => $page,
            'consecutive_errors' => $consecutiveErrors
          ]);

          // If too many consecutive errors, stop
          if ($consecutiveErrors >= $maxConsecutiveErrors) {
            Log::warning('Too many consecutive errors, stopping kota fetch', [
              'provinsi_id' => $provinsiId,
              'collected' => count($cities)
            ]);
            break;
          }

          // Skip this page and try next one
          $page++;
          continue;
        }

        // Reset error counter on success
        $consecutiveErrors = 0;

        $foundInPage = 0;
        foreach ($data['data'] as $item) {
          $kode = $item['kode'] ?? '';
          $nama = $item['nama'] ?? '';

          // Filter by province prefix (e.g., "32.01" starts with "32")
          if ($kode && str_starts_with($kode, $provinsiId . '.')) {
            $cities[$kode] = strtoupper($nama);
            $foundInPage++;
          }
        }

        // If no matches found in this page
        if ($foundInPage === 0) {
          $noMatchPages++;
          // If we already have data and found no matches in 5 consecutive pages, stop
          if (count($cities) > 0 && $noMatchPages >= 5) {
            break;
          }
        } else {
          $noMatchPages = 0; // Reset counter
        }

        // Check pagination
        $hasMore = isset($data['meta']['current_page'])
          && isset($data['meta']['last_page'])
          && $data['meta']['current_page'] < $data['meta']['last_page'];

        if (!$hasMore || $page >= $maxPage) {
          break;
        }

        $page++;
        usleep(200000); // Add 200ms delay between requests to avoid overwhelming API
      } while (true);

      if (!empty($cities)) {
        Cache::put($cacheKey, $cities, now()->addDays(30));
      } else {
        Cache::put($cacheKey, [], now()->addMinutes(10));

        if (class_exists(\Filament\Notifications\Notification::class)) {
          try {
            \Filament\Notifications\Notification::make()
              ->title('Koneksi API Wilayah Gagal')
              ->body('Gagal mengambil data kota/kabupaten dari server ESDM.')
              ->warning()
              ->send();
          } catch (\Exception $e) {
            // Ignore
          }
        }
      }

      Log::info('Cities fetched for province', [
        'provinsi_id' => $provinsiId,
        'count' => count($cities)
      ]);

      return $cities;
    } catch (\Exception $e) {
      Log::error('Error fetching kota', [
        'provinsi_id' => $provinsiId,
        'error' => $e->getMessage()
      ]);
      return [];
    }
  }

  /**
   * Get districts by city ID
   * Filters districts that start with city code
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

    if (is_array($cached) && count($cached) > 0) {
      return $cached;
    }

    try {
      Log::info('Fetching districts for city', ['kota_id' => $kotaId]);

      $districts = [];
      $page = 1;
      $maxPage = 150; // Safety limit
      $noMatchPages = 0;
      $consecutiveErrors = 0;
      $maxConsecutiveErrors = 5;

      do {
        $data = $this->makeRequest('/data-wilayah/kecamatan', ['page' => $page], 5);

        if (!$data || !isset($data['data'])) {
          $consecutiveErrors++;

          Log::warning('Failed to fetch kecamatan page', [
            'kota_id' => $kotaId,
            'page' => $page,
            'consecutive_errors' => $consecutiveErrors
          ]);

          if ($consecutiveErrors >= $maxConsecutiveErrors) {
            Log::warning('Too many consecutive errors, stopping kecamatan fetch', [
              'kota_id' => $kotaId,
              'collected' => count($districts)
            ]);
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

          // Filter by city prefix (e.g., "32.01.01" starts with "32.01")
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
        usleep(200000);
      } while (true);

      if (!empty($districts)) {
        Cache::put($cacheKey, $districts, now()->addDays(30));
      }

      Log::info('Districts fetched for city', [
        'kota_id' => $kotaId,
        'count' => count($districts)
      ]);

      return $districts;
    } catch (\Exception $e) {
      Log::error('Error fetching kecamatan', [
        'kota_id' => $kotaId,
        'error' => $e->getMessage()
      ]);
      return [];
    }
  }

  /**
   * Get villages by district ID
   * Filters villages that start with district code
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

    if (is_array($cached) && count($cached) > 0) {
      return $cached;
    }

    try {
      Log::info('Fetching villages for district', ['kecamatan_id' => $kecamatanId]);

      $villages = [];
      $page = 1;
      $maxPage = 200; // Safety limit
      $noMatchPages = 0;
      $consecutiveErrors = 0;
      $maxConsecutiveErrors = 5;

      do {
        $data = $this->makeRequest('/data-wilayah/kelurahan', ['page' => $page], 5);

        if (!$data || !isset($data['data'])) {
          $consecutiveErrors++;

          Log::warning('Failed to fetch desa page', [
            'kecamatan_id' => $kecamatanId,
            'page' => $page,
            'consecutive_errors' => $consecutiveErrors
          ]);

          if ($consecutiveErrors >= $maxConsecutiveErrors) {
            Log::warning('Too many consecutive errors, stopping desa fetch', [
              'kecamatan_id' => $kecamatanId,
              'collected' => count($villages)
            ]);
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

          // Filter by district prefix (e.g., "32.01.01.2001" starts with "32.01.01")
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
        usleep(200000);
      } while (true);

      if (!empty($villages)) {
        Cache::put($cacheKey, $villages, now()->addDays(30));
      }

      Log::info('Villages fetched for district', [
        'kecamatan_id' => $kecamatanId,
        'count' => count($villages)
      ]);

      return $villages;
    } catch (\Exception $e) {
      Log::error('Error fetching desa', [
        'kecamatan_id' => $kecamatanId,
        'error' => $e->getMessage()
      ]);
      return [];
    }
  }

  /**
   * Clear all wilayah cache
   */
  public function clearCache(): void
  {
    Cache::forget('wilayah_provinsi');

    // Clear all city, district, village cache with pattern
    Cache::flush();

    Log::info('Wilayah cache cleared');
  }
}
