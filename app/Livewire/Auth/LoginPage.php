<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Illuminate\Support\Facades\Config;

class LoginPage extends Component
{
    public $email;
    public $password;

    public function mount()
    {
        // Jika akses melalui /login, redirect ke CAS login
        if (request()->is('login')) {
            $serviceUrl = urlencode(config('app.url') . '/cas/callback');
            $casUrl = 'https://auth.esdm.go.id/cas/login?service=' . $serviceUrl;
            return redirect()->away($casUrl);
        }
    }

    // Backup local login jika diperlukan
    public function save()
    {
        $this->validate([
            'email' => 'required|email|max:255|exists:users,email',
            'password' => 'required|min:6|max:255',
        ]);

        if (!Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            session()->flash('error', 'Email / Password tidak sesuai');
            return;
        }

        return redirect()->intended();
    }

    public function render()
    {
        return view('livewire.auth.login-page');
    }
}
