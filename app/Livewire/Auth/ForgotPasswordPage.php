<?php

namespace App\Livewire\Auth;

use App\Rules\ReChaptcha;
use Illuminate\Support\Facades\Password;
use Livewire\Component;

class ForgotPasswordPage extends Component
{
    public $email;
    public $g_recaptcha_response;

    protected $messages = [
        'g_recaptcha_response.required' => 'Please complete the reCAPTCHA verification.',
    ];

    public function recaptchaFailed()
    {
        $this->addError('g_recaptcha_response', 'reCAPTCHA verification failed. Please try again.');
    }

    public function save()
    {
        $this->validate([
            'email' => 'required|email|max:255',
            'g_recaptcha_response' => ['required', new ReChaptcha],
        ]);

        $throttleKey = 'forgot-password:' . \Illuminate\Support\Str::lower($this->email) . '|' . request()->ip();

        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = \Illuminate\Support\Facades\RateLimiter::availableIn($throttleKey);
            $this->dispatch('resetSubmitButton');
            $this->addError('email', "Terlalu banyak permintaan reset password. Silakan coba lagi dalam {$seconds} detik.");
            return;
        }

        \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 60);

        try {
            $status = Password::sendResetLink(['email' => $this->email]);

            if ($status === Password::RESET_LINK_SENT || $status === Password::INVALID_USER) {
                session()->flash('success', 'Jika akun terdaftar, email reset password akan dikirimkan ke alamat email Anda.');
                $this->email = '';
            } else {
                $this->dispatch('resetSubmitButton');
                $this->addError('email', __($status));
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Password reset email error: ' . $e->getMessage());
            $this->dispatch('resetSubmitButton');
            $this->addError('email', 'Gagal mengirim email reset password. Silakan hubungi administrator.');
        }
    }

    public function render()
    {
        return view('livewire.auth.forgot-password-page');
    }
}
