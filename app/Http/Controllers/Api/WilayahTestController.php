<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WilayahApiService;
use Illuminate\Http\JsonResponse;

class WilayahTestController extends Controller
{
  protected $wilayahService;

  public function __construct(WilayahApiService $wilayahService)
  {
    $this->wilayahService = $wilayahService;
  }

  /**
   * Get all provinces
   * 
   * @return JsonResponse
   */
  public function getProvinsi(): JsonResponse
  {
    $data = $this->wilayahService->getProvinsi();

    return response()->json([
      'success' => true,
      'count' => count($data),
      'data' => $data
    ]);
  }

  /**
   * Get cities by province ID
   * 
   * @param string $provinsiId
   * @return JsonResponse
   */
  public function getKota(string $provinsiId): JsonResponse
  {
    $data = $this->wilayahService->getKotaByProvinsi($provinsiId);

    return response()->json([
      'success' => true,
      'provinsi_id' => $provinsiId,
      'count' => count($data),
      'data' => $data
    ]);
  }

  /**
   * Get districts by city ID
   * 
   * @param string $kotaId
   * @return JsonResponse
   */
  public function getKecamatan(string $kotaId): JsonResponse
  {
    $data = $this->wilayahService->getKecamatanByKota($kotaId);

    return response()->json([
      'success' => true,
      'kota_id' => $kotaId,
      'count' => count($data),
      'data' => $data
    ]);
  }

  /**
   * Get villages by district ID
   * 
   * @param string $kecamatanId
   * @return JsonResponse
   */
  public function getDesa(string $kecamatanId): JsonResponse
  {
    $data = $this->wilayahService->getDesaByKecamatan($kecamatanId);

    return response()->json([
      'success' => true,
      'kecamatan_id' => $kecamatanId,
      'count' => count($data),
      'data' => $data
    ]);
  }

  /**
   * Clear wilayah cache
   * 
   * @return JsonResponse
   */
  public function clearCache(): JsonResponse
  {
    $this->wilayahService->clearCache();

    return response()->json([
      'success' => true,
      'message' => 'Cache cleared successfully'
    ]);
  }
}
