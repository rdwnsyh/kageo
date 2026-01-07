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
    // Check if already authenticated
    if (filament()->auth()->check()) {
      redirect()->intended(filament()->getUrl())->send();
      return;
    }

    // Log SSO redirect
    Log::info('Redirecting to SSO Login from Filament');

    // Redirect to SSO
    redirect()->route('login.sso')->send();
  }
}
