<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class FrontendAccessControl
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Bypass Livewire requests
        if ($request->is('livewire/*') || $request->is('*/livewire/*')) {
            return $next($request);
        }

        $user = Auth::user();

        // 1. Auditor has NO ACCESS to frontend routes.
        if ($user && $user->hasRole('Auditor')) {
            abort(404);
        }

        // 2. Pengunjung has NO ACCESS to cart, checkout, my-loans, success, cancel.
        if ($user && $user->hasRole('Pengunjung')) {
            if ($request->is('cart') || $request->is('my-loans*') || $request->is('checkout') || $request->is('success') || $request->is('cancel')) {
                abort(404);
            }
        }

        // 3. Guests (unauthenticated) have no access to cart.
        if (!Auth::check() && $request->is('cart')) {
            return redirect()->route('login');
        }

        // 4. Admin Koleksi and Data Entry cannot checkout.
        if ($user && ($user->hasRole('Admin Koleksi') || $user->hasRole('Data Entry'))) {
            if ($request->is('checkout') || $request->is('success') || $request->is('cancel')) {
                abort(404);
            }
        }

        return $next($request);
    }
}
