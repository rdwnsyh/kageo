<?php

namespace App\Http\Responses;

use Filament\Http\Responses\Auth\Contracts\LogoutResponse as Contractable;
use Illuminate\Http\RedirectResponse;

class LogoutResponse implements Contractable
{
  public function toResponse($request): RedirectResponse
  {
    if (app()->environment('local')) {
      return redirect()->route('filament.admin.auth.login');
    }
    // Redirect to SSO login instead of default login route
    return redirect()->route('login.sso');
  }
}
