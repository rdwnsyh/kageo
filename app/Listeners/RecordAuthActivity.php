<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;

/**
 * Satu titik pencatatan auth (login, logout, register, verified) untuk SEMUA
 * jalur autentikasi (SSO, form login, OTP, Filament, remember-me, registrasi),
 * supaya kolom users.last_login_at dan Activity Log selalu terisi.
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

    public function handleRegistered(Registered $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $role = $event->user->roles->pluck('name')->first() ?? 'Pengunjung';

        activity('auth')
            ->causedBy($event->user)
            ->performedOn($event->user)
            ->event('register')
            ->withProperties([
                'method' => 'email & password',
                'role' => $role,
            ])
            ->log('Registrasi akun baru');
    }

    public function handleVerified(Verified $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        activity('auth')
            ->causedBy($event->user)
            ->performedOn($event->user)
            ->event('verified')
            ->log('Verifikasi email berhasil');
    }
}
