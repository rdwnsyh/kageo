<?php

namespace App\Filament\Pages\Auth;

use App\Services\Keycloak\KeycloakOidcClient;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Log;

class Login extends BaseLogin
{
    public function mount(): void
    {
        if (filament()->auth()->check()) {
            $this->redirect(filament()->getUrl());

            return;
        }

        // Di local, form email/password tetap dipakai supaya pengembangan tidak
        // bergantung pada server IAM. Di luar local, SSO dipaksa — tapi hanya
        // kalau kredensial Keycloak sudah terisi, agar aplikasi tidak terkunci
        // total selama menunggu kredensial dari Tim Admin IAM.
        if (app()->environment('local') || ! KeycloakOidcClient::isConfigured()) {
            parent::mount();

            return;
        }

        Log::info('Filament: mengarahkan ke login SSO I AM ESDM');
        $this->redirect(route('login.sso'));
    }
}
