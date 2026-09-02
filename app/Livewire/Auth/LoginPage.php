<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class LoginPage extends Component
{
    public $email;
    public $password;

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

        $throttleKey = \Illuminate\Support\Str::transliterate(
            \Illuminate\Support\Str::lower($this->email) . '|' . request()->ip()
        );

        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = \Illuminate\Support\Facades\RateLimiter::availableIn($throttleKey);
            $this->addError('email', "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.");
            return;
        }

        if (Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            \Illuminate\Support\Facades\RateLimiter::clear($throttleKey);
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
            $user = Auth::user();
            $permissionCount = $user->getPermissionCount();

            if ($permissionCount === 0) {
                if ($user->type === 'eksternal') {
                    // ✅ Gunakan URL helper dengan base path
                    return redirect()->to(url('/'));
                }

                Auth::logout();
                session()->invalidate();
                session()->regenerateToken();
                $this->addError('email', 'Akun Anda belum memiliki hak akses.');
                return;
            }

            // ✅ Redirect ke admin dengan URL helper
            return redirect()->to(url('/admin'));
        }

        \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 60);
        $this->addError('email', 'Invalid email or password.');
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
