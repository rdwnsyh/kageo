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
     * ✅ SSO Login - Single Route (tanpa /callback)
     * Route: GET /login/sso
     * 
     * Flow:
     * 1. No ticket → Redirect ke CAS
     * 2. Ada ticket → Validate & Login
     */
    public function login(Request $request)
    {
        try {
            // ✅ Check if ticket exists (callback dari CAS)
            $ticket = $request->input('ticket');

            if ($ticket) {
                Log::info('CAS Callback - Ticket Received', [
                    'ticket' => $ticket,
                    'full_url' => $request->fullUrl()
                ]);

                // ✅ Handle callback: Validate ticket & login
                return $this->handleCallback($ticket);
            }

            // ✅ No ticket = Initial request
            // Redirect ke CAS Login
            Log::info('Initiating SSO Login - Redirecting to CAS');

            return $this->redirectToCASLogin();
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
     * ✅ Redirect ke CAS Login Page
     */
    protected function redirectToCASLogin()
    {
        $casHostname = config('cas.cas_hostname');
        $casPort = config('cas.cas_port', 443);
        $casUri = config('cas.cas_uri', '/cas');

        // ✅ Service URL = route yang sama (/login/sso)
        $serviceUrl = route('login.sso');

        // Build CAS Login URL
        $casLoginUrl = sprintf(
            'https://%s:%d%s/login?service=%s',
            $casHostname,
            $casPort,
            $casUri,
            urlencode($serviceUrl)
        );

        Log::info('CAS Login URL', [
            'service_url' => $serviceUrl,
            'cas_login_url' => $casLoginUrl
        ]);

        return redirect($casLoginUrl);
    }

    /**
     * ✅ Handle CAS Callback dengan Ticket
     */
    protected function handleCallback($ticket)
    {
        // ✅ Validate Ticket dengan CAS Server
        $validationResult = $this->validateTicket($ticket);

        if (!$validationResult['valid']) {
            Log::error('Ticket Validation Failed', [
                'ticket' => $ticket,
                'error' => $validationResult['error'] ?? 'Unknown error'
            ]);

            return redirect('/login')
                ->with('error', 'Validasi ticket SSO gagal. Silakan coba lagi.');
        }

        Log::info('Ticket Valid', [
            'ticket' => $ticket,
            'nip' => $validationResult['nip'] ?? null,
            'email' => $validationResult['email'] ?? null
        ]);

        // ✅ Check User in Database
        $user = $this->findUserInDatabase($validationResult);

        if (!$user) {
            Log::warning('User Not Found in Database', [
                'nip' => $validationResult['nip'] ?? null,
                'email' => $validationResult['email'] ?? null
            ]);

            // Save pending user info
            session([
                'pending_sso_user' => [
                    'nip' => $validationResult['nip'] ?? null,
                    'email' => $validationResult['email'] ?? null,
                    'nama' => $validationResult['nama'] ?? null,
                    'timestamp' => now()->toDateTimeString()
                ]
            ]);

            return redirect('/login')
                ->with('warning', 'Akun Anda belum terdaftar di sistem. Silakan hubungi Administrator.');
        }

        // ✅ Login User
        Auth::login($user);
        $user->update(['last_login_at' => now()]);

        // Update role jika belum ada
        $this->updateUserRole($user->id);

        // Add log
        $this->addLog('sso_login', 'Login via SSO ESDM');

        Log::info('SSO Login Success', [
            'user_id' => $user->id,
            'nip' => $user->nip,
            'name' => $user->name
        ]);

        // ✅ Redirect to /admin
        return redirect('/admin')
            ->with('success', 'Login berhasil via SSO ESDM');
    }

    /**
     * ✅ Validate Ticket dengan CAS Server
     */
    protected function validateTicket($ticket)
    {
        try {
            $casHostname = config('cas.cas_hostname');
            $casPort = config('cas.cas_port', 443);
            $casUri = config('cas.cas_uri', '/cas');
            $casVersion = config('cas.cas_version', '3.0');

            // ✅ Service URL untuk validasi (harus sama dengan yang dikirim saat login)
            $serviceUrl = route('login.sso');

            // Pilih validation endpoint berdasarkan CAS version
            $validationEndpoint = match ($casVersion) {
                '3.0' => '/p3/serviceValidate',
                '2.0' => '/serviceValidate',
                default => '/validate'
            };

            $validationUrl = sprintf(
                'https://%s:%d%s%s',
                $casHostname,
                $casPort,
                $casUri,
                $validationEndpoint
            );

            Log::info('Validating Ticket', [
                'validation_url' => $validationUrl,
                'service_url' => $serviceUrl,
                'ticket' => $ticket
            ]);

            // ✅ Call CAS validation endpoint
            $response = Http::withOptions([
                'verify' => false, // Disable SSL verification untuk development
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
            Log::info('CAS Validation Response', ['xml' => $xmlResponse]);

            // ✅ Parse XML response
            return $this->parseValidationResponse($xmlResponse);
        } catch (\Exception $e) {
            Log::error('Ticket Validation Error', [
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
     * ✅ Parse CAS Validation XML Response
     */
    protected function parseValidationResponse($xmlResponse)
    {
        try {
            libxml_use_internal_errors(true);
            $xml = simplexml_load_string($xmlResponse);

            if ($xml === false) {
                $errors = libxml_get_errors();
                libxml_clear_errors();
                return [
                    'valid' => false,
                    'error' => 'Invalid XML: ' . json_encode($errors)
                ];
            }

            // Register namespace
            $namespaces = $xml->getNamespaces(true);
            $casNamespace = $namespaces['cas'] ?? null;

            if (!$casNamespace) {
                return [
                    'valid' => false,
                    'error' => 'CAS namespace not found'
                ];
            }

            $xml->registerXPathNamespace('cas', $casNamespace);

            // ✅ Check for authentication success
            $authSuccess = $xml->xpath('//cas:authenticationSuccess');

            if (!empty($authSuccess)) {
                $user = (string) ($xml->xpath('//cas:user')[0] ?? '');
                $attributes = [];

                // Parse attributes
                $attributesNode = $xml->xpath('//cas:attributes')[0] ?? null;
                if ($attributesNode) {
                    foreach ($attributesNode->children($casNamespace) as $attr) {
                        $attrName = $attr->getName();
                        $attributes[$attrName] = (string) $attr;
                    }
                }

                Log::info('CAS Attributes Received', [
                    'user' => $user,
                    'attributes' => $attributes
                ]);

                // ✅ PERBAIKAN: Extract NIP dengan prioritas yang benar
                $nip = $this->extractNIP($attributes, $user);
                $email = $this->extractEmail($attributes);
                $nama = $this->extractNama($attributes);

                Log::info('Extracted User Data', [
                    'nip' => $nip,
                    'email' => $email,
                    'nama' => $nama,
                    'raw_user' => $user
                ]);

                return [
                    'valid' => true,
                    'nip' => $nip,
                    'email' => $email,
                    'nama' => $nama,
                    'user' => $user,
                    'attributes' => $attributes
                ];
            }

            // ❌ Check for authentication failure
            $authFailure = $xml->xpath('//cas:authenticationFailure');
            if (!empty($authFailure)) {
                $failureCode = (string) ($authFailure[0]['code'] ?? 'UNKNOWN');
                $failureMessage = (string) $authFailure[0];

                Log::error('Ticket Invalid', [
                    'code' => $failureCode,
                    'message' => $failureMessage
                ]);

                return [
                    'valid' => false,
                    'error' => "CAS Auth Failed: [{$failureCode}] {$failureMessage}"
                ];
            }

            return [
                'valid' => false,
                'error' => 'Unknown CAS response'
            ];
        } catch (\Exception $e) {
            Log::error('XML Parsing Error', ['error' => $e->getMessage()]);
            return [
                'valid' => false,
                'error' => 'XML parsing failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * ✅ Extract NIP dengan Prioritas yang Benar
     * 
     * Prioritas:
     * 1. employeeNumber (field standar untuk NIP)
     * 2. nip
     * 3. uid (jika berupa angka)
     * 4. user (cas:user) jika berupa angka
     * 5. sn (terakhir, karena bisa jadi email)
     */
    protected function extractNIP($attributes, $user = null)
    {
        // Priority 1: employeeNumber (most reliable)
        if (!empty($attributes['employeeNumber']) && is_numeric($attributes['employeeNumber'])) {
            return $attributes['employeeNumber'];
        }

        // Priority 2: nip
        if (!empty($attributes['nip']) && is_numeric($attributes['nip'])) {
            return $attributes['nip'];
        }

        // Priority 3: uid (if numeric)
        if (!empty($attributes['uid']) && is_numeric($attributes['uid'])) {
            return $attributes['uid'];
        }

        // Priority 4: cas:user (if numeric and looks like NIP)
        if ($user && is_numeric($user) && strlen($user) >= 8) {
            return $user;
        }

        // Priority 5: Extract from email if format is nip@domain
        if (!empty($attributes['mail'])) {
            $emailParts = explode('@', $attributes['mail']);
            if (is_numeric($emailParts[0])) {
                return $emailParts[0];
            }
        }

        // Priority 6: sn (last resort, could be email)
        if (!empty($attributes['sn'])) {
            // Only use if it's numeric
            if (is_numeric($attributes['sn'])) {
                return $attributes['sn'];
            }
        }

        Log::warning('NIP not found in CAS attributes', [
            'attributes' => $attributes,
            'user' => $user
        ]);

        return null;
    }

    /**
     * ✅ Extract Email
     */
    protected function extractEmail($attributes)
    {
        return $attributes['mail']
            ?? $attributes['email']
            ?? $attributes['emailAddress']
            ?? null;
    }

    /**
     * ✅ Extract Nama
     */
    protected function extractNama($attributes)
    {
        return $attributes['cn']
            ?? $attributes['displayName']
            ?? $attributes['name']
            ?? $attributes['givenName']
            ?? null;
    }

    /**
     * ✅ Find User in Database (NO AUTO-CREATE)
     */
    protected function findUserInDatabase($validationResult)
    {
        $nip = $validationResult['nip'] ?? null;
        $email = $validationResult['email'] ?? null;

        if (!$nip) {
            Log::error('NIP not found in validation result', [
                'validation_result' => $validationResult
            ]);
            return null;
        }

        // ✅ Cari user berdasarkan NIP
        $user = User::where('nip', $nip)->first();

        // ✅ Fallback: Cari berdasarkan email jika NIP tidak ketemu
        if (!$user && $email) {
            $user = User::where('email', $email)
                ->where('type', 'internal')
                ->first();

            if ($user) {
                Log::info('User found by email, updating NIP', [
                    'user_id' => $user->id,
                    'old_nip' => $user->nip,
                    'new_nip' => $nip
                ]);

                // Update NIP jika belum ada atau berbeda
                if (empty($user->nip) || $user->nip !== $nip) {
                    $user->update(['nip' => $nip]);
                }
            }
        }

        if ($user) {
            Log::info('User Found in Database', [
                'user_id' => $user->id,
                'nip' => $nip,
                'name' => $user->name
            ]);
        } else {
            Log::warning('User Not Found - Auto-create DISABLED', [
                'nip' => $nip,
                'email' => $email,
                'nama' => $validationResult['nama'] ?? null
            ]);
        }

        return $user;
    }

    /**
     * ✅ Update user role if not assigned
     */
    protected function updateUserRole($userId)
    {
        try {
            $user = User::find($userId);

            if ($user && method_exists($user, 'roles')) {
                if ($user->roles->isEmpty()) {
                    $user->assignRole('user');
                    Log::info('User Role Assigned', ['user_id' => $userId]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Update Role Error', ['error' => $e->getMessage()]);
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
            Log::error('Add Log Error', ['error' => $e->getMessage()]);
        }
    }

    /**
     * ✅ SSO Logout - Redirect Langsung ke CAS Login Page
     */
    public function logout()
    {
        try {
            // Add log sebelum logout
            $this->addLog('sso_logout', 'Logout via SSO ESDM');

            // Logout user
            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();
            session()->forget(['cas_user', 'cas_attributes', 'pending_sso_user']);

            $casHostname = config('cas.cas_hostname');
            $casPort = config('cas.cas_port', 443);
            $casUri = config('cas.cas_uri', '/cas');

            // ✅ Service URL untuk re-login
            $serviceUrl = route('login.sso');

            // ✅ Langsung redirect ke CAS Login dengan service parameter
            $casLoginUrl = sprintf(
                'https://%s:%d%s/login?service=%s',
                $casHostname,
                $casPort,
                $casUri,
                urlencode($serviceUrl)
            );

            Log::info('SSO Logout - Redirect to CAS Login', [
                'service_url' => $serviceUrl,
                'cas_login_url' => $casLoginUrl
            ]);

            return redirect($casLoginUrl);
        } catch (\Exception $e) {
            Log::error('SSO Logout Error', ['error' => $e->getMessage()]);
            return redirect('/')->with('error', 'Gagal logout');
        }
    }
}
