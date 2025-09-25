<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;

class SipegController extends Controller
{
    private $headers;
    private $baseUrl;

    public function __construct()
    {
        $this->headers = [
            'APIKey' => 'SIPEG',
            'client-id' => config('services.sipeg.client_id'),
            'client-secret' => config('services.sipeg.client_secret')
        ];
        $this->baseUrl = config('services.sipeg.base_url');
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

            return response()->json($response['data'], 200);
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

            $formattedData = collect($response['data'])->map(function ($item) {
                return [
                    'id' => $item['person_id'],
                    'text' => $item['nama_full'],
                    'nip' => $item['nip'] ?? null,
                    'email' => $item['email'] ?? null,
                    'jabatan' => $item['jabatan'] ?? null
                ];
            });

            return response()->json($formattedData, 200);
        } catch (\Exception $e) {
            Log::error('SIPEG Search Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get Employee by NIP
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

            return response()->json($response['data'], 200);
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

            return response()->json($response['data'], 200);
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

            return response()->json($response['data'], 200);
        } catch (\Exception $e) {
            Log::error('SIPEG Org Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Get Employee Data from Session
     */
    public function getPegawaiFromSession()
    {
        try {
            $pegawaiData = session('pegawai_data');

            if (!$pegawaiData) {
                throw new \Exception('Data pegawai tidak ditemukan dalam session');
            }

            return response()->json([
                'success' => true,
                'data' => $pegawaiData
            ], 200);
        } catch (\Exception $e) {
            Log::error('Session Data Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 404);
        }
    }

    public function getPegawaiByNip($nip)
    {
        try {
            $response = Http::withHeaders($this->headers)
                ->get("{$this->baseUrl}/employee/detail", [
                    'nip' => $nip
                ]);

            if (!$response->successful()) {
                throw new \Exception('SIPEG API Error: ' . $response->body());
            }

            $data = $response->json();

            // Store in session for later use
            session(['sipeg_data' => $data]);

            return $data;
        } catch (\Exception $e) {
            Log::error('SIPEG API Error: ' . $e->getMessage());
            throw $e;
        }
    }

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
        ]);
    }
}
