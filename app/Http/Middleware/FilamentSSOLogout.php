<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class FilamentSSOLogout
{
    /**
     * Handle Filament logout untuk SSO users
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if this is logout request
        if ($request->is('admin/logout') && $request->isMethod('post')) {
            $user = Auth::user();

            // If internal user (SSO), redirect to CAS
            if ($user && $user->type === 'internal') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $casHostname = config('cas.cas_hostname');
                $casPort = config('cas.cas_port', 443);
                $casUri = config('cas.cas_uri', '/cas');
                $serviceUrl = route('login.sso');

                $casLoginUrl = sprintf(
                    'https://%s:%d%s/login?service=%s',
                    $casHostname,
                    $casPort,
                    $casUri,
                    urlencode($serviceUrl)
                );

                return redirect($casLoginUrl);
            }
        }

        return $next($request);
    }
}
