<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Subfission\Cas\Facades\Cas;
use App\Models\User;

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

            // Cari atau buat user baru
            $user = User::where('cas_username', $casUser)
                ->orWhere('email', $this->extractEmail($attributes, $casUser))
                ->first();

            if (!$user) {
                $user = User::create([
                    'name' => $this->extractName($attributes, $casUser),
                    'email' => $this->extractEmail($attributes, $casUser),
                    'cas_username' => $casUser,
                    'password' => bcrypt(str_random(16))
                ]);
            }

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
}
