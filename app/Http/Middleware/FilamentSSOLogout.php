<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class FilamentSSOLogout
{
    /**
     * ✅ Handle Filament logout untuk SSO users
     * 
     * Intercept logout dari Filament Admin Panel untuk user internal
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if this is logout request dari Filament
        if ($request->is('admin/logout') && $request->isMethod('post')) {
            $user = Auth::user();

            Log::info('Filament Logout Request Detected', [
                'user_id' => $user ? $user->id : null,
                'user_type' => $user ? $user->type : null,
                'path' => $request->path(),
                'method' => $request->method()
            ]);

            // ✅ Hanya sesi yang benar-benar login via SSO yang di-Single-Logout ke CAS.
            //    Penanda 'login_via_sso' di-set SSOController saat Auth::login SSO.
            //    User yang login via username/password (walau bertipe 'internal')
            //    TIDAK punya flag ini → jatuh ke logout normal Filament (tanpa SSO).
            if ($user && $request->session()->get('login_via_sso')) {
                $userName = $user->name;
                $userId = $user->id;
                $isAdminOrSimilar = !$user->hasAnyRole(['Pengunjung', 'Peminjam']);

                // Logout dari aplikasi
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $request->session()->forget(['cas_user', 'cas_attributes', 'pending_sso_user']);

                // ✅ Clear cache ticket
                Cache::flush();

                Log::info('Internal User Logout from Filament Admin', [
                    'user_id' => $userId,
                    'user_name' => $userName
                ]);

                // ✅ Skip CAS redirect on local development
                if (config('app.env') === 'local') {
                    Log::info('Local environment detected, skipping CAS logout redirect.');
                    if ($isAdminOrSimilar) {
                        return redirect()->route('filament.admin.auth.login')->with('success', 'Logout successful');
                    }
                    return redirect()->route('login')->with('success', 'Logout successful');
                }

                // ✅ Build CAS Logout URL (ke server yang SAMA dengan environment)
                $casHostname = config('cas.cas_hostname'); // ngembangin/auth.esdm.go.id
                $casPort = config('cas.cas_port', 443);
                $casUri = config('cas.cas_uri', '/cas');
                
                $serviceUrl = $isAdminOrSimilar 
                    ? route('filament.admin.auth.login') 
                    : route('login.sso');

                $casLogoutUrl = sprintf(
                    'https://%s:%d%s/logout?service=%s',
                    $casHostname,
                    $casPort,
                    $casUri,
                    urlencode($serviceUrl)
                );

                Log::info('Redirecting to CAS Logout (Same Environment)', [
                    'environment' => config('app.env'),
                    'cas_server' => "{$casHostname}:{$casPort}",
                    'cas_logout_url' => $casLogoutUrl
                ]);

                return redirect($casLogoutUrl);
            }

            // ✅ Login via username/password (bukan SSO): logout biasa, lalu arahkan
            //    ke halaman login FRONTEND. Kalau dibiarkan jatuh ke logout default
            //    Filament, dia redirect ke /admin/login yang di produksi MEMAKSA SSO
            //    (Login::mount) — padahal user ini tidak login via SSO.
            if ($user) {
                Log::info('Non-SSO Logout from Filament', [
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'user_type' => $user->type,
                ]);

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('success', 'Logout berhasil');
            }
        }

        return $next($request);
    }
}
