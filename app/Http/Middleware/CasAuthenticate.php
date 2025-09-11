<?php
// app/Http/Middleware/CasAuthenticate.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Subfission\Cas\Facades\Cas;
use App\Models\User;

class CasAuthenticate
{
    public function handle(Request $request, Closure $next)
    {
        try {
            // Cek apakah sudah terautentikasi via CAS
            if (Cas::isAuthenticated()) {
                Log::info('User sudah terautentikasi via CAS');

                // Dapatkan user dari CAS dan login ke Laravel
                $user = $this->getOrCreateCasUser();

                if ($user) {
                    Auth::login($user);
                    Log::info('User berhasil login: ' . $user->email);
                } else {
                    Log::error('Gagal membuat atau mendapatkan user CAS');
                    return redirect()->route('login')->with('error', 'Gagal autentikasi user');
                }
            } else {
                Log::info('User belum terautentikasi, redirect ke CAS');

                // Jika ada ticket di URL, proses validasi
                if ($request->has('ticket')) {
                    Log::info('Ticket ditemukan: ' . $request->get('ticket'));

                    // CAS akan otomatis memvalidasi ticket
                    if (Cas::isAuthenticated()) {
                        $user = $this->getOrCreateCasUser();
                        if ($user) {
                            Auth::login($user);
                            return redirect()->intended('/dashboard');
                        }
                    }
                }

                // Redirect ke CAS login
                Cas::authenticate();
                return response('Redirecting to CAS...', 302);
            }
        } catch (\Exception $e) {
            Log::error('CAS Authentication Error: ' . $e->getMessage());
            return redirect()->route('login')->with('error', 'Terjadi kesalahan saat autentikasi');
        }

        return $next($request);
    }

    /**
     * Dapatkan atau buat user berdasarkan data CAS
     */
    private function getOrCreateCasUser()
    {
        try {
            $casUser = Cas::user();
            $casAttributes = Cas::getAttributes();

            Log::info('CAS User: ' . $casUser);
            Log::info('CAS Attributes: ', $casAttributes);

            // Cari user berdasarkan CAS username
            $user = User::where('cas_username', $casUser)->first();

            if (!$user) {
                // Buat user baru jika belum ada
                $email = $this->extractEmailFromAttributes($casAttributes, $casUser);
                $name = $this->extractNameFromAttributes($casAttributes, $casUser);

                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'cas_username' => $casUser,
                    'cas_attributes' => json_encode($casAttributes),
                    'password' => bcrypt('cas-user'), // Password dummy
                    'email_verified_at' => now(),
                ]);

                Log::info('User baru dibuat: ' . $user->email);
            } else {
                // Update atribut CAS yang mungkin berubah
                $user->update([
                    'cas_attributes' => json_encode($casAttributes),
                ]);

                Log::info('User existing updated: ' . $user->email);
            }

            return $user;
        } catch (\Exception $e) {
            Log::error('Error creating/getting CAS user: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Extract email dari CAS attributes
     */
    private function extractEmailFromAttributes($attributes, $defaultUser)
    {
        // Coba berbagai kemungkinan field email
        $emailFields = ['mail', 'email', 'emailAddress', 'userPrincipalName'];

        foreach ($emailFields as $field) {
            if (isset($attributes[$field])) {
                $email = is_array($attributes[$field]) ? $attributes[$field][0] : $attributes[$field];
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return $email;
                }
            }
        }

        // Fallback ke username@domain
        return $defaultUser . '@esdm.go.id';
    }

    /**
     * Extract name dari CAS attributes
     */
    private function extractNameFromAttributes($attributes, $defaultUser)
    {
        // Coba berbagai kemungkinan field name
        $nameFields = ['displayName', 'cn', 'name', 'fullName', 'givenName'];

        foreach ($nameFields as $field) {
            if (isset($attributes[$field])) {
                $name = is_array($attributes[$field]) ? $attributes[$field][0] : $attributes[$field];
                if (!empty($name)) {
                    return $name;
                }
            }
        }

        // Fallback ke username
        return $defaultUser;
    }
}
