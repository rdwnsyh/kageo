<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Services\Auth\LoginOtpService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

class LoginPage extends Component
{
    public $email;

    public $password;

    public bool $needsEmailVerification = false;

    protected function rules()
    {
        return [
            'email' => 'required|email',
            'password' => 'required',
        ];
    }

    protected $messages = [
        'email.required' => 'Email is required.',
        'email.email' => 'Please enter a valid email address.',
        'password.required' => 'Password is required.',
    ];

    public function save()
    {
        $this->validate();
        $this->needsEmailVerification = false;

        $throttleKey = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('email', "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.");

            return;
        }

        $credentials = ['email' => $this->email, 'password' => $this->password];

        if (! Auth::validate($credentials)) {
            RateLimiter::hit($throttleKey, 60);
            $this->addError('email', 'Invalid email or password.');

            return;
        }

        RateLimiter::clear($throttleKey);
        $user = User::where('email', $this->email)->first();

        // User eksternal: akun aktif setelah email diverifikasi, dan login
        // baru sukses setelah kode OTP dari email dimasukkan.
        if (LoginOtpService::requiresOtp($user)) {
            if (! $user->hasVerifiedEmail()) {
                $this->needsEmailVerification = true;
                $this->addError('email', 'Email Anda belum diverifikasi. Silakan klik tautan verifikasi yang kami kirim ke email Anda.');

                return;
            }

            try {
                app(LoginOtpService::class)->start($user, static::redirectPathFor($user));
            } catch (\RuntimeException $e) {
                $this->addError('email', $e->getMessage());

                return;
            }

            return redirect()->route('login.otp');
        }

        $redirect = static::redirectPathFor($user);

        if ($redirect === null) {
            $this->addError('email', 'Akun Anda belum memiliki hak akses.');

            return;
        }

        Auth::login($user);
        session()->regenerate();

        // Login via password: JANGAN tandai sebagai sesi SSO. Bersihkan sisa
        // state SSO kalau browser ini sebelumnya dipakai login lewat Keycloak,
        // supaya logout nanti tidak salah dialihkan ke end-session endpoint.
        session()->forget([
            'login_via_sso',
            'keycloak_session_sid',
            'keycloak_id_token',
            'keycloak_refresh_token',
            'last_session_check',
        ]);

        return redirect()->to($redirect);
    }

    /**
     * Tujuan setelah login: panel admin bila punya permission, beranda
     * untuk user eksternal tanpa permission, null bila tidak berhak masuk.
     */
    public static function redirectPathFor(User $user): ?string
    {
        if ($user->getPermissionCount() > 0) {
            return url('/admin');
        }

        return $user->isExternal() ? url('/') : null;
    }

    /**
     * Kirim ulang tautan verifikasi. Kredensial dicek ulang supaya tombol
     * ini tidak bisa dipakai untuk membanjiri email orang lain.
     */
    public function resendVerification()
    {
        $throttleKey = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $this->needsEmailVerification = false;

            return;
        }

        if (! Auth::validate(['email' => $this->email, 'password' => $this->password])) {
            RateLimiter::hit($throttleKey, 60);
            $this->needsEmailVerification = false;

            return;
        }

        $user = User::where('email', $this->email)->first();

        if ($user->hasVerifiedEmail()) {
            $this->needsEmailVerification = false;

            return;
        }

        $key = 'verify-email-resend:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($key, 1)) {
            $seconds = RateLimiter::availableIn($key);
            $this->addError('email', "Tautan verifikasi baru saja dikirim. Coba lagi dalam {$seconds} detik.");

            return;
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Log::error('Gagal kirim ulang email verifikasi', ['user_id' => $user->getKey(), 'error' => $e->getMessage()]);
            $this->addError('email', 'Gagal mengirim email verifikasi. Silakan coba beberapa saat lagi.');

            return;
        }

        RateLimiter::hit($key, 60);
        $this->resetErrorBag();
        session()->flash('success', 'Tautan verifikasi baru telah dikirim ke '.$user->email.'. Silakan periksa kotak masuk atau folder spam.');
    }

    protected function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower((string) $this->email).'|'.request()->ip()
        );
    }

    public function loginWithSSO()
    {
        return redirect()->route('login.sso');
    }

    public function render()
    {
        return view('livewire.auth.login-page');
    }
}
