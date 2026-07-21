<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordExpirationPage extends Component
{
    public $current_password;
    public $password;
    public $password_confirmation;

    public function save()
    {
        $validated = $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'confirmed',
                Password::min(12)
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
                    ->uncompromised(),
            ],
        ]);

        $user = auth()->user();
        $user->update([
            'password' => Hash::make($validated['password']),
            'password_changed_at' => now(),
            'force_password_change' => false,
        ]);

        if ($user->getPermissionCount() > 0) {
            return redirect()->to(url('/admin'));
        }
        return redirect()->to(url('/'));
    }

    public function render()
    {
        return view('livewire.auth.password-expiration-page');
    }
}
