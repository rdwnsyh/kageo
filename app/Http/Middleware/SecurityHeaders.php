<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan dasar untuk semua response aplikasi.
 *
 * Sengaja tanpa Content-Security-Policy penuh: Alpine/Livewire butuh
 * 'unsafe-eval' dan Filament memakai script inline, jadi CSP ketat akan
 * merusak halaman. Cukup frame-ancestors untuk mencegah clickjacking.
 * Header yang sudah di-set sebelumnya (mis. oleh response tertentu) tidak ditimpa.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => "frame-ancestors 'self'",
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        ];

        // HSTS hanya lewat HTTPS (trustProxies membuat isSecure() ikut X-Forwarded-Proto).
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
