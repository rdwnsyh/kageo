<?php
namespace App\Filament\Pages\Auth;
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

        if (app()->environment('local')) {
            return;
        }

        Log::info('Redirecting to SSO Login from Filament');
        $this->redirect(route('login.sso'));
    }
}