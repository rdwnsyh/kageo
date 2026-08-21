<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\SSOController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Intercept tombol logout panel admin Filament.
 *
 * Sesi yang lahir dari SSO ditandai 'login_via_sso' oleh SSOController; hanya
 * sesi itu yang diarahkan ke end-session endpoint Keycloak. User yang login
 * pakai email/password (walau bertipe 'internal') tetap logout biasa —
 * kalau dibiarkan jatuh ke logout default Filament, dia mendarat di
 * /admin/login yang di production justru memaksa SSO.
 */
class FilamentSSOLogout
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isFilamentLogout($request)) {
            return $next($request);
        }

        $user = Auth::user();

        if (! $user) {
            return $next($request);
        }

        $viaSso = (bool) $request->session()->get('login_via_sso');
        $isAdminOrSimilar = ! $user->hasAnyRole(['Pengunjung', 'Peminjam']);

        Log::info('Logout dari panel admin Filament', [
            'user_id' => $user->id,
            'user_type' => $user->type,
            'via_sso' => $viaSso,
        ]);

        $redirectTo = SSOController::terminateSession($request, $viaSso, $isAdminOrSimilar);

        return redirect()->away($redirectTo)->with('success', 'Logout berhasil');
    }

    protected function isFilamentLogout(Request $request): bool
    {
        return $request->isMethod('post') && $request->is('admin/logout');
    }
}
