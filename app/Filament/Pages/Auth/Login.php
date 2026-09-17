<?php

namespace App\Filament\Pages\Auth;

use App\Livewire\Auth\LoginPage;
use App\Models\User;
use App\Services\Auth\LoginOtpService;
use App\Services\Keycloak\KeycloakOidcClient;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Validation\ValidationException;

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
     * User eksternal wajib verifikasi email & OTP juga saat masuk lewat
     * /admin/login, supaya langkah OTP tidak bisa dilewati dari sini.
     */
    public function authenticate(): ?LoginResponse
    {
        $data = $this->form->getState();
        $user = User::where('email', $data['email'] ?? null)->first();

        if (! $user || ! LoginOtpService::requiresOtp($user)) {
            return parent::authenticate();
        }

        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        if (! Filament::auth()->validate($this->getCredentialsFromFormData($data))) {
            $this->throwFailureValidationException();
        }

        if (! $user->canAccessPanel(Filament::getCurrentPanel())) {
            $this->throwFailureValidationException();
        }

        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages([
                'data.email' => 'Email Anda belum diverifikasi. Silakan klik tautan verifikasi di email Anda.',
            ]);
        }

        try {
            app(LoginOtpService::class)->start($user, LoginPage::redirectPathFor($user) ?? url('/admin'), (bool) ($data['remember'] ?? false));
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['data.email' => $e->getMessage()]);
        }

        $this->redirect(route('login.otp'));

        return null;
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
