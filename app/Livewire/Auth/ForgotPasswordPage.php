<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Password;
use Livewire\Component;

class ForgotPasswordPage extends Component
{
    public $email;

    public function save()
    {
        $this->validate([
            'email' => 'required|email|max:255'
        ]);

        try {
            $status = Password::sendResetLink(['email' => $this->email]);

            if ($status === Password::RESET_LINK_SENT || $status === Password::INVALID_USER) {
                session()->flash('success', 'Jika akun terdaftar, email reset password akan dikirimkan ke alamat email Anda.');
                $this->email = '';
            } else {
                $this->addError('email', __($status));
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Password reset email error: ' . $e->getMessage());
            $this->addError('email', 'Gagal mengirim email reset password. Silakan hubungi administrator.');
        }
    }

    public function render()
    {
        return view('livewire.auth.forgot-password-page');
    }
}
