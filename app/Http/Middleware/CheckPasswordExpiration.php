<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Carbon\Carbon;

class CheckPasswordExpiration
{
    /**
     * List of routes that should be excluded from password expiration check
     */
    protected $excludedRoutes = [
        'password.expired.show',
        'password.expired.update',
        'logout',
        'login',
        'filament.admin.auth.logout',
        'filament.admin.auth.login',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip if expiration check is disabled in config
        if (!config('auth.password_expiration.enabled', true)) {
            return $next($request);
        }

        // Skip if user not logged in or accessing excluded routes
        if (!auth()->check() || $this->shouldSkipCheck($request)) {
            return $next($request);
        }

        $user = auth()->user();

        // Skip internal users (login via SSO I AM ESDM) unless force_password_change is enabled
        if ($user->isInternal() && !$user->force_password_change) {
            return $next($request);
        }

        $lastChanged = $user->password_changed_at ?? $user->created_at;
        $monthsSinceChange = (int) Carbon::parse($lastChanged)->diffInMonths(now());

        // Check if password is older than 3 months or force change is enabled
        if ($this->isPasswordExpired($monthsSinceChange, $user)) {
            session()->flash('warning', 'Password Anda telah kedaluwarsa. Silakan perbarui password.');
            return redirect()->route('password.expired.show');
        }

        return $next($request);
    }

    /**
     * Check if the route should skip password expiration check
     */
    protected function shouldSkipCheck(Request $request): bool
    {
        if ($request->is('livewire/*') || $request->is('*/livewire/*')) {
            return true;
        }

        return collect($this->excludedRoutes)->contains(function ($route) use ($request) {
            return $request->routeIs($route);
        });
    }

    /**
     * Check if the password has expired
     */
    protected function isPasswordExpired(int $monthsSinceChange, $user): bool
    {
        $maxMonths = config('auth.password_expiration.months', 3);
        return $monthsSinceChange >= $maxMonths || $user->force_password_change;
    }
}
