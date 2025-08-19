<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Rules\ReChaptcha;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class RegisterPage extends Component
{
    public $name;
    public $email;
    public $password;
    public $g_recaptcha_response; // Ubah nama property



    public function save()
    {
        $validated = $this->validate([
            'name' => 'required|max:255',
            'email' => 'required|email|unique:users|max:255',
            'password' => 'required|min:6|max:255',
            'g_recaptcha_response' => ['required', new ReChaptcha()]
        ]);

        // Simpan ke database
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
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
