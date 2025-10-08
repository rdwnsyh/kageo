<?php
// app/Http/Middleware/CasAuthenticate.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Models\User;
use Illuminate\Support\Facades\Session;

class CasAuthenticate
{
    protected $auth;
    protected $cas;

    public function __construct(Auth $auth)
    {
        $this->auth = $auth;
        $this->cas = app('cas');
    }

    public function handle($request, Closure $next)
    {
        try {
            // ✅ Skip CAS untuk API routes
            if ($request->is('api/*')) {
                return $next($request);
            }

            // ✅ Check CAS authentication
            if (!$this->cas->checkAuthentication()) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response('Unauthorized.', 401);
                }

                Log::info('CAS Authentication required, redirecting to CAS server');

                // ✅ Redirect ke CAS login
                $serviceUrl = urlencode($request->fullUrl());
                $casLoginUrl = config('cas.cas_login_url') . '?service=' . $serviceUrl;

                return redirect($casLoginUrl);
            }

            // ✅ Get CAS user data
            $casUser = $this->cas->user(); // NIP dari CAS
            $casAttributes = $this->cas->getAttributes();

            Log::info('CAS User authenticated', [
                'cas_user' => $casUser,
                'attributes' => $casAttributes
            ]);

            // ✅ Store CAS data in session
            Session::put('cas_user', $casUser);
            Session::put('cas_attributes', $casAttributes);

            // ✅ Get or create user from SIPEG
            $user = $this->getOrCreateUserFromSipeg($casUser, $casAttributes);

            if ($user) {
                // ✅ Login user ke Laravel
                $this->auth->login($user);
                Log::info('User logged in via CAS', ['user_id' => $user->id]);
            } else {
                Log::error('Failed to create/find user from CAS');
                return redirect()->route('login')->with('error', 'Failed to authenticate user');
            }

            return $next($request);
        } catch (\Exception $e) {
            Log::error('CAS Authentication Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->route('login')
                ->with('error', 'SSO Authentication failed: ' . $e->getMessage());
        }
    }

    /**
     * ✅ Get or create user from SIPEG API based on NIP
     */
    protected function getOrCreateUserFromSipeg($nip, $casAttributes)
    {
        try {
            // ✅ Check if user already exists
            $user = User::where('nip', $nip)->first();

            if ($user) {
                Log::info('User found in database', ['nip' => $nip, 'user_id' => $user->id]);

                // ✅ Update last login
                $user->update(['last_login_at' => now()]);

                return $user;
            }

            // ✅ User not found, fetch from SIPEG API
            Log::info('User not found, fetching from SIPEG', ['nip' => $nip]);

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

            if (!$response->successful()) {
                Log::error('SIPEG API failed', [
                    'nip' => $nip,
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);

                // ✅ Fallback: create user with CAS data
                return $this->createUserFromCasData($nip, $casAttributes);
            }

            $data = $response->json()['data'] ?? $response->json();
            $employee = is_array($data) && isset($data[0]) ? $data[0] : $data;

            // ✅ Validate employee data
            if (empty($employee) || !isset($employee['nip'])) {
                Log::warning('Empty employee data from SIPEG, using CAS fallback', ['nip' => $nip]);
                return $this->createUserFromCasData($nip, $casAttributes);
            }

            // ✅ Create user from SIPEG data
            $user = User::create([
                'name' => $employee['nama_full'] ?? $employee['nama'] ?? $casAttributes['cn'] ?? $nip,
                'email' => $employee['email'] ?? $this->generateEmail($employee) ?? "{$nip}@esdm.go.id",
                'nip' => $nip,
                'nik' => $employee['nik'] ?? null,
                'jabatan' => $employee['jabatan'] ?? null,
                'type' => 'internal',
                'person_id' => $employee['person_id'] ?? $employee['employee_id'] ?? null,
                'unit_kerja_id' => $employee['kode_org'] ?? $employee['organization_id'] ?? null,
                'password' => bcrypt(uniqid()), // Random password for SSO users
                'email_verified_at' => now(),
                'last_login_at' => now(),
            ]);

            // ✅ Assign default role
            if (method_exists($user, 'assignRole')) {
                $user->assignRole('user');
            }

            Log::info('User created from SIPEG', ['user_id' => $user->id, 'nip' => $nip]);

            return $user;
        } catch (\Exception $e) {
            Log::error('Failed to get/create user from SIPEG', [
                'nip' => $nip,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // ✅ Fallback: create user with CAS data
            return $this->createUserFromCasData($nip, $casAttributes);
        }
    }

    /**
     * ✅ Fallback: Create user from CAS attributes
     */
    protected function createUserFromCasData($nip, $casAttributes)
    {
        try {
            $user = User::create([
                'name' => $casAttributes['cn'] ?? $casAttributes['nama'] ?? $casAttributes['displayName'] ?? $nip,
                'email' => $casAttributes['mail'] ?? $casAttributes['email'] ?? "{$nip}@esdm.go.id",
                'nip' => $nip,
                'type' => 'internal',
                'password' => bcrypt(uniqid()),
                'email_verified_at' => now(),
                'last_login_at' => now(),
            ]);

            if (method_exists($user, 'assignRole')) {
                $user->assignRole('user');
            }

            Log::info('User created from CAS attributes', ['user_id' => $user->id]);

            return $user;
        } catch (\Exception $e) {
            Log::error('Failed to create user from CAS data', [
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * ✅ Generate email from employee name
     */
    private function generateEmail($employee): string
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
