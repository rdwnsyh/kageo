<?php

namespace App\Filament\Pages\Auth;

use App\Services\Keycloak\KeycloakOidcClient;
use Filament\Pages\Auth\Login as BaseLogin;

class Login extends BaseLogin
{
    public function mount(): void
    {
        if (filament()->auth()->check()) {
            $this->redirect(filament()->getUrl());

            return;
        }

        // Selalu tampilkan form login admin.
        // Tombol "Login via SSO" tersedia di view bila Keycloak sudah dikonfigurasi.
        // Tidak ada auto-redirect ke SSO agar user tidak terjebak login loop
        // setelah logout, dan agar /admin tetap bisa diakses langsung.
        parent::mount();
    }

    /**
     * Apakah tombol SSO perlu ditampilkan di view.
     */
    public function hasSsoLogin(): bool
    {
        return KeycloakOidcClient::isConfigured();
    }

    /**
     * URL login SSO (dipakai oleh blade view).
     */
    public function ssoLoginUrl(): string
    {
        return route('login.sso');
    }
}
