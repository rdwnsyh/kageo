<?php
// filepath: app/Http/Controllers/Auth/SSOController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Models\User;

class SSOController extends Controller
{
    /**
     * ✅ SSO Authentication Handler
     */
    public function login()
    {
        try {
            // ✅ Check if user is authenticated via CAS
            if (cas()->isAuthenticated()) {

                // ✅ Set user from SSO
                $response = $this->setUserFromSSO();

                if ($response->status) {
                    if ($response->guest) {
                        return redirect()->route('login')
                            ->with('warning', 'Akun Anda belum terdaftar. Silahkan hubungi Administrator.');
                    } else {
                        // ✅ User berhasil login
                        $this->updateUserRole($response->user->id);
                        $this->addLog('sso_login', 'Login menggunakan SSO ESDM');

                        return redirect()->intended('/admin')
                            ->with('success', 'Login berhasil via SSO ESDM');
                    }
                } else {
                    return redirect()->route('login')
                        ->with('error', 'Gagal melakukan autentikasi. Silahkan hubungi Administrator.');
                }
            }

            // ✅ Force CAS authentication
            cas()->authenticate();

            // Jika cas()->authenticate() tidak redirect, return manual redirect
            return redirect()->route('login');
        } catch (\Exception $e) {
            Log::error('SSO Login Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->route('login')
                ->with('error', 'Terjadi kesalahan saat login SSO: ' . $e->getMessage());
        }
    }

    /**
     * ✅ Set session user dari SSO
     */
    protected function setUserFromSSO()
    {
        $status = true;
        $guest = true;
        $user = null;

        try {
            // Get NIP from CAS attributes
            $nip = cas()->getAttribute('sn') ?? cas()->getAttribute('nip') ?? cas()->user();
            $email = cas()->getAttribute('mail') ?? cas()->user();
            $nama = cas()->getAttribute('cn') ?? cas()->getAttribute('displayName') ?? null;

            Log::info('CAS SSO Data', [
                'nip' => $nip,
                'email' => $email,
                'nama' => $nama,
                'all_attributes' => cas()->getAttributes()
            ]);

            if (!$nip) {
                throw new \Exception('NIP tidak ditemukan dari CAS');
            }

            // Cari user berdasarkan NIP
            $user = User::where('nip', $nip)->first();

            if ($user) {
                Auth::login($user);
                $user->update(['last_login_at' => now()]);
                $guest = false;

                Log::info('SSO User found and logged in', [
                    'user_id' => $user->id,
                    'nip' => $nip
                ]);
            } else {
                // User tidak ditemukan, coba ambil dari SIPEG
                Log::info('User not found locally, fetching from SIPEG', ['nip' => $nip]);

                $sipegUser = $this->getUserFromSipeg($nip);

                if ($sipegUser) {
                    $user = $this->createUserFromSipeg($sipegUser);

                    if ($user) {
                        Auth::login($user);
                        $guest = false;

                        Log::info('SSO User created from SIPEG and logged in', [
                            'user_id' => $user->id,
                            'nip' => $nip
                        ]);
                    } else {
                        $status = false;
                    }
                } else {
                    $status = false;

                    Log::warning('User not found in local DB and SIPEG', [
                        'nip' => $nip,
                        'email' => $email
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('setUserFromSSO Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            $status = false;
        }

        return (object) [
            'user' => $user,
            'status' => $status,
            'guest' => $guest
        ];
    }

    protected function getUserFromSipeg($nip)
    {
        try {
            $response = Http::withHeaders([
                'APIKey' => config('services.sipeg.api_key'),
                'client-id' => config('services.sipeg.client_id'),
                'client-secret' => config('services.sipeg.client_secret'),
            ])
                ->withOptions(['verify' => false])
                ->timeout(10)
                ->get(config('services.sipeg.base_url') . '/sipeg/employee-by-nip', [
                    'nip' => $nip
                ]);

            if ($response->successful()) {
                $data = $response->json()['data'] ?? $response->json();
                $employee = is_array($data) && isset($data[0]) ? $data[0] : $data;

                if (!empty($employee['nip'])) {
                    return $employee;
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error('getUserFromSipeg Error', [
                'nip' => $nip,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    protected function createUserFromSipeg($employee)
    {
        try {
            $user = User::create([
                'name' => $employee['nama_full'] ?? $employee['nama'] ?? $employee['nip'],
                'email' => $employee['email'] ?? $this->generateEmail($employee) ?? "{$employee['nip']}@esdm.go.id",
                'nip' => $employee['nip'],
                'nik' => $employee['nik'] ?? null,
                'jabatan' => $employee['jabatan'] ?? null,
                'type' => 'internal',
                'person_id' => $employee['person_id'] ?? $employee['employee_id'] ?? null,
                'unit_kerja_id' => $employee['kode_org'] ?? $employee['organization_id'] ?? null,
                'password' => bcrypt(uniqid()),
                'email_verified_at' => now(),
                'last_login_at' => now(),
            ]);

            if (method_exists($user, 'assignRole')) {
                $user->assignRole('user');
            }

            return $user;
        } catch (\Exception $e) {
            Log::error('createUserFromSipeg Error', ['error' => $e->getMessage()]);
            return null;
        }
    }

    protected function generateEmail($employee): string
    {
        $nama = $employee['nama'] ?? $employee['nama_full'] ?? '';

        if (empty($nama)) {
            return '';
        }

        $nameParts = explode(' ', trim($nama));
        $nameParts = array_filter($nameParts, function ($part) {
            return !preg_match('/^(S\.|M\.|Dr\.|Ir\.|Prof\.|Ph\.D)/i', $part);
        });

        $nameParts = array_slice(array_values($nameParts), 0, 2);
        $emailName = strtolower(implode('.', $nameParts));
        $emailName = preg_replace('/[^a-z.]/', '', $emailName);

        return $emailName ? "{$emailName}@esdm.go.id" : '';
    }

    protected function updateUserRole($userId)
    {
        try {
            $user = User::find($userId);

            if ($user && method_exists($user, 'syncRoles')) {
                if ($user->roles->isEmpty()) {
                    $user->assignRole('user');
                }
            }
        } catch (\Exception $e) {
            Log::error('updateUserRole Error', ['error' => $e->getMessage()]);
        }
    }

    protected function addLog($action, $description = '')
    {
        try {
            if (class_exists(\App\Models\LogUser::class)) {
                \App\Models\LogUser::create([
                    'user_id' => auth()->id(),
                    'type' => 'auth',
                    'action' => $action,
                    'description' => $description,
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                ]);
            } else {
                Log::info('User Activity', [
                    'user_id' => auth()->id(),
                    'action' => $action,
                    'description' => $description
                ]);
            }
        } catch (\Exception $e) {
            Log::error('addLog Error', ['error' => $e->getMessage()]);
        }
    }

    /**
     * ✅ SSO Logout
     */
    public function logout()
    {
        try {
            $this->addLog('sso_logout', 'Logout dari SSO ESDM');

            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();
            session()->forget(['cas_user', 'cas_attributes', 'pegawai_data']);

            if (cas()->isAuthenticated()) {
                $logoutUrl = config('cas.cas_logout_url') . '?service=' . urlencode(url('/'));
                return redirect($logoutUrl);
            }

            return redirect('/')->with('success', 'Berhasil logout dari sistem');
        } catch (\Exception $e) {
            Log::error('SSO Logout Error: ' . $e->getMessage());
            return redirect('/')->with('error', 'Gagal logout');
        }
    }
}
