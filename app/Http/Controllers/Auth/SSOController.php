<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogUser;
use App\Models\User;
use App\Services\Keycloak\KeycloakOidcClient;
use App\Services\Keycloak\OidcRedirectRequired;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Throwable;

/**
 * SSO I AM ESDM (Keycloak / OpenID Connect).
 *
 * Alur (lihat "Panduan Integrasi I AM ESDM" dari Tim IAM):
 *   1. GET  /login/sso              -> redirect ke authorization endpoint
 *   2. GET  /auth/callback          -> tukar code jadi token, login lokal
 *   3. POST /logout/sso             -> front-channel logout (sesi browser ini)
 *   4. POST /auth/backchannel-logout-> webhook dari Keycloak (sesi browser lain)
 *
 * Pemetaan sesi: klaim `sid` dari ID Token disimpan di cache sebagai
 * "keycloak_session_sid_{sid}" => session id Laravel. Itulah yang dipakai
 * back-channel logout untuk membunuh HANYA sesi browser yang bersangkutan.
 */
class SSOController extends Controller
{
    /**
     * Langkah 1 — arahkan user ke halaman login I AM ESDM.
     */
    public function login(Request $request)
    {
        if (Auth::check()) {
            return redirect()->to(static::redirectAfterLoginUrl());
        }

        if (! KeycloakOidcClient::isConfigured()) {
            Log::warning('SSO Keycloak belum dikonfigurasi (KEYCLOAK_ISSUER/CLIENT_ID/CLIENT_SECRET kosong).');

            return redirect()->route('login')
                ->with('error', 'Login SSO belum tersedia. Silakan gunakan email dan password.');
        }

        // Dipakai callback untuk mengukur jeda login -> callback (diagnosis
        // "Code not valid" karena code kedaluwarsa).
        session(['sso_started_at' => microtime(true)]);

        try {
            KeycloakOidcClient::make()->authenticate();
        } catch (OidcRedirectRequired $redirect) {
            Log::info('SSO: mengarahkan ke authorization endpoint Keycloak', [
                'redirect_uri' => KeycloakOidcClient::redirectUri(),
            ]);

            return redirect()->away($redirect->url);
        } catch (Throwable $e) {
            Log::error('SSO: gagal menginisiasi login', ['error' => $e->getMessage()]);

            return redirect()->route('login')
                ->with('error', 'Tidak dapat menghubungi server SSO ESDM. Silakan coba lagi.');
        }

        // authenticate() hanya bisa sampai sini kalau tidak melakukan redirect.
        return redirect()->route('login')->with('error', 'Gagal memulai proses login SSO.');
    }

    /**
     * Langkah 2 — callback dari Keycloak: tukar authorization code jadi token,
     * lalu buat sesi lokal.
     */
    public function callback(Request $request)
    {
        // response_mode=fragment: code/state ada di "#..." yang tidak sampai
        // ke server. Kirim halaman kecil yang memindahkannya ke query string
        // (tanpa `iss`), lalu request berikutnya diproses seperti biasa.
        if (! $request->hasAny(['code', 'error'])) {
            return response()->view('auth.sso-callback', [
                'retryUrl' => route('login.sso'),
            ])->header('Cache-Control', 'no-store');
        }

        if ($request->filled('error')) {
            Log::warning('SSO: Keycloak mengembalikan error', [
                'error' => $request->input('error'),
                'description' => $request->input('error_description'),
            ]);

            return redirect()->route('login')
                ->with('error', 'Login SSO dibatalkan atau ditolak oleh server ESDM.');
        }

        // Jumbojett menukar code ke Keycloak DULU baru mencocokkan state. URL
        // callback basi (tombol back / refresh / riwayat browser setelah
        // logout) jadi tetap dikirim ke Keycloak dan berakhir "User session
        // not found" / "Code not valid". Cocokkan state di sini supaya code
        // yang bukan milik session ini tidak pernah ditukar.
        if ($request->filled('code') && ! $this->stateMatches($request)) {
            if (Auth::check()) {
                return redirect()->to(static::redirectAfterLoginUrl());
            }

            Log::info('SSO: callback tanpa state yang cocok (URL basi), code tidak ditukar', [
                'ada_state_di_session' => filled(session('openid_connect_state')),
            ]);

            // Sengaja ke halaman login, BUKAN login.sso: kalau cookie session
            // tidak tersimpan, state tak akan pernah cocok dan redirect ke
            // login.sso berputar tanpa henti.
            return redirect()->route('login')
                ->with('warning', 'Sesi login SSO sudah kedaluwarsa. Silakan klik Login SSO lagi.');
        }

        $oidc = KeycloakOidcClient::make();
        $startedAt = session()->pull('sso_started_at');
        $exchangeStart = microtime(true);

        try {
            $oidc->authenticate();
        } catch (OidcRedirectRequired) {
            // Tidak ada `code` di request — kembalikan ke titik awal, jangan
            // ikut redirect di sini supaya tidak terjadi loop diam-diam.
            return redirect()->route('login.sso');
        } catch (Throwable $e) {
            $context = [
                'error' => $e->getMessage(),
                'last_response' => $oidc->lastResponseSummary(),
                'detik_sejak_login_sso' => $startedAt ? round($exchangeStart - $startedAt, 2) : null,
                'detik_tukar_code' => round(microtime(true) - $exchangeStart, 2),
            ];

            // "Code not valid" (invalid_grant): code sudah terpakai/kedaluwarsa.
            // Sesi Keycloak user biasanya masih hidup, jadi mengulang alur login
            // sekali akan langsung menghasilkan code baru tanpa isi form lagi.
            // Flag sesi mencegah loop kalau kegagalannya menetap.
            if (str_contains($e->getMessage(), 'Code not valid') && ! session()->pull('sso_code_retried')) {
                Log::warning('SSO: code ditolak, mengulang login sekali', $context);
                session(['sso_code_retried' => true]);

                return redirect()->route('login.sso');
            }

            session()->forget('sso_code_retried');
            Log::error('SSO: autentikasi gagal', $context);

            return redirect()->route('login')->with('error', 'Gagal autentikasi SSO.');
        }

        session()->forget('sso_code_retried');

        try {
            $userInfo = $oidc->requestUserInfo();
            $idTokenPayload = $oidc->getIdTokenPayload();
        } catch (Throwable $e) {
            Log::error('SSO: gagal mengambil profil pengguna', [
                'error' => $e->getMessage(),
                'last_response' => $oidc->lastResponseSummary(),
            ]);

            return redirect()->route('login')->with('error', 'Gagal mengambil data pengguna dari SSO.');
        }

        $profile = $this->normalizeProfile($userInfo, $idTokenPayload);
        $keycloakSid = $idTokenPayload->sid ?? null;

        Log::info('SSO: token valid', [
            'sub' => $profile['keycloak_id'],
            'username' => $profile['username'],
            'nip' => $profile['nip'],
            'sid' => $keycloakSid,
        ]);

        $user = $this->findUser($profile);

        if (! $user) {
            Log::warning('SSO: akun belum terdaftar di KaGeo', [
                'sub' => $profile['keycloak_id'],
                'nip' => $profile['nip'],
                'email' => $profile['email'],
            ]);

            session(['pending_sso_user' => $profile + ['timestamp' => now()->toDateTimeString()]]);

            return redirect()->route('login')
                ->with('warning', 'Akun Anda belum terdaftar di sistem. Silakan hubungi Administrator.');
        }

        $this->syncUser($user, $profile);

        Auth::login($user);
        $request->session()->regenerate();

        // Penanda: sesi ini lahir dari SSO, jadi logout-nya harus lewat
        // Keycloak. Login email/password TIDAK men-set flag ini.
        session(['login_via_sso' => true]);

        $this->rememberSession($keycloakSid, $oidc);

        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        $this->ensureRole($user);
        $this->addLog('sso_login', 'Login via SSO I AM ESDM');

        Log::info('SSO: login berhasil', [
            'user_id' => $user->id,
            'nip' => $user->nip,
            'sid' => $keycloakSid,
            'session_id' => session()->getId(),
        ]);

        return redirect()->to(static::redirectAfterLoginUrl())
            ->with('success', 'Login berhasil via SSO I AM ESDM');
    }

    /**
     * Langkah 3 — front-channel logout: hancurkan sesi lokal browser ini,
     * lalu minta Keycloak menutup global session-nya.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        $viaSso = (bool) $request->session()->get('login_via_sso');
        $isAdminOrSimilar = $user && ! $user->hasAnyRole(['Pengunjung', 'Peminjam']);

        if ($user) {
            $this->addLog('logout', "User {$user->name} logout (type: {$user->type})");
        }

        $logoutUrl = self::terminateSession($request, $viaSso, $isAdminOrSimilar);

        return redirect()->away($logoutUrl);
    }

    /**
     * Langkah 4 — webhook back-channel logout dari Keycloak (server-to-server,
     * tanpa cookie & tanpa token CSRF).
     */
    public function backchannelLogout(Request $request): JsonResponse
    {
        Log::info('=== BACK-CHANNEL LOGOUT DITRIGGER ===');

        if (! $request->filled('logout_token')) {
            return response()->json(['error' => 'Token missing'], 400);
        }

        try {
            $oidc = KeycloakOidcClient::make();

            if (! $oidc->verifyLogoutToken()) {
                Log::warning('BACK-CHANNEL: verifikasi logout token gagal.');

                return response()->json(['error' => 'Invalid logout token'], 400);
            }

            // Bukan getSidFromBackChannel(): getter itu bertipe string dan
            // melempar TypeError bila logout token hanya membawa `sub`.
            $keycloakSid = $oidc->getVerifiedClaims('sid');

            if (is_string($keycloakSid) && $keycloakSid !== '') {
                self::destroyMappedSession($keycloakSid);
            } else {
                Log::warning('BACK-CHANNEL: logout token tanpa sid, tidak ada sesi lokal yang dihancurkan.', [
                    'sub' => $oidc->getVerifiedClaims('sub'),
                ]);
            }

            return response()->json(['status' => 'success'], 200);
        } catch (Throwable $e) {
            Log::error('BACK-CHANNEL: error verifikasi token', ['error' => $e->getMessage()]);

            return response()->json(['error' => 'Unauthorized token verification'], 400);
        }
    }

    /**
     * URL tujuan setelah login SSO.
     *
     * url() sudah menambahkan APP_BASE_PATH lewat URL::forceRootUrl
     * (ForceBasePath), jadi kalau KEYCLOAK_REDIRECT_AFTER_LOGIN ditulis
     * lengkap dengan prefix ("/kageo/admin") hasilnya dobel
     * "/kageo/kageo/admin". Prefix itu dibuang dulu di sini, sehingga
     * "/admin" maupun "/kageo/admin" sama-sama mendarat di /kageo/admin.
     * URL absolut (https://...) dipakai apa adanya.
     */
    public static function redirectAfterLoginUrl(): string
    {
        $target = trim((string) config('keycloak.redirect_after_login')) ?: '/admin';

        if (filter_var($target, FILTER_VALIDATE_URL)) {
            return $target;
        }

        $target = '/'.ltrim($target, '/');
        $basePath = (string) config('app.base_path', '');

        if ($basePath !== '' && ($target === $basePath || str_starts_with($target, $basePath.'/'))) {
            $target = substr($target, strlen($basePath)) ?: '/';
        }

        return url($target);
    }

    /**
     * Hancurkan sesi lokal + petakannya, lalu kembalikan URL tujuan redirect.
     *
     * Dipakai bersama oleh controller ini, FilamentSSOLogout, dan Navbar
     * supaya perilaku logout konsisten di semua titik keluar aplikasi.
     */
    public static function terminateSession(Request $request, bool $viaSso, bool $isAdminOrSimilar): string
    {
        $keycloakSid = $request->session()->get('keycloak_session_sid');
        $idToken = $request->session()->get('keycloak_id_token');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($keycloakSid) {
            Cache::forget(config('keycloak.session_map_prefix').$keycloakSid);
        }

        if ($viaSso && KeycloakOidcClient::isConfigured()) {
            $url = KeycloakOidcClient::make()->endSessionUrl($idToken);

            Log::info('SSO: front-channel logout ke Keycloak', ['sid' => $keycloakSid]);

            return $url;
        }

        return $isAdminOrSimilar
            ? route('filament.admin.auth.login')
            : route('login');
    }

    /**
     * Bunuh sesi Laravel yang terpetakan ke sebuah SID Keycloak.
     */
    public static function destroyMappedSession(string $keycloakSid): void
    {
        $cacheKey = config('keycloak.session_map_prefix').$keycloakSid;
        $localSessionId = Cache::get($cacheKey);

        if (! $localSessionId) {
            Log::info("BACK-CHANNEL: sesi lokal untuk SID {$keycloakSid} tidak ditemukan.");

            return;
        }

        Session::getHandler()->destroy($localSessionId);
        Cache::forget($cacheKey);

        Log::info("SUKSES BACK-CHANNEL: Sesi lokal {$localSessionId} (SID: {$keycloakSid}) dihancurkan.");
    }

    /**
     * Apakah `state` di callback sama dengan yang disimpan saat login dimulai?
     * Key-nya mengikuti Jumbojett (lihat KeycloakOidcClient::setSessionKey).
     */
    protected function stateMatches(Request $request): bool
    {
        $expected = session('openid_connect_state');
        $given = $request->query('state');

        return is_string($expected) && $expected !== ''
            && is_string($given) && hash_equals($expected, $given);
    }

    /**
     * Simpan pemetaan SID -> session id Laravel + refresh token untuk
     * dipakai CheckKeycloakSession dan back-channel logout.
     */
    protected function rememberSession(?string $keycloakSid, KeycloakOidcClient $oidc): void
    {
        if ($keycloakSid) {
            Cache::put(
                config('keycloak.session_map_prefix').$keycloakSid,
                session()->getId(),
                now()->addMinutes((int) config('session.lifetime'))
            );

            session(['keycloak_session_sid' => $keycloakSid]);
        }

        if ($idToken = $oidc->getIdToken()) {
            // Dipakai sebagai id_token_hint saat front-channel logout.
            session(['keycloak_id_token' => $idToken]);
        }

        if ($refreshToken = $oidc->getRefreshToken()) {
            session([
                'keycloak_refresh_token' => $refreshToken,
                'last_session_check' => now()->timestamp,
            ]);
        }
    }

    /**
     * Ratakan klaim OIDC + atribut kustom ESDM jadi array datar.
     */
    protected function normalizeProfile(object $userInfo, object $idTokenPayload): array
    {
        $claim = static fn (string $key) => $userInfo->{$key} ?? $idTokenPayload->{$key} ?? null;

        $username = $claim('preferred_username');
        $email = $claim('email') ?: (filter_var($username, FILTER_VALIDATE_EMAIL) ? $username : null);

        return [
            'keycloak_id' => $claim('sub'),
            'username' => $username,
            'email' => $email,
            'name' => $claim('nama_full') ?: $claim('name') ?: $username,
            'nip' => $this->normalizeNip($claim('nip')),
            'nik' => $claim('nik'),
            'jabatan' => $claim('jabatan'),
            'golongan' => $claim('golongan'),
            'es_1' => $claim('es_1'),
            'es_2' => $claim('es_2'),
            'org_id' => $claim('org_id'),
            'kode_org' => $claim('kode_org'),
        ];
    }

    /**
     * NIP di kolom users dibatasi 18 karakter dan selalu numerik.
     */
    protected function normalizeNip($nip): ?string
    {
        $nip = preg_replace('/\D/', '', (string) $nip);

        return $nip !== '' ? substr($nip, 0, 18) : null;
    }

    /**
     * Cari user yang SUDAH terdaftar. Auto-create sengaja tidak dilakukan:
     * hak akses KaGeo diberikan manual oleh Administrator.
     */
    protected function findUser(array $profile): ?User
    {
        if ($profile['keycloak_id'] && $user = User::where('keycloak_id', $profile['keycloak_id'])->first()) {
            return $user;
        }

        if ($profile['nip'] && $user = User::where('nip', $profile['nip'])->first()) {
            return $user;
        }

        foreach (array_filter([$profile['email'], $profile['username']]) as $email) {
            $user = User::where('email', $email)->where('type', 'internal')->first();

            if ($user) {
                return $user;
            }
        }

        return null;
    }

    /**
     * Selaraskan data user lokal dengan klaim terbaru dari IAM.
     */
    protected function syncUser(User $user, array $profile): void
    {
        $updates = [];

        if ($profile['keycloak_id'] && $user->keycloak_id !== $profile['keycloak_id']) {
            $updates['keycloak_id'] = $profile['keycloak_id'];
        }

        if ($profile['nip'] && empty($user->nip)) {
            $updates['nip'] = $profile['nip'];
        }

        if ($user->type !== 'internal') {
            $updates['type'] = 'internal';
        }

        if ($updates) {
            $user->forceFill($updates)->saveQuietly();
        }
    }

    protected function ensureRole(User $user): void
    {
        try {
            if ($user->roles()->exists()) {
                return;
            }

            $user->assignRole('user');
            Log::info('SSO: role default diberikan', ['user_id' => $user->id]);
        } catch (Throwable $e) {
            Log::error('SSO: gagal memberi role default', ['error' => $e->getMessage()]);
        }
    }

    protected function addLog(string $action, string $description = ''): void
    {
        try {
            if (! class_exists(LogUser::class)) {
                Log::info('User Activity', ['user_id' => auth()->id(), 'action' => $action, 'description' => $description]);

                return;
            }

            LogUser::create([
                'user_id' => auth()->id(),
                'type' => 'auth',
                'action' => $action,
                'description' => $description,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (Throwable $e) {
            Log::error('SSO: gagal menulis log aktivitas', ['error' => $e->getMessage()]);
        }
    }
}
