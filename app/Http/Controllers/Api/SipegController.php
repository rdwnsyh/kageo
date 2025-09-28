<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SipegController extends Controller
{
    private $headers;
    private $baseUrl;

    public function __construct()
    {
        $s = config('services.sipeg', []);

        $this->username = $s['username'] ?? env('SIPEG_USERNAME', null);
        $this->password = $s['password'] ?? env('SIPEG_PASSWORD', null);

        $this->id = $s['client_id'] ?? env('SIPEG_API_ID', env('SIPEG_ID', null));
        $this->secret = $s['client_secret'] ?? env('SIPEG_API_SECRET', env('SIPEG_SECRET', null));
        $this->host = rtrim($s['base_url'] ?? env('SIPEG_API_HOST', env('SIPEG_HOST', '')), '/');

        // keep backward-compatible properties used elsewhere in the controller
        $this->headers = [
            'APIKey' => 'SIPEG',
            'client-id' => $this->id,
            'client-secret' => $this->secret,
        ];
        $this->baseUrl = $this->host;
    }

    /**
     * Get Organization Data
     */
    public function getOrganizations(Request $request)
    {
        try {
            $response = Http::withHeaders($this->headers)
                ->get($this->baseUrl . '/sipeg/hris-orgs', [
                    'max_length' => $request->max_length,
                    'kode_org' => $request->kode_org,
                ]);

            if (!$response->successful()) {
                Log::error('SIPEG API Error: ' . $response->body());
                throw new \Exception('Gagal mengambil data organisasi');
            }

            return response()->json($response->json()['data'] ?? $response->json(), 200);
        } catch (\Exception $e) {
            Log::error('SIPEG Organization Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Search Employee by Name
     */
    public function searchEmployees(Request $request)
    {
        try {
            $response = Http::withHeaders($this->headers)
                ->get($this->baseUrl . '/sipeg/employee-all', [
                    'nama' => $request->nama
                ]);

            if (!$response->successful()) {
                throw new \Exception('Gagal mencari pegawai');
            }

            $formattedData = collect($response->json()['data'] ?? [])->map(function ($item) {
                return [
                    'id' => $item['person_id'] ?? null,
                    'text' => $item['nama_full'] ?? null,
                    'nip' => $item['nip'] ?? null,
                    'email' => $item['email'] ?? null,
                    'jabatan' => $item['jabatan'] ?? null
                ];
            });

            return response()->json($formattedData->values(), 200);
        } catch (\Exception $e) {
            Log::error('SIPEG Search Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get Employee by NIP (request param or route param)
     */
    public function getEmployeeByNip(Request $request)
    {
        try {
            $request->validate(['nip' => 'required']);

            $response = Http::withHeaders($this->headers)
                ->get($this->baseUrl . '/sipeg/employee-by-nip', [
                    'nip' => $request->nip
                ]);

            if (!$response->successful()) {
                throw new \Exception('Data pegawai tidak ditemukan');
            }

            return response()->json($response->json()['data'] ?? $response->json(), 200);
        } catch (\Exception $e) {
            Log::error('SIPEG Employee Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get Employee by Person ID
     */
    public function getEmployeeByPersonId(Request $request)
    {
        try {
            $request->validate(['person_id' => 'required']);

            $response = Http::withHeaders($this->headers)
                ->get($this->baseUrl . '/sipeg/employee-person', [
                    'person_id' => $request->person_id
                ]);

            if (!$response->successful()) {
                throw new \Exception('Data pegawai tidak ditemukan');
            }

            return response()->json($response->json()['data'] ?? $response->json(), 200);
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
     * Route: GET /api/pegawai/{nip}
     * Ambil data pegawai dari SIPEG dan simpan di session lalu kembalikan JSON
     */
    public function getPegawaiByNip($nip)
    {
        $candidates = [
            "{$this->baseUrl}/employee/detail",
            "{$this->baseUrl}/employee-by-nip",
            "{$this->baseUrl}/sipeg/employee-by-nip",
            "{$this->baseUrl}/sipeg/employee/detail",
            "{$this->baseUrl}/api/employee/detail",
            "{$this->baseUrl}/api/v1/employee/detail",
            "{$this->baseUrl}/v1/employee/detail",
            "{$this->baseUrl}/v1/sipeg/employee/detail",
            "{$this->baseUrl}/employee/getByNip",
        ];

        // variasi nama header / query yang mungkin diperlukan oleh SIPEG
        $headerVariants = [
            // current
            [
                'APIKey' => 'SIPEG',
                'client-id' => config('services.sipeg.client_id'),
                'client-secret' => config('services.sipeg.client_secret'),
            ],
            // snake_case header names
            [
                'APIKey' => 'SIPEG',
                'client_id' => config('services.sipeg.client_id'),
                'client_secret' => config('services.sipeg.client_secret'),
            ],
            // x-api-key common header
            [
                'x-api-key' => 'SIPEG',
                'client_id' => config('services.sipeg.client_id'),
                'client_secret' => config('services.sipeg.client_secret'),
            ],
        ];

        // beberapa varian query (nip saja, atau nip + credentials)
        $queryVariants = [
            ['nip' => $nip],
            [
                'nip' => $nip,
                'client_id' => config('services.sipeg.client_id'),
                'client_secret' => config('services.sipeg.client_secret'),
            ],
        ];

        $tried = [];
        $last = ['endpoint' => null, 'headers' => null, 'query' => null, 'status' => null, 'body' => null];

        foreach ($candidates as $endpoint) {
            foreach ($headerVariants as $hdrs) {
                foreach ($queryVariants as $query) {
                    Log::debug('SIPEG try', ['endpoint' => $endpoint, 'headers' => $hdrs, 'query' => $query]);
                    try {
                        $incoming = $request->only(['APIKey', 'client-id', 'client-secret']);
                        $hdrs = array_filter([
                            'APIKey' => $incoming['APIKey'] ?? $this->headers['APIKey'],
                            'client-id' => $incoming['client-id'] ?? $this->headers['client-id'],
                            'client-secret' => $incoming['client-secret'] ?? $this->headers['client-secret'],
                        ]);
                        $response = Http::withHeaders($hdrs)->get($endpoint, $query);

                        $status = $response->status();
                        $body = $response->body();

                        Log::debug('SIPEG resp', ['endpoint' => $endpoint, 'status' => $status, 'body' => $body]);

                        $tried[] = [
                            'endpoint' => $endpoint,
                            'headers' => $hdrs,
                            'query' => $query,
                            'status' => $status,
                            'body' => $body,
                        ];

                        $last = end($tried);

                        if ($response->successful()) {
                            $data = $response->json();
                            session(['sipeg_data' => $data]);
                            return response()->json($data, 200);
                        }
                    } catch (\Exception $e) {
                        Log::warning('SIPEG request failed', [
                            'endpoint' => $endpoint,
                            'error' => $e->getMessage()
                        ]);
                        $tried[] = [
                            'endpoint' => $endpoint,
                            'headers' => $hdrs,
                            'query' => $query,
                            'status' => 'exception',
                            'body' => $e->getMessage(),
                        ];
                        $last = end($tried);
                    }
                }
            }
        }

        // kembalikan diagnostic lengkap agar mudah dikirim ke tim SIPEG
        return response()->json([
            'error' => 'SIPEG API Error: semua endpoint kandidat mengembalikan Not Found atau gagal.',
            'base_url' => $this->baseUrl,
            'last_attempt' => $last,
            'tried_count' => count($tried),
            'tried_examples' => array_slice($tried, -5),
            'advice' => 'Periksa dokumentasi SIPEG: path endpoint, header name (x-api-key?) atau apakah sandbox perlu IP whitelist / aktivasi client.'
        ], 404);
    }

    /**
     * Route: GET /api/pegawai/session/data
     * Kembalikan data SIPEG yang tersimpan di session
     */
    public function getPegawaiFromSession()
    {
        $data = session('sipeg_data');

        if (!$data) {
            return response()->json([
                'success' => false,
                'message' => 'Data pegawai tidak ditemukan dalam session'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $data
        ], 200);
    }

    public function getEmployee(Request $request, $nip = null)
    {
        try {
            // ambil nip dari route, query param, atau user session
            $nip = $nip ?? $request->input('nip') ?? $request->route('nip') ?? optional(auth()->user())->nip;

            if (! $nip) {
                return response()->json(['error' => 'NIP required'], 422);
            }

            $response = Http::withHeaders($this->headers)
                ->get($this->host . '/sipeg/employee-by-nip', ['nip' => $nip]);

            Log::debug('SIPEG REQUEST', ['url' => $this->host . '/sipeg/employee-by-nip', 'nip' => $nip, 'headers' => $this->headers]);
            Log::debug('SIPEG RESPONSE', ['status' => $response->status(), 'body' => $response->body()]);

            if (! $response->successful()) {
                return response()->json([
                    'error' => 'Upstream error',
                    'status' => $response->status(),
                    'body' => $response->body()
                ], $response->status());
            }

            $json = $response->json();
            return response()->json($json['data'] ?? $json, 200);
        } catch (\Exception $e) {
            Log::error('SIPEG getEmployee Error: ' . $e->getMessage());
            return response()->json(['error' => 'Unexpected HTTP Code ' . $e->getMessage()], 500);
        }
    }

    /**
     * Panggil endpoint SIPEG /sso-info?nip=
     * sesuai panduan "Get Info SSO by NIP"
     */
    public function getSsoInfo(Request $request, $nip)
    {
        try {
            if (! $nip) {
                return response()->json(['error' => 'NIP required'], 422);
            }

            $headers = [
                'client-id' => config('services.sipeg.client_id'),
                'client-secret' => config('services.sipeg.client_secret'),
                'APIKey' => config('services.sipeg.api_key', 'SIPEG'),
            ];

            $url = rtrim(config('services.sipeg.base_url'), '/') . '/sso-info';

            Log::debug('SIPEG SSO-INFO Request', ['url' => $url, 'nip' => $nip, 'headers' => $headers]);

            $response = Http::withHeaders($headers)->get($url, ['nip' => $nip]);

            Log::debug('SIPEG SSO-INFO Response', ['status' => $response->status(), 'body' => $response->body()]);

            if (! $response->successful()) {
                return response()->json([
                    'error' => 'Upstream error',
                    'status' => $response->status(),
                    'body' => $response->body()
                ], $response->status());
            }

            $json = $response->json();
            return response()->json($json['data'] ?? $json, 200);
        } catch (\Exception $e) {
            Log::error('SIPEG getSsoInfo Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
