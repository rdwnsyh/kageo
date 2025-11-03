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

            // Redirect berdasarkan user type
            return $user->type === 'internal'
                ? redirect()->intended('/admin')
                : redirect()->intended('/');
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
