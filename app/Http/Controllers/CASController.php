<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Subfission\Cas\Facades\Cas;
use App\Models\User;
use Illuminate\Support\Facades\Http;

class CASController extends Controller
{
    public function authenticate()
    {
        try {
            Log::info('Memulai autentikasi CAS');
            return Cas::authenticate();
        } catch (\Exception $e) {
            Log::error('Error CAS Authentication: ' . $e->getMessage());
            return redirect()->route('sso.login')
                ->with('error', 'Gagal melakukan autentikasi SSO');
        }
    }

    public function callback(Request $request)
    {
        try {
            if (!Cas::isAuthenticated()) {
                throw new \Exception('Autentikasi CAS gagal');
            }

            $casUser = Cas::user();
            $attributes = Cas::getAttributes();

            // Extract NIP
            $nip = $this->extractNIP($attributes);
            if (!$nip) {
                throw new \Exception('NIP tidak ditemukan dalam atribut CAS');
            }

            // Validate with SIPEG
            $sipegData = $this->validateWithSIPEG($nip);
            if (!$sipegData) {
                throw new \Exception('Validasi SIPEG gagal');
            }

            // Create/Update user
            $user = $this->getOrCreateUser($nip, $sipegData, $casUser);

            Auth::login($user);
            return redirect()->intended('/dashboard');
        } catch (\Exception $e) {
            Log::error('Error CAS Callback: ' . $e->getMessage());
            return redirect()->route('sso.login')
                ->with('error', 'Validasi SSO gagal');
        }
    }

    public function logout()
    {
        Auth::logout();
        return Cas::logout();
    }

    private function extractEmail($attributes, $username)
    {
        $emailFields = ['mail', 'email', 'emailAddress'];

        foreach ($emailFields as $field) {
            if (!empty($attributes[$field])) {
                return is_array($attributes[$field])
                    ? $attributes[$field][0]
                    : $attributes[$field];
            }
        }

        return $username . '@esdm.go.id';
    }

    private function extractName($attributes, $username)
    {
        $nameFields = ['displayName', 'cn', 'name'];

        foreach ($nameFields as $field) {
            if (!empty($attributes[$field])) {
                return is_array($attributes[$field])
                    ? $attributes[$field][0]
                    : $attributes[$field];
            }
        }

        return $username;
    }

    private function extractNIP($attributes)
    {
        $nipFields = ['nip', 'employee_id', 'idNumber'];

        foreach ($nipFields as $field) {
            if (!empty($attributes[$field])) {
                return is_array($attributes[$field])
                    ? $attributes[$field][0]
                    : $attributes[$field];
            }
        }

        return null;
    }

    private function validateWithSIPEG($nip)
    {
        try {
            $response = Http::withHeaders([
                'APIKey' => 'SIPEG',
                'client-id' => config('app.SIPEG_ID'),
                'client-secret' => config('app.SIPEG_SECRET'),
            ])->get(config('app.SIPEG_HOST') . '/sipeg/employee-by-nip', [
                'nip' => $nip
            ]);

            return $response->successful() ? $response->json()['data'] : null;
        } catch (\Exception $e) {
            Log::error('SIPEG Validation Error: ' . $e->getMessage());
            return null;
        }
    }

    private function getOrCreateUser($nip, $sipegData, $casUser)
    {
        $user = User::where('nip', $nip)->first();

        if (!$user) {
            $user = User::create([
                'name' => $sipegData['name'] ?? $casUser,
                'email' => $this->extractEmail($sipegData, $casUser),
                'cas_username' => $casUser,
                'password' => bcrypt(str_random(16)),
                'nip' => $nip,
                'jabatan' => $sipegData['position'] ?? null,
                'unit_kerja' => $sipegData['work_unit'] ?? null,
            ]);
        } else {
            $user->update([
                'name' => $sipegData['name'] ?? $user->name,
                'email' => $this->extractEmail($sipegData, $user->email),
                'jabatan' => $sipegData['position'] ?? $user->jabatan,
                'unit_kerja' => $sipegData['work_unit'] ?? $user->unit_kerja,
            ]);
        }

        return $user;
    }
}
