<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/**
 * Satu titik pencatatan login/logout untuk SEMUA jalur autentikasi
 * (SSO, form login, OTP, Filament, remember-me), supaya kolom
 * users.last_login_at dan Activity Log selalu terisi.
 */
class RecordAuthActivity
{
    public function handleLogin(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        // saveQuietly: jangan memicu LogsActivity "updated" pada model User.
        $event->user->forceFill(['last_login_at' => now()])->saveQuietly();

        $method = request()?->routeIs('sso.callback') ? 'SSO I AM ESDM' : 'email & password';

        activity('auth')
            ->causedBy($event->user)
            ->performedOn($event->user)
            ->event('login')
            ->withProperties(['method' => $method, 'remember' => $event->remember])
            ->log("Login via {$method}");
    }

    public function handleLogout(Logout $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        activity('auth')
            ->causedBy($event->user)
            ->performedOn($event->user)
            ->event('logout')
            ->log('Logout');
    }
}
