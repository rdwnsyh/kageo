<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Subfission\Cas\Facades\Cas;
use App\Models\User;

class CASController extends Controller
{
    public function authenticate()
    {
        try {
            if (Auth::check()) {
                return redirect()->intended('/admin');
            }

            $serviceUrl = config('app.url') . '/cas/callback';
            $casLoginUrl = 'https://' . config('cas.cas_hostname') . config('cas.cas_uri') . '/login';
            return redirect()->away($casLoginUrl . '?service=' . urlencode($serviceUrl));
        } catch (\Exception $e) {
            Log::error('CAS Authentication Error: ' . $e->getMessage());
            return redirect('/')->with('error', 'Gagal melakukan autentikasi');
        }
    }

    public function callback(Request $request)
    {
        try {
            if (!$request->has('ticket')) {
                throw new \Exception('Tidak ada ticket CAS');
            }

            if (!Cas::isAuthenticated()) {
                throw new \Exception('Validasi ticket CAS gagal');
            }

            $casUser = Cas::user();
            $attributes = Cas::getAttributes();

            // Validasi dengan SIPEG API
            $nip = $this->extractNIP($attributes);
            if (!$nip) {
                throw new \Exception('NIP tidak ditemukan');
            }

            $sipegData = $this->validateWithSIPEG($nip);
            if (!$sipegData) {
                throw new \Exception('Validasi SIPEG gagal');
            }

            // Create or update user
            $user = $this->getOrCreateUser($nip, $sipegData, $casUser);

            Auth::login($user);
            return redirect()->intended('/admin');
        } catch (\Exception $e) {
            Log::error('CAS Callback Error: ' . $e->getMessage());
            return redirect('/')->with('error', $e->getMessage());
        }
    }

    private function validateWithSIPEG($nip)
    {
        $headers = [
            'APIKey' => 'SIPEG',
            'client-id' => config('app.SIPEG_ID'),
            'client-secret' => config('app.SIPEG_SECRET'),
        ];

        try {
            $response = Http::withHeaders($headers)
                ->get(config('app.SIPEG_HOST') . '/sipeg/employee-by-nip', [
                    'nip' => $nip
                ]);

            return $response->successful() ? $response->json()['data'] : null;
        } catch (\Exception $e) {
            Log::error('SIPEG Validation Error: ' . $e->getMessage());
            return null;
        }
    }

    public function logout()
    {
        Auth::logout();
        $casLogoutUrl = 'https://' . config('cas.cas_hostname') . config('cas.cas_uri') . '/logout';
        return redirect()->away($casLogoutUrl);
    }

    private function extractNIP($attributes)
    {
        $nipFields = ['employeeNumber', 'nip', 'pegawaiID'];
        foreach ($nipFields as $field) {
            if (!empty($attributes[$field])) {
                return is_array($attributes[$field]) ? $attributes[$field][0] : $attributes[$field];
            }
        }
        return null;
    }

    private function getOrCreateUser($nip, $sipegData, $casUser)
    {
        $user = User::where('nip', $nip)->first();

        $userData = [
            'name' => $sipegData['nama_full'] ?? $casUser,
            'email' => $sipegData['email'] ?? "$nip@esdm.go.id",
            'nip' => $nip,
            'cas_username' => $casUser,
            'cas_attributes' => json_encode($sipegData),
            'password' => bcrypt(Str::random(16))
        ];

        if (!$user) {
            $user = User::create($userData);
            $user->assignRole('user');
        } else {
            $user->update($userData);
        }

        return $user;
    }
}
