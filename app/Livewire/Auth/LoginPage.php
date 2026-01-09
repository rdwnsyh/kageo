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

        if (Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            session()->regenerate();

            $user = Auth::user();

            // ✅ Check permission untuk semua user (internal & eksternal)
            $permissionCount = $user->getPermissionCount();

            if ($permissionCount === 0) {
                // User tanpa permission tidak bisa akses admin
                // Redirect ke home untuk user eksternal
                if ($user->type === 'eksternal') {
                    return redirect()->intended('/');
                }

                // User internal tanpa permission, logout dan tampilkan error
                Auth::logout();
                session()->invalidate();
                session()->regenerateToken();

                $this->addError('email', 'Akun Anda belum memiliki hak akses. Silakan hubungi Administrator.');
                return;
            }

            // User dengan permission (internal atau eksternal), redirect ke admin
            return redirect()->intended('/kageo/admin');
        }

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
