<?php
// filepath: d:\laragon\www\kageo\app\Http\Controllers\Auth\SSOController.php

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
    public function login(Request $request)
    {
        try {
            // ✅ STEP 1: Get ticket from CAS callback
            $ticket = $request->input('ticket');

            if ($ticket) {
                Log::info('CAS Ticket Received', [
                    'ticket' => $ticket,
                    'service_url' => $request->fullUrl()
                ]);

                // ✅ STEP 2: Validate ticket dengan CAS server
                $validationResult = $this->validateCASTicket($ticket, $request);

                if (!$validationResult['valid']) {
                    Log::error('CAS Ticket Validation Failed', [
                        'ticket' => $ticket,
                        'error' => $validationResult['error'] ?? 'Unknown error'
                    ]);

                    return redirect('/login')
                        ->with('error', 'Validasi tiket SSO gagal. Silakan coba lagi.');
                }

                Log::info('CAS Ticket Valid', [
                    'ticket' => $ticket,
                    'cas_user' => $validationResult['user'] ?? null,
                    'attributes' => $validationResult['attributes'] ?? []
                ]);
            }

            // ✅ STEP 3: Check if user is authenticated via CAS
            if (cas()->isAuthenticated()) {
                // ✅ STEP 4: Set user from SSO
                $response = $this->setUserFromSSO();

                if ($response->status) {
                    if ($response->guest) {
                        // ❌ User TIDAK ADA di database → Redirect ke /login
                        return redirect('/login')
                            ->with('warning', 'Akun Anda belum terdaftar di sistem. Silakan hubungi Administrator untuk mendaftarkan akun Anda.');
                    } else {
                        // ✅ User ADA di database → Login & Redirect ke /admin
                        $this->updateUserRole($response->user->id);
                        $this->addLog('sso_login', 'Login menggunakan SSO ESDM');

                        return redirect('/admin')
                            ->with('success', 'Login berhasil via SSO ESDM');
                    }
                } else {
                    return redirect('/login')
                        ->with('error', 'Gagal melakukan autentikasi. Silakan hubungi Administrator.');
                }
            }

            // ✅ STEP 5: Force CAS authentication (redirect ke CAS login)
            Log::info('Redirecting to CAS login');
            cas()->authenticate();

            // Jika cas()->authenticate() tidak redirect, return manual redirect
            return redirect('/login');
        } catch (\Exception $e) {
            Log::error('SSO Login Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect('/login')
                ->with('error', 'Terjadi kesalahan saat login SSO: ' . $e->getMessage());
        }
    }

    /**
     * ✅ Validate CAS Ticket dengan server CAS
     */
    protected function validateCASTicket($ticket, Request $request)
    {
        try {
            $casHostname = config('cas.cas_hostname');
            $casPort = config('cas.cas_port', 443);
            $casUri = config('cas.cas_uri', '/cas');
            $casVersion = config('cas.cas_version', '3.0');

            // Build service URL (URL callback aplikasi)
            $serviceUrl = url()->current();
            // Remove ticket parameter dari service URL untuk validation
            $serviceUrl = preg_replace('/[?&]ticket=[^&]*/', '', $serviceUrl);

            // Build CAS validation URL berdasarkan versi
            if ($casVersion === '3.0') {
                $validationEndpoint = '/p3/serviceValidate';
            } elseif ($casVersion === '2.0') {
                $validationEndpoint = '/serviceValidate';
            } else {
                $validationEndpoint = '/validate';
            }

            $validationUrl = "https://{$casHostname}:{$casPort}{$casUri}{$validationEndpoint}";

            Log::info('CAS Ticket Validation Request', [
                'validation_url' => $validationUrl,
                'service_url' => $serviceUrl,
                'ticket' => $ticket
            ]);

            // ✅ Call CAS validation endpoint
            $response = Http::withOptions([
                'verify' => config('cas.cas_validation') !== false, // SSL verification
            ])
                ->timeout(10)
                ->get($validationUrl, [
                    'service' => $serviceUrl,
                    'ticket' => $ticket,
                ]);

            if (!$response->successful()) {
                return [
                    'valid' => false,
                    'error' => 'HTTP error: ' . $response->status()
                ];
            }

            $xmlResponse = $response->body();
            Log::info('CAS Validation Response (XML)', ['xml' => $xmlResponse]);

            // ✅ Parse XML response
            $validationResult = $this->parseCASValidationResponse($xmlResponse);

            return $validationResult;
        } catch (\Exception $e) {
            Log::error('CAS Ticket Validation Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'valid' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * ✅ Parse CAS XML Validation Response
     */
    protected function parseCASValidationResponse($xmlResponse)
    {
        try {
            // Suppress XML errors
            libxml_use_internal_errors(true);

            $xml = simplexml_load_string($xmlResponse);

            if ($xml === false) {
                $errors = libxml_get_errors();
                libxml_clear_errors();

                return [
                    'valid' => false,
                    'error' => 'Invalid XML response: ' . json_encode($errors)
                ];
            }

            // Register namespace (CAS 2.0/3.0 menggunakan namespace)
            $namespaces = $xml->getNamespaces(true);
            $casNamespace = $namespaces['cas'] ?? null;

            if ($casNamespace) {
                $xml->registerXPathNamespace('cas', $casNamespace);

                // Check for authentication success
                $authSuccess = $xml->xpath('//cas:authenticationSuccess');

                if (!empty($authSuccess)) {
                    $user = (string) $xml->xpath('//cas:user')[0] ?? null;
                    $attributes = [];

                    // Parse attributes
                    $attributesNode = $xml->xpath('//cas:attributes')[0] ?? null;

                    if ($attributesNode) {
                        foreach ($attributesNode->children($casNamespace) as $attr) {
                            $attrName = $attr->getName();
                            $attributes[$attrName] = (string) $attr;
                        }
                    }

                    Log::info('CAS Validation Success', [
                        'user' => $user,
                        'attributes' => $attributes
                    ]);

                    return [
                        'valid' => true,
                        'user' => $user,
                        'attributes' => $attributes
                    ];
                }

                // Check for authentication failure
                $authFailure = $xml->xpath('//cas:authenticationFailure');

                if (!empty($authFailure)) {
                    $failureCode = (string) ($authFailure[0]['code'] ?? 'UNKNOWN');
                    $failureMessage = (string) $authFailure[0];

                    Log::error('CAS Authentication Failed', [
                        'code' => $failureCode,
                        'message' => $failureMessage
                    ]);

                    return [
                        'valid' => false,
                        'error' => "CAS Auth Failure: [{$failureCode}] {$failureMessage}"
                    ];
                }
            }

            return [
                'valid' => false,
                'error' => 'Unknown CAS response format'
            ];
        } catch (\Exception $e) {
            Log::error('CAS XML Parsing Error', [
                'error' => $e->getMessage()
            ]);

            return [
                'valid' => false,
                'error' => 'XML parsing error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * ✅ Set session user dari SSO (NO AUTO-CREATE)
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

            // ✅ Cari user berdasarkan NIP (HANYA CEK, TIDAK AUTO-CREATE)
            $user = User::where('nip', $nip)->first();

            if ($user) {
                // ✅ User ditemukan di database
                Auth::login($user);
                $user->update(['last_login_at' => now()]);
                $guest = false;

                Log::info('SSO User found and logged in', [
                    'user_id' => $user->id,
                    'nip' => $nip,
                    'name' => $user->name
                ]);
            } else {
                // ❌ User TIDAK ditemukan - TIDAK AUTO-CREATE
                $status = false;
                $guest = true;

                Log::warning('SSO User NOT FOUND in database - Auto-create DISABLED', [
                    'nip' => $nip,
                    'email' => $email,
                    'nama' => $nama
                ]);

                // ✅ Optional: Simpan data ke session untuk admin review
                session([
                    'pending_sso_user' => [
                        'nip' => $nip,
                        'email' => $email,
                        'nama' => $nama,
                        'timestamp' => now()->toDateTimeString()
                    ]
                ]);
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

    /**
     * ✅ Update user role if not assigned
     */
    protected function updateUserRole($userId)
    {
        try {
            $user = User::find($userId);

            if ($user && method_exists($user, 'syncRoles')) {
                if ($user->roles->isEmpty()) {
                    $user->assignRole('user');
                    Log::info('User Role Assigned', ['user_id' => $userId]);
                }
            }
        } catch (\Exception $e) {
            Log::error('updateUserRole Error', ['error' => $e->getMessage()]);
        }
    }

    /**
     * ✅ Add user activity log
     */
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
            session()->forget(['cas_user', 'cas_attributes', 'pegawai_data', 'pending_sso_user']);

            if (cas()->isAuthenticated()) {
                $logoutUrl = config('cas.cas_logout_url') . '?service=' . urlencode(url('/'));

                Log::info('SSO Logout Redirect', ['url' => $logoutUrl]);

                return redirect($logoutUrl);
            }

            return redirect('/')->with('success', 'Berhasil logout dari sistem');
        } catch (\Exception $e) {
            Log::error('SSO Logout Error: ' . $e->getMessage());
            return redirect('/')->with('error', 'Gagal logout');
        }
    }
}
