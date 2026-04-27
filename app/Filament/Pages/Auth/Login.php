<?php

namespace App\Filament\Pages\Auth;

use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Log;

class Login extends BaseLogin
{
  /**
   * Override mount to redirect to SSO
   */
    public function mount(): void
    {
        if (filament()->auth()->check()) {
            redirect()->intended(filament()->getUrl())->send();
            return;
        }

        Log::info('Redirecting to SSO Login from Filament');

        redirect()->route('login.sso')->send();
        return; // ✅ Tambahkan return ini
    }
}
