<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Rules\ReChaptcha;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Illuminate\Validation\Rules\Password;

class RegisterPage extends Component
{
    public $name;
    public $email;
    public $password;
    public $g_recaptcha_response; // Property harus ada dan sesuai dengan wire:model

    protected function rules()
    {
        return [
            'name' => 'required|max:255',
            'email' => 'required|email|unique:users|max:255',
            'password' => [
                'required',
                'string',
                Password::min(12)
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
                    ->uncompromised(),
            ],
            'g_recaptcha_response' => ['required', new ReChaptcha] // Gunakan underscore, bukan dash
        ];
    }

    protected $messages = [
        'password.min' => 'Password must be at least 12 characters.',
        'password.mixed' => 'Password must include both uppercase and lowercase letters.',
        'password.numbers' => 'Password must include at least one number.',
        'password.symbols' => 'Password must include at least one symbol.',
        'password.uncompromised' => 'This password has been exposed in data leaks. Please choose a different password.',
    ];

    public function save()
    {
        $validated = $this->validate();

        // Simpan ke database
        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
        ]);

        // Assign role peneliti
        $penelitiRole = Role::where('name', 'peneliti')->first();

        if ($penelitiRole) {
            $user->assignRole($penelitiRole);
        } else {
            // Jika role belum ada, buat role baru
            $penelitiRole = Role::create(['name' => 'peneliti', 'guard_name' => 'web']);
            $user->assignRole($penelitiRole);
        }

        // Login user
        Auth::login($user);

        return redirect()->intended();
    }

    public function render()
    {
        return view('livewire.auth.register-page');
    }
}
