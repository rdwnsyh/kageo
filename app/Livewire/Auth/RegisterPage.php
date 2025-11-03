<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Rules\ReChaptcha;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Illuminate\Validation\Rules\Password;

class RegisterPage extends Component
{
    public $name;
    public $email;
    public $password;
    public $g_recaptcha_response;

    protected function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email|max:255',
            'password' => [
                'required',
                'string',
                Password::min(12)
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
                    ->uncompromised(),
            ],
            'g_recaptcha_response' => ['required', new ReChaptcha]
        ];
    }

    protected $messages = [
        'name.required' => 'Name is required.',
        'email.required' => 'Email is required.',
        'email.email' => 'Please enter a valid email address.',
        'email.unique' => 'This email is already registered.',
        'password.required' => 'Password is required.',
        'password.min' => 'Password must be at least 12 characters.',
        'password.mixed' => 'Password must include both uppercase and lowercase letters.',
        'password.numbers' => 'Password must include at least one number.',
        'password.symbols' => 'Password must include at least one symbol.',
        'password.uncompromised' => 'This password has been exposed in data leaks. Please choose a different password.',
        'g_recaptcha_response.required' => 'Please complete the reCAPTCHA verification.',
    ];

    public function save()
    {
        $this->validate();

        try {
            // Create user dengan type eksternal
            $user = User::create([
                'name' => $this->name,
                'email' => $this->email,
                'password' => Hash::make($this->password),
                'type' => 'eksternal',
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

            // Redirect ke login dengan success message
            session()->flash('success', 'Registration successful! Please login with your credentials.');

            return redirect()->route('login');
        } catch (\Exception $e) {
            $this->dispatch('resetSubmitButton');
            $this->addError('email', 'Registration failed. Please try again.');
        }
    }

    public function render()
    {
        return view('livewire.auth.register-page');
    }
}
