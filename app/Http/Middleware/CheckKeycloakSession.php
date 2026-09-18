<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\SSOController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Active Session Checking (Fase 3 panduan I AM ESDM).
 *
 * Setiap interaksi UI, kalau sesi sudah menganggur melewati
 * KEYCLOAK_SESSION_CHECK_INTERVAL, aplikasi menukar refresh_token ke Keycloak.
 * Efeknya dua arah:
 *   - timer "SSO Session Idle" di Keycloak ikut ter-reset (sesi tidak putus
 *     mendadak saat user masih aktif di aplikasi ini);
 *   - kalau refresh_token sudah ditolak (sesi pusat mati), sesi lokal ikut
 *     dibersihkan alih-alih menjadi orphaned session.
 *
 * Sesi non-SSO (login email/password) dilewati begitu saja.
 */
class CheckKeycloakSession
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check() || ! $request->session()->has('keycloak_refresh_token')) {
            return $next($request);
        }

        $interval = (int) config('keycloak.session_check_interval', 5400);
        $lastCheck = (int) $request->session()->get('last_session_check', 0);

        if ((now()->timestamp - $lastCheck) <= $interval) {
            return $next($request);
        }

        // Tandai duluan supaya request paralel (Livewire polling, dsb.) tidak
        // ikut menembak endpoint token secara berbarengan.
        $request->session()->put('last_session_check', now()->timestamp);

        $response = $this->refreshTokens($request);

        if ($response === null) {
            return $next($request);
        }

        return $response;
    }

    /**
     * @return Response|null Response redirect kalau sesi pusat sudah berakhir.
     */
    protected function refreshTokens(Request $request): ?Response
    {
        $issuer = rtrim((string) config('keycloak.issuer'), '/');

        try {
            $response = Http::asForm()
                ->withOptions(['verify' => (bool) config('keycloak.verify_ssl', true)])
                ->timeout((int) config('keycloak.timeout', 15))
                ->post($issuer.'/protocol/openid-connect/token', [
                    'grant_type' => 'refresh_token',
                    'client_id' => config('keycloak.client_id'),
                    'client_secret' => config('keycloak.client_secret'),
                    'refresh_token' => $request->session()->get('keycloak_refresh_token'),
                ]);
        } catch (\Throwable $e) {
            // Gangguan jaringan bukan bukti sesi pusat mati — jangan tendang
            // user keluar, cukup coba lagi pada interval berikutnya.
            Log::warning('SSO: gagal menghubungi endpoint token Keycloak', ['error' => $e->getMessage()]);

            return null;
        }

        if ($response->successful()) {
            $request->session()->put('keycloak_refresh_token', $response->json('refresh_token'));

            if ($idToken = $response->json('id_token')) {
                $request->session()->put('keycloak_id_token', $idToken);
            }

            return null;
        }

        // Hanya invalid_grant (refresh token/sesi pusat sudah mati) yang jadi
        // alasan logout. 5xx Keycloak atau HTML 403 dari WAF ESDM bukan bukti
        // sesi pusat berakhir — perlakukan seperti gangguan jaringan.
        if ($response->json('error') !== 'invalid_grant') {
            Log::warning('SSO: refresh token gagal tanpa invalid_grant, sesi lokal dipertahankan', [
                'user_id' => Auth::id(),
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 300),
            ]);

            return null;
        }

        Log::info('SSO: refresh token ditolak Keycloak, membersihkan sesi lokal', [
            'user_id' => Auth::id(),
            'status' => $response->status(),
        ]);

        $user = Auth::user();
        $isAdminOrSimilar = $user && ! $user->hasAnyRole(['Pengunjung', 'Peminjam']);

        // Sesi pusat sudah mati: bersihkan sesi lokal TANPA memanggil ulang
        // endpoint logout Keycloak (percuma, global session sudah tidak ada).
        $redirectTo = SSOController::terminateSession($request, false, $isAdminOrSimilar);

        return redirect()->to($redirectTo)
            ->with('error', 'Sesi pusat Anda telah berakhir. Silakan login kembali.');
    }
}
