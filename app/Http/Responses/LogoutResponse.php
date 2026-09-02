<?php

namespace App\Http\Responses;

use Filament\Http\Responses\Auth\Contracts\LogoutResponse as Contractable;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class LogoutResponse implements Contractable
{
    /**
     * Fallback logout Filament.
     *
     * Jalur normal sudah dicegat FilamentSSOLogout (yang tahu apakah sesi ini
     * lahir dari SSO dan mengarahkan ke end-session endpoint Keycloak bila
     * perlu). Di sini sengaja TIDAK dilempar ke route('login.sso'): user yang
     * baru saja logout akan langsung silent-auth masuk lagi.
     */
    public function toResponse($request): RedirectResponse | Redirector
    {
        return redirect()->route('filament.admin.auth.login');
    }
}
