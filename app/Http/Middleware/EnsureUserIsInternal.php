<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsInternal
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->type === 'eksternal') {
            // User eksternal tidak boleh akses admin
            abort(403, 'Unauthorized access. Only internal users can access the admin panel.');
        }

        return $next($request);
    }
}
