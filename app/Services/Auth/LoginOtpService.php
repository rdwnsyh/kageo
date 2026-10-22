<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Verifikasi dua langkah untuk user eksternal: setelah email & password
 * benar, user belum login sampai memasukkan kode OTP 6 digit yang dikirim
 * ke emailnya.
 *
 * Status "menunggu OTP" disimpan di session (user_id + tujuan redirect),
 * sedangkan kode disimpan di cache dalam bentuk hash, per user.
 */
class LoginOtpService
{
    public const SESSION_KEY = 'login_otp';

    public const TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_COOLDOWN_SECONDS = 60;

    /** Batas pengiriman kode per user, supaya OTP tidak bisa di-spam / ditebak ulang terus. */
    public const MAX_SENDS = 5;

    public const SEND_WINDOW_SECONDS = 900;

    public const RESULT_OK = 'ok';

    public const RESULT_INVALID = 'invalid';

    public const RESULT_EXPIRED = 'expired';

    public const RESULT_LOCKED = 'locked';

    /**
     * Akun eksternal hasil registrasi baru aktif setelah email diverifikasi.
     * Akun internal dibuat Admin, jadi tidak lewat tautan verifikasi — OTP
     * ke emailnya sudah cukup membuktikan kepemilikan.
     */
    public static function requiresEmailVerification(User $user): bool
    {
        return $user->isExternal() && ! $user->hasVerifiedEmail();
    }

    /**
     * Apakah verifikasi OTP (MFA) diaktifkan.
     * Mengikuti konfigurasi auth.otp_enabled (env: OTP_ENABLED / MFA_ENABLED).
     *
     * - Jika diset true di env: OTP WAJIB di semua host & environment (termasuk localhost).
     * - Jika diset false di env: OTP dinonaktifkan (langsung login tanpa OTP).
     * - Jika tidak diset (null): dilewati saat development di mesin lokal (localhost).
     */
    public static function isEnabled(): bool
    {
        $configured = config('auth.otp_enabled', config('auth.otp.enabled'));

        if ($configured !== null) {
            return filter_var($configured, FILTER_VALIDATE_BOOLEAN);
        }

        return ! (app()->environment('local')
            && in_array(request()->getHost(), ['localhost', '127.0.0.1', '::1'], true));
    }

    /**
     * Apakah verifikasi OTP dilewati.
     */
    public static function shouldSkip(): bool
    {
        return ! static::isEnabled();
    }

    /**
     * Login-kan user setelah OTP benar (atau dilewati), lalu kembalikan
     * URL tujuan redirect.
     */
    public function completeLogin(User $user, string $redirectTo, bool $remember = false): string
    {
        Auth::login($user, $remember);
        session()->regenerate();

        // Login via password: bersihkan sisa state SSO (lihat LoginPage).
        session()->forget([
            'login_via_sso',
            'keycloak_session_sid',
            'keycloak_id_token',
            'keycloak_refresh_token',
            'last_session_check',
        ]);

        return $redirectTo;
    }

    /**
     * Mulai langkah OTP. Melempar exception bila email gagal terkirim
     * (status menunggu OTP ikut dibatalkan).
     */
    public function start(User $user, string $redirectTo, bool $remember = false): void
    {
        session()->put(self::SESSION_KEY, [
            'user_id' => $user->getKey(),
            'redirect' => $redirectTo,
            'remember' => $remember,
        ]);

        try {
            $this->send($user);
        } catch (\Throwable $e) {
            $this->cancel();

            throw $e;
        }
    }

    public function pendingUser(): ?User
    {
        $userId = session(self::SESSION_KEY.'.user_id');

        return $userId ? User::find($userId) : null;
    }

    public function redirectTo(): string
    {
        return session(self::SESSION_KEY.'.redirect') ?: url('/');
    }

    public function remember(): bool
    {
        return (bool) session(self::SESSION_KEY.'.remember', false);
    }

    /**
     * Buat & kirim kode baru (kode lama otomatis tidak berlaku).
     *
     * @throws \RuntimeException bila batas pengiriman tercapai atau email gagal terkirim
     */
    public function send(User $user): void
    {
        $sendKey = $this->sendLimiterKey($user);

        if (RateLimiter::tooManyAttempts($sendKey, self::MAX_SENDS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($sendKey) / 60);

            throw new \RuntimeException("Terlalu banyak permintaan kode OTP. Silakan coba lagi dalam {$minutes} menit.");
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->cacheKey($user), [
            'hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES)->getTimestamp(),
            'sent_at' => now()->getTimestamp(),
        ], now()->addMinutes(self::TTL_MINUTES));

        RateLimiter::hit($sendKey, self::SEND_WINDOW_SECONDS);

        try {
            $user->notify(new LoginOtpNotification($code, self::TTL_MINUTES));
        } catch (\Throwable $e) {
            Cache::forget($this->cacheKey($user));

            throw new \RuntimeException('Gagal mengirim kode OTP ke email Anda. Silakan coba beberapa saat lagi.', previous: $e);
        }
    }

    /**
     * Sisa detik sebelum boleh minta kirim ulang.
     */
    public function resendAvailableIn(User $user): int
    {
        $sentAt = Cache::get($this->cacheKey($user))['sent_at'] ?? null;

        if (! $sentAt) {
            return 0;
        }

        return max(0, $sentAt + self::RESEND_COOLDOWN_SECONDS - now()->getTimestamp());
    }

    /**
     * @return self::RESULT_*
     */
    public function verify(User $user, string $code): string
    {
        $key = $this->cacheKey($user);
        $state = Cache::get($key);

        if (! $state || now()->getTimestamp() > $state['expires_at']) {
            Cache::forget($key);

            return self::RESULT_EXPIRED;
        }

        if ($state['attempts'] >= self::MAX_ATTEMPTS) {
            return self::RESULT_LOCKED;
        }

        if (! preg_match('/^\d{6}$/', $code) || ! Hash::check($code, $state['hash'])) {
            $state['attempts']++;
            Cache::put($key, $state, now()->setTimestamp($state['expires_at']));

            return $state['attempts'] >= self::MAX_ATTEMPTS ? self::RESULT_LOCKED : self::RESULT_INVALID;
        }

        Cache::forget($key);
        RateLimiter::clear($this->sendLimiterKey($user));

        return self::RESULT_OK;
    }

    public function remainingAttempts(User $user): int
    {
        $attempts = Cache::get($this->cacheKey($user))['attempts'] ?? 0;

        return max(0, self::MAX_ATTEMPTS - $attempts);
    }

    public function cancel(): void
    {
        if ($user = $this->pendingUser()) {
            Cache::forget($this->cacheKey($user));
        }

        session()->forget(self::SESSION_KEY);
    }

    protected function cacheKey(User $user): string
    {
        return 'login-otp:'.$user->getKey();
    }

    protected function sendLimiterKey(User $user): string
    {
        return 'login-otp-send:'.$user->getKey();
    }
}
