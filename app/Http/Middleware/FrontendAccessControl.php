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

        // Bypass admin panel and filament routes entirely
        if ($request->is('admin*') || $request->is('kageo/admin*') || $request->is('filament*') || $request->is('*/filament*')) {
            return $next($request);
        }

        // Bypass auth-related routes to prevent redirect loops when changing password/logging out/verifying email
        if ($request->is('login*') || $request->is('register*') || $request->is('forgot*') || $request->is('reset*') || $request->is('logout*') || $request->is('password/*') || $request->is('email*')) {
            return $next($request);
        }

        $user = Auth::user();

        // 1. If authenticated, only allow Peminjam and Pengunjung to access frontend.
        // All other roles (e.g. Administrator, Admin Koleksi, Data Entry, Auditor) get redirected to admin.
        if ($user) {
            if (!$user->hasAnyRole(['Peminjam', 'Pengunjung'])) {
                return redirect('/admin');
            }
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

        return $next($request);
    }
}
