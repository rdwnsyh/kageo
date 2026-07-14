<?php
// filepath: d:\laragon\www\kageo\app\Http\Controllers\Auth\SSOController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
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

        // ✅ Service URL = route login.sso (absolut, single-prefix, ikut skema+host request).
        // JANGAN pakai secure_url(route(...,false)): route(...,false) sudah menghasilkan
        // "/kageo/login/sso" (prefix dari forceRootUrl), lalu secure_url menambah root
        // "/kageo" LAGI -> dobel "/kageo/kageo/login/sso" + dipaksa https.
        $serviceUrl = route('login.sso');

        // Build CAS Login URL (service TIDAK di-encode, sesuai permintaan).
        $casLoginUrl = sprintf(
            'https://%s:%d%s/login?service=%s',
            $casHostname,
            $casPort,
            $casUri,
            $serviceUrl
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

        // Tandai sesi ini sebagai hasil login SSO. Dipakai FilamentSSOLogout untuk
        // memutuskan apakah logout perlu diarahkan ke CAS Single Logout. Login via
        // username/password TIDAK men-set flag ini, sehingga logout-nya normal
        // (tidak dilempar ke SSO) — walau user bertipe 'internal'.
        session(['login_via_sso' => true]);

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
     * ✅ Validate Ticket dengan CAS Server - UPDATED dengan Ticket Invalidation
     */
    protected function validateTicket($ticket)
    {
        try {
            // ✅ Check if ticket was already used
            $cacheKey = 'cas_ticket_' . $ticket;

            if (Cache::has($cacheKey)) {
                Log::warning('Ticket Already Used', ['ticket' => $ticket]);
                return [
                    'valid' => false,
                    'error' => 'Ticket sudah digunakan. Silakan login ulang.'
                ];
            }

            // Mark ticket as used (TTL 60 seconds)
            Cache::put($cacheKey, true, 60);

            $casHostname = config('cas.cas_hostname');
            $casPort = config('cas.cas_port', 443);
            $casUri = config('cas.cas_uri', '/cas');
            $casVersion = config('cas.cas_version', '3.0');

            // ✅ Service URL untuk validasi (HARUS identik dengan yang dikirim saat login).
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
            $httpOptions = config('app.env') === 'production'
                ? [] // Enable SSL verification in production
                : ['verify' => false]; // Only disable in development

            $response = Http::withOptions($httpOptions)
                ->timeout(10)
                ->get($validationUrl, [
                    'service' => $serviceUrl,
                    'ticket' => $ticket,
                ]);

            if (!$response->successful()) {
                // ✅ Clear ticket from cache jika validation gagal
                Cache::forget($cacheKey);

                return [
                    'valid' => false,
                    'error' => 'HTTP error: ' . $response->status()
                ];
            }

            $xmlResponse = $response->body();
            Log::info('CAS Validation Response', ['xml' => $xmlResponse]);

            // ✅ Parse XML response
            $result = $this->parseValidationResponse($xmlResponse);

            // ✅ Jika validation gagal, clear ticket cache
            if (!$result['valid']) {
                Cache::forget($cacheKey);
            }

            return $result;
        } catch (\Exception $e) {
            Log::error('Ticket Validation Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // ✅ Clear ticket cache on error
            if (isset($cacheKey)) {
                Cache::forget($cacheKey);
            }

            return [
                'valid' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * ✅ Parse CAS Validation XML Response - FIXED VERSION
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

            // ✅ LOG: Raw XML untuk debugging
            Log::info('Raw XML Response', ['xml' => $xmlResponse]);

            // Get all namespaces
            $namespaces = $xml->getNamespaces(true);
            Log::info('XML Namespaces', ['namespaces' => $namespaces]);

            $casNamespace = $namespaces['cas'] ?? null;

            if (!$casNamespace) {
                Log::warning('CAS namespace not found, trying fallback');
                return $this->parseValidationResponseFallback($xmlResponse);
            }

            $xml->registerXPathNamespace('cas', $casNamespace);

            // ✅ Check for authentication success
            $authSuccess = $xml->xpath('//cas:authenticationSuccess');

            if (!empty($authSuccess)) {
                // Extract user (cas:user)
                $userNode = $xml->xpath('//cas:user');
                $user = (string) ($userNode[0] ?? '');

                Log::info('CAS User Found', ['user' => $user]);

                // ✅ PERBAIKAN: Parse attributes dengan 3 metode berbeda
                $attributes = [];

                // Method 1: XPath ke cas:attributes lalu loop children dengan namespace
                $attributesNodes = $xml->xpath('//cas:attributes');

                if (!empty($attributesNodes)) {
                    $attributesNode = $attributesNodes[0];

                    // Loop children dalam CAS namespace
                    foreach ($attributesNode->children($casNamespace) as $attr) {
                        $attrName = $attr->getName();
                        $attrValue = (string) $attr;
                        $attributes[$attrName] = $attrValue;

                        Log::info('Attribute Found (Method 1)', [
                            'name' => $attrName,
                            'value' => $attrValue
                        ]);
                    }
                }

                // Method 2: Jika Method 1 gagal, parse langsung dari authenticationSuccess
                if (empty($attributes)) {
                    Log::warning('Method 1 failed, trying Method 2');

                    // Loop semua children dari authenticationSuccess
                    foreach ($authSuccess[0]->children($casNamespace) as $child) {
                        $childName = $child->getName();

                        // Skip 'user' node
                        if ($childName === 'user') {
                            continue;
                        }

                        // Jika ini node 'attributes'
                        if ($childName === 'attributes') {
                            // Loop children dari attributes node
                            foreach ($child->children($casNamespace) as $attr) {
                                $attrName = $attr->getName();
                                $attrValue = (string) $attr;
                                $attributes[$attrName] = $attrValue;

                                Log::info('Attribute Found (Method 2)', [
                                    'name' => $attrName,
                                    'value' => $attrValue
                                ]);
                            }
                        }
                    }
                }

                // Method 3: Fallback tanpa namespace (paling agresif)
                if (empty($attributes)) {
                    Log::warning('Method 2 failed, trying Method 3 (no namespace)');

                    // Parse semua node yang ada di dalam attributes tanpa peduli namespace
                    $allAttributes = $xml->xpath('//*[local-name()="attributes"]/*');

                    if ($allAttributes) {
                        foreach ($allAttributes as $attr) {
                            $attrName = $attr->getName();
                            $attrValue = (string) $attr;
                            $attributes[$attrName] = $attrValue;

                            Log::info('Attribute Found (Method 3)', [
                                'name' => $attrName,
                                'value' => $attrValue
                            ]);
                        }
                    }
                }

                Log::info('Final Parsed Attributes', ['attributes' => $attributes]);

                // ✅ Extract data dengan prioritas yang benar
                $nip = $this->extractNIP($attributes, $user);
                $email = $this->extractEmail($attributes);
                $nama = $this->extractNama($attributes);

                Log::info('Extracted User Data', [
                    'nip' => $nip,
                    'email' => $email,
                    'nama' => $nama,
                    'user' => $user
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
            Log::error('XML Parsing Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return [
                'valid' => false,
                'error' => 'XML parsing failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * ✅ Fallback parsing tanpa namespace
     */
    protected function parseValidationResponseFallback($xmlResponse)
    {
        try {
            Log::info('Using Fallback XML Parsing');

            $xml = simplexml_load_string($xmlResponse);

            // Parse tanpa namespace menggunakan local-name()
            $authSuccess = $xml->xpath('//*[local-name()="authenticationSuccess"]');

            if (!empty($authSuccess)) {
                // Extract user
                $userNodes = $xml->xpath('//*[local-name()="user"]');
                $user = (string) ($userNodes[0] ?? '');

                Log::info('User found (fallback)', ['user' => $user]);

                // Extract semua attributes
                $attributes = [];
                $attributeNodes = $xml->xpath('//*[local-name()="attributes"]/*');

                if ($attributeNodes) {
                    foreach ($attributeNodes as $node) {
                        $nodeName = $node->getName();
                        $nodeValue = trim((string) $node);

                        $attributes[$nodeName] = $nodeValue;

                        Log::info('Attribute found (fallback)', [
                            'name' => $nodeName,
                            'value' => $nodeValue
                        ]);
                    }
                }

                $nip = $this->extractNIP($attributes, $user);
                $email = $this->extractEmail($attributes);
                $nama = $this->extractNama($attributes);

                return [
                    'valid' => true,
                    'nip' => $nip,
                    'email' => $email,
                    'nama' => $nama,
                    'user' => $user,
                    'attributes' => $attributes
                ];
            }

            return [
                'valid' => false,
                'error' => 'Authentication failed (fallback)'
            ];
        } catch (\Exception $e) {
            Log::error('Fallback parsing failed', ['error' => $e->getMessage()]);
            return [
                'valid' => false,
                'error' => 'Fallback parsing failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * ✅ Extract NIP - UPDATED berdasarkan XML response Anda
     */
    protected function extractNIP($attributes, $user = null)
    {
        // Berdasarkan XML log Anda, NIP ada di field 'sn'
        // <cas:sn>199312202019022004</cas:sn>

        // Priority 1: sn (paling umum untuk NIP di ESDM CAS)
        if (!empty($attributes['sn']) && is_numeric($attributes['sn'])) {
            Log::info('NIP found in sn', ['nip' => $attributes['sn']]);
            return $attributes['sn'];
        }

        // Priority 2: description (format: "NIP - Unit")
        if (!empty($attributes['description'])) {
            // Format: "199312202019022004 - Pusdatin"
            $parts = explode(' ', trim($attributes['description']));
            if (!empty($parts[0]) && is_numeric($parts[0]) && strlen($parts[0]) >= 18) {
                Log::info('NIP found in description', ['nip' => $parts[0]]);
                return $parts[0];
            }
        }

        // Priority 3: employeeNumber
        if (!empty($attributes['employeeNumber']) && is_numeric($attributes['employeeNumber'])) {
            return $attributes['employeeNumber'];
        }

        // Priority 4: nip
        if (!empty($attributes['nip']) && is_numeric($attributes['nip'])) {
            return $attributes['nip'];
        }

        // Priority 5: uid (if numeric)
        if (!empty($attributes['uid']) && is_numeric($attributes['uid'])) {
            return $attributes['uid'];
        }

        // Priority 6: cas:user (if numeric and looks like NIP - 18 digits)
        if ($user && is_numeric($user) && strlen($user) >= 18) {
            Log::info('NIP found in cas:user', ['nip' => $user]);
            return $user;
        }

        // Priority 7: Extract from mail if format NIP@domain
        if (!empty($attributes['mail'])) {
            $emailParts = explode('@', $attributes['mail']);
            if (is_numeric($emailParts[0]) && strlen($emailParts[0]) >= 18) {
                Log::info('NIP extracted from mail', ['nip' => $emailParts[0]]);
                return $emailParts[0];
            }
        }

        Log::warning('NIP not found in any field', [
            'attributes' => $attributes,
            'user' => $user
        ]);

        return null;
    }

    /**
     * ✅ Extract Email - UPDATED
     */
    protected function extractEmail($attributes)
    {
        // Priority order berdasarkan XML Anda
        return $attributes['mail']
            ?? $attributes['zimbraMailDeliveryAddress']
            ?? $attributes['email']
            ?? $attributes['emailAddress']
            ?? null;
    }

    /**
     * ✅ Extract Nama - UPDATED
     */
    protected function extractNama($attributes)
    {
        // Priority: displayName > cn > name > givenName
        return $attributes['displayName']
            ?? $attributes['cn']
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
     * ✅ SSO Logout - Conditional berdasarkan User Type
     * 
     * User Internal → Single Logout dari CAS (ngembangin/auth.esdm.go.id)
     * User Eksternal → Regular Logout → Redirect ke /login
     */
    public function logout()
    {
        try {
            // Get user sebelum logout
            $user = Auth::user();
            $userType = $user ? $user->type : null;
            $userName = $user ? $user->name : 'Unknown';
            $userId = $user ? $user->id : null;
            $isAdminOrSimilar = $user && !$user->hasAnyRole(['Pengunjung', 'Peminjam']);

            Log::info('Logout Initiated', [
                'user_id' => $userId,
                'user_name' => $userName,
                'user_type' => $userType
            ]);

            // Add log sebelum logout
            $this->addLog('logout', "User {$userName} logged out (type: {$userType})");

            // Logout user dari aplikasi
            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();
            session()->forget(['cas_user', 'cas_attributes', 'pending_sso_user']);

            // ✅ Clear cache ticket jika ada
            $this->clearCASTicketCache();

            // ✅ Conditional Redirect berdasarkan user type
            if ($userType === 'internal') {
                return $this->logoutInternalUser($isAdminOrSimilar);
            } else {
                return $this->logoutExternalUser($isAdminOrSimilar);
            }
        } catch (\Exception $e) {
            Log::error('Logout Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Fallback ke login page KaGeo
            return redirect('/login')->with('error', 'Gagal logout');
        }
    }

    /**
     * ✅ Logout Internal User (Pegawai ESDM via SSO)
     * 
     * Flow (Development - ngembangin.esdm.go.id):
     * 1. Session KaGeo sudah dihapus
     * 2. Redirect ke: https://ngembangin.esdm.go.id:443/cas/logout
     * 3. CAS Server hapus session SSO & tiket
     * 4. CAS Redirect ke: https://ngembangin.esdm.go.id:443/cas/login?service=...
     * 
     * Flow (Production - auth.esdm.go.id):
     * 1. Session KaGeo sudah dihapus
     * 2. Redirect ke: https://auth.esdm.go.id:443/cas/logout
     * 3. CAS Server hapus session SSO & tiket
     * 4. CAS Redirect ke: https://auth.esdm.go.id:443/cas/login?service=...
     */
    protected function logoutInternalUser($isAdminOrSimilar = false)
    {
        // Skip CAS redirect on local development
        if (config('app.env') === 'local') {
            Log::info('Local environment detected, skipping CAS logout redirect.');
            if ($isAdminOrSimilar) {
                return redirect()->route('filament.admin.auth.login')->with('status', 'Anda telah berhasil logout');
            }
            return redirect('/login')->with('status', 'Anda telah berhasil logout');
        }

        // ✅ CAS Server SAMA dengan environment
        $casHostname = config('cas.cas_hostname'); // ngembangin.esdm.go.id (dev) / auth.esdm.go.id (prod)
        $casPort = config('cas.cas_port', 443);
        $casUri = config('cas.cas_uri', '/cas');

        // ✅ Service URL untuk redirect setelah logout
        // Akan redirect ke CAS Login dengan parameter service
        $serviceUrl = $isAdminOrSimilar
            ? route('filament.admin.auth.login')
            : route('login.sso');

        // ✅ Build CAS Logout URL (service single-prefix, TIDAK di-encode).
        $casLogoutUrl = sprintf(
            'https://%s:%d%s/logout?service=%s',
            $casHostname,
            $casPort,
            $casUri,
            $serviceUrl
        );

        Log::info('Internal User Logout - Single Logout from CAS', [
            'environment' => config('app.env'),
            'cas_server' => "{$casHostname}:{$casPort}",
            'cas_logout_url' => $casLogoutUrl,
            'service_url' => $serviceUrl,
            'flow' => [
                '1. KaGeo logout (session cleared)',
                "2. Redirect to CAS logout: {$casHostname}/cas/logout",
                '3. CAS server clears SSO session & ticket',
                "4. CAS redirects to: {$casHostname}/cas/login?service=..."
            ]
        ]);

        return redirect($casLogoutUrl);
    }

    /**
     * ✅ Logout External User
     * 
     * Flow:
     * 1. Session KaGeo sudah dihapus
     * 2. Redirect ke KaGeo Login page
     */
    protected function logoutExternalUser($isAdminOrSimilar = false)
    {
        $loginUrl = $isAdminOrSimilar 
            ? route('filament.admin.auth.login') 
            : config('cas.app_login_url', url('/login'));

        Log::info('External User Logout - Redirect to KaGeo Login', [
            'redirect_url' => $loginUrl
        ]);

        return redirect($loginUrl)->with('status', 'Anda telah berhasil logout');
    }

    /**
     * ✅ Clear CAS Ticket Cache
     */
    protected function clearCASTicketCache()
    {
        try {
            // Clear semua cache yang berhubungan dengan CAS ticket
            $cacheKeys = [
                'cas_ticket_*',
                'sipeg_user_menu_*'
            ];

            foreach ($cacheKeys as $pattern) {
                Cache::flush(); // Simple flush, atau gunakan pattern matching jika tersedia
            }

            Log::info('CAS Ticket Cache Cleared');
        } catch (\Exception $e) {
            Log::error('Error clearing CAS ticket cache', [
                'error' => $e->getMessage()
            ]);
        }
    }
}
