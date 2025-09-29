<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class SipegController extends Controller
{
    protected $host;
    protected $headers;

    public function __construct()
    {
        $this->host = config('app.sipeg.host', 'https://apicdev.esdm.go.id/development/dev-sandbox');
        $this->headers = [
            'APIKey' => config('app.sipeg.api_key', 'SIPEG'),
            'client-id' => config('app.sipeg.id'),
            'client-secret' => config('app.sipeg.secret'),
        ];
    }

    /**
     * Get employee data by NIP from SIPEG API
     */
    public function getPegawaiByNip($nip)
    {
        try {
            if (!$nip) {
                return response()->json(['error' => 'NIP required'], 422);
            }

            // Coba beberapa endpoint variations
            $endpoints = [
                '/sipeg/employee-by-nip',
                '/employee-by-nip',
                '/sipeg/employee/detail',
                '/employee/detail',
            ];

            foreach ($endpoints as $endpoint) {
                $url = rtrim($this->host, '/') . $endpoint;
                $response = Http::withHeaders($this->headers)->get($url, ['nip' => $nip]);

                Log::debug('SIPEG Attempt', [
                    'endpoint' => $endpoint,
                    'url' => $url,
                    'status' => $response->status()
                ]);

                if ($response->successful()) {
                    $data = $response->json()['data'] ?? $response->json();
                    Session::put('pegawai_data', $data); // Konsisten dengan session key
                    return response()->json($data, 200);
                }
            }

            return response()->json([
                'error' => 'SIPEG API not found',
                'status' => 404,
                'tried_endpoints' => $endpoints
            ], 404);
        } catch (\Exception $e) {
            Log::error('SIPEG getPegawaiByNip Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get employee data from session
     */
    public function getPegawaiFromSession()
    {
        $data = Session::get('pegawai_data'); // Konsisten

        if (!$data) {
            return response()->json(['error' => 'No employee data in session'], 404);
        }

        return response()->json($data, 200);
    }

    /**
     * Get SSO info by NIP (untuk login SSO)
     */
    public function getSsoInfo($nip)
    {
        try {
            if (!$nip) {
                return response()->json(['error' => 'NIP required'], 422);
            }

            $response = Http::withHeaders($this->headers)
                ->get($this->host . '/sso-info', ['nip' => $nip]);

            if ($response->successful()) {
                return response()->json($response->json()['data'] ?? $response->json(), 200);
            }

            return response()->json([
                'error' => 'SSO API error',
                'status' => $response->status()
            ], $response->status());
        } catch (\Exception $e) {
            Log::error('SIPEG getSsoInfo Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
