<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class SipegController extends Controller
{
    private $headers;
    private $baseUrl;
    private $username;
    private $password;
    private $id;
    private $secret;
    private $host;

    public function __construct()
    {
        $s = config('services.sipeg', []);

        $this->username = $s['username'] ?? env('SIPEG_USERNAME', null);
        $this->password = $s['password'] ?? env('SIPEG_PASSWORD', null);

        $this->id = $s['client_id'] ?? env('SIPEG_API_ID', env('SIPEG_ID', null));
        $this->secret = $s['client_secret'] ?? env('SIPEG_API_SECRET', env('SIPEG_SECRET', null));
        $this->host = rtrim($s['base_url'] ?? env('SIPEG_API_HOST', env('SIPEG_HOST', '')), '/');

        $this->headers = [
            'APIKey' => 'SIPEG',
            'client-id' => $this->id,
            'client-secret' => $this->secret,
        ];
        $this->baseUrl = $this->host;
    }

    /**
     * Get Organization Data with optional filtering by kode_org prefix
     */
    public function getOrganizations(Request $request)
    {
        try {
            $response = Http::withHeaders($this->headers)
                ->withOptions(['verify' => false])
                ->timeout(15)
                ->get($this->baseUrl . '/sipeg/hris-orgs', [
                    'max_length' => $request->max_length,
                    'kode_org' => $request->kode_org,
                ]);

            if (!$response->successful()) {
                Log::error('SIPEG API Error: ' . $response->body());
                throw new \Exception('Gagal mengambil data organisasi');
            }

            $data = $response->json()['data'] ?? $response->json();

            $filterKodeOrg = $request->query('filter_kode_org');

            if ($filterKodeOrg) {
                $prefixes = explode(',', $filterKodeOrg);
                $data = collect($data)->filter(function ($item) use ($prefixes) {
                    foreach ($prefixes as $prefix) {
                        if (isset($item['kode_org']) && str_starts_with($item['kode_org'], trim($prefix))) {
                            return true;
                        }
                    }
                    return false;
                })->values()->toArray();
            }

            Log::info('SIPEG getOrganizations success', [
                'filter' => $filterKodeOrg,
                'total_results' => count($data)
            ]);

            return response()->json($data, 200);
        } catch (\Exception $e) {
            Log::error('SIPEG Organization Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * ✅ Search Employee by Name
     * Route: GET /api/sipeg/get_name_employee?nama=xxx
     * Used by: UserResource direct API call
     */
    public function searchEmployees(Request $request)
    {
        try {
            $nama = $request->nama;

            if (strlen($nama) < 3) {
                return response()->json(['data' => []], 200);
            }

            $cacheKey = "sipeg_search_" . md5($nama);

            $employees = Cache::remember($cacheKey, 300, function () use ($nama) {
                Log::info('SIPEG Search (cache miss)', ['nama' => $nama]);

                // ✅ Kurangi timeout jadi 10 detik
                $response = Http::withHeaders($this->headers)
                    ->withOptions(['verify' => false])
                    ->timeout(10) // ✅ Dari 30 jadi 10 detik
                    ->retry(2, 300) // ✅ Retry 2x dengan delay 300ms
                    ->get($this->baseUrl . '/sipeg/employee-all', [
                        'nama' => $nama
                    ]);

                if (!$response->successful()) {
                    Log::error('SIPEG Search Failed', [
                        'status' => $response->status(),
                        'body' => $response->body()
                    ]);
                    return [];
                }

                $data = $response->json()['data'] ?? $response->json();

                Log::info('SIPEG Search Success', [
                    'nama' => $nama,
                    'total_results' => count($data)
                ]);

                return $data;
            });

            // ✅ Return format yang kompatibel dengan UserResource
            return response()->json(['data' => $employees], 200);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('SIPEG Search Timeout: ' . $e->getMessage());
            // ✅ Jangan throw error, return empty array
            return response()->json([
                'data' => [],
                'message' => 'Server SIPEG timeout. Silakan coba lagi atau isi data manual.'
            ], 200);
        } catch (\Exception $e) {
            Log::error('SIPEG Search Error: ' . $e->getMessage());
            return response()->json([
                'data' => [],
                'message' => 'Terjadi kesalahan. Silakan coba lagi.'
            ], 200);
        }
    }

    /**
     * ✅ Get Employee by NIP
     * Route: GET /api/sipeg/get_employee_by_nip?nip=xxx
     * Used by: UserResource afterStateUpdated
     */
    public function getEmployeeByNip(Request $request)
    {
        try {
            $request->validate(['nip' => 'required']);
            $nip = $request->nip;

            // ✅ Cache data pegawai selama 6 jam
            $cacheKey = "sipeg_employee_nip_{$nip}";

            $employee = Cache::remember($cacheKey, 21600, function () use ($nip) {
                Log::info('Fetching employee from SIPEG (cache miss)', ['nip' => $nip]);

                // ✅ Try multiple endpoints dengan timeout lebih pendek
                $endpoints = [
                    ['url' => '/sipeg/employee-by-nip', 'params' => ['nip' => $nip]],
                    ['url' => '/employee-by-nip', 'params' => ['nip' => $nip]],
                    ['url' => '/sipeg/employee-all', 'params' => ['nip' => $nip]],
                ];

                foreach ($endpoints as $config) {
                    try {
                        $response = Http::withHeaders($this->headers)
                            ->withOptions(['verify' => false])
                            ->timeout(10) // ✅ Dari 15 jadi 10 detik
                            ->retry(1, 200) // ✅ Retry cuma 1x
                            ->get($this->baseUrl . $config['url'], $config['params']);

                        if ($response->successful()) {
                            $data = $response->json()['data'] ?? $response->json();

                            // Jika response adalah array, ambil yang pertama
                            if (is_array($data) && isset($data[0])) {
                                $data = $data[0];
                            }

                            // Validate response has required fields
                            if (isset($data['nip']) || isset($data['nama']) || isset($data['nama_full'])) {
                                Log::info('Success with endpoint', [
                                    'endpoint' => $config['url'],
                                    'nip' => $nip
                                ]);

                                return $data;
                            }
                        }
                    } catch (\Exception $e) {
                        Log::debug('Endpoint failed', [
                            'endpoint' => $config['url'],
                            'error' => $e->getMessage()
                        ]);
                        continue;
                    }
                }

                throw new \Exception('Employee not found in any endpoint');
            });

            // ✅ Return format: {success: true, data: {...}}
            return response()->json([
                'success' => true,
                'data' => $employee
            ], 200);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('SIPEG Connection Timeout', [
                'nip' => $request->nip ?? null,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Server SIPEG tidak merespon. Silakan isi data pegawai secara manual.',
                'data' => null
            ], 504);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'NIP is required'], 422);
        } catch (\Exception $e) {
            Log::error('SIPEG getEmployeeByNip Error', [
                'nip' => $request->nip ?? null,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Data pegawai tidak ditemukan',
                'data' => null
            ], 404);
        }
    }

    /**
     * Get Employee by Person ID
     */
    public function getEmployeeByPersonId(Request $request)
    {
        try {
            $request->validate(['person_id' => 'required']);
            $personId = $request->person_id;

            $cacheKey = "sipeg_person_{$personId}";

            $employee = Cache::remember($cacheKey, 21600, function () use ($personId) {
                Log::info('Fetching employee by person_id (cache miss)', ['person_id' => $personId]);

                $response = Http::withHeaders($this->headers)
                    ->withOptions(['verify' => false])
                    ->timeout(15)
                    ->retry(2, 200)
                    ->get($this->baseUrl . '/sipeg/employee-person', [
                        'person_id' => $personId
                    ]);

                if (!$response->successful()) {
                    throw new \Exception('Data pegawai tidak ditemukan. Status: ' . $response->status());
                }

                return $response->json()['data'] ?? $response->json();
            });

            return response()->json($employee, 200);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('SIPEG Connection Timeout', [
                'person_id' => $request->person_id ?? null,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Server SIPEG timeout',
                'advice' => 'Silakan isi data manual'
            ], 504);
        } catch (\Exception $e) {
            Log::error('SIPEG Person Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get Organization by Code
     */
    public function getOrganizationByCode(Request $request)
    {
        try {
            $request->validate(['kode_org' => 'required']);

            $response = Http::withHeaders($this->headers)
                ->withOptions(['verify' => false])
                ->timeout(10)
                ->get($this->baseUrl . '/hris/orgs/' . $request->kode_org);

            if (!$response->successful()) {
                throw new \Exception('Data organisasi tidak ditemukan');
            }

            return response()->json($response->json()['data'] ?? $response->json(), 200);
        } catch (\Exception $e) {
            Log::error('SIPEG Org Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * ✅ Get Employees by Organization Code
     * Route: GET /api/sipeg/get_employees_by_org?kode_org=07.01.05
     */
    public function getEmployeesByOrganization(Request $request)
    {
        try {
            $kodeOrg = $request->query('kode_org');

            if (!$kodeOrg) {
                return response()->json(['error' => 'kode_org parameter required'], 422);
            }

            // ✅ Cache selama 30 menit
            $cacheKey = "sipeg_org_employees_{$kodeOrg}";

            $employees = Cache::remember($cacheKey, 1800, function () use ($kodeOrg) {
                Log::info('Fetching employees by org (cache miss)', ['kode_org' => $kodeOrg]);

                // Try direct endpoints first
                $directEndpoints = [
                    '/sipeg/employees-by-org',
                    '/sipeg/employee-by-org',
                ];

                foreach ($directEndpoints as $endpoint) {
                    try {
                        $response = Http::timeout(15)
                            ->withHeaders($this->headers)
                            ->withOptions(['verify' => false])
                            ->get($this->baseUrl . $endpoint, ['kode_org' => $kodeOrg]);

                        if ($response->successful()) {
                            $data = $response->json()['data'] ?? $response->json();

                            if (is_array($data) && !empty($data)) {
                                Log::info("Success with endpoint: {$endpoint}", [
                                    'total' => count($data)
                                ]);
                                return $data;
                            }
                        }
                    } catch (\Exception $e) {
                        continue;
                    }
                }

                // Fallback: Get ALL employees then filter
                Log::info('Using fallback: get all employees then filter');

                $response = Http::timeout(30)
                    ->withHeaders($this->headers)
                    ->withOptions(['verify' => false])
                    ->get($this->baseUrl . '/sipeg/employee-all', ['limit' => 10000]);

                if (!$response->successful()) {
                    throw new \Exception('Failed to get employees');
                }

                $allEmployees = $response->json()['data'] ?? [];

                // Filter by kode_org
                $filtered = collect($allEmployees)->filter(function ($emp) use ($kodeOrg) {
                    $empKodeOrg = $emp['kode_org'] ?? '';
                    return $empKodeOrg === $kodeOrg || str_starts_with($empKodeOrg, $kodeOrg . '.');
                })->values()->toArray();

                Log::info('Fallback filter result', [
                    'total_all' => count($allEmployees),
                    'total_filtered' => count($filtered)
                ]);

                return $filtered;
            });

            // ✅ Format sesuai UserResource expectations
            $formattedData = collect($employees)->map(function ($item) {
                return [
                    'text' => $item['nama_full'] ?? $item['nama'] ?? '',
                    'nip' => $item['nip'] ?? '',
                    'email' => $item['email'] ?? $this->generateEmail($item),
                    'jabatan' => $item['jabatan'] ?? '',
                    'person_id' => $item['person_id'] ?? $item['employee_id'] ?? null,
                    'unit_kerja_id' => $item['kode_org'] ?? null,
                    'foto' => $item['foto'] ?? null,
                ];
            })->values();

            return response()->json([
                'success' => true,
                'data' => $formattedData,
                'meta' => [
                    'kode_org' => $kodeOrg,
                    'total' => $formattedData->count()
                ]
            ], 200);
        } catch (\Exception $e) {
            Log::error('SIPEG getEmployeesByOrganization Error: ' . $e->getMessage());
            return response()->json([
                'error' => $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    /**
     * Helper: Generate email from employee name
     */
    private function generateEmail($employee)
    {
        $nama = $employee['nama'] ?? $employee['nama_full'] ?? '';

        if (empty($nama)) {
            return '';
        }

        $nameParts = explode(' ', trim($nama));
        $nameParts = array_filter($nameParts, function ($part) {
            return !preg_match('/^(S\.|M\.|Dr\.|Ir\.|Prof\.|Ph\.D)/i', $part) && !empty(trim($part, '.,'));
        });

        $nameParts = array_slice(array_values($nameParts), 0, 2);

        $emailName = strtolower(implode('.', $nameParts));
        $emailName = preg_replace('/[^a-z.]/', '', $emailName);

        return $emailName ? "{$emailName}@esdm.go.id" : '';
    }
}
