<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Rules\ReChaptcha;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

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
            'g_recaptcha_response' => ['required', new ReChaptcha],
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

    public function recaptchaFailed()
    {
        $this->addError('g_recaptcha_response', 'reCAPTCHA verification failed. Please try again.');
    }

    public function save()
    {
        $throttleKey = 'register:'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->dispatch('resetSubmitButton');
            $this->addError('email', "Terlalu banyak percobaan pendaftaran dari perangkat Anda. Silakan coba lagi dalam {$seconds} detik.");

            return;
        }

        $this->validate();
        RateLimiter::hit($throttleKey, 300);

        try {
            // Create user dengan type eksternal
            $user = User::create([
                'name' => $this->name,
                'email' => $this->email,
                'password' => Hash::make($this->password),
                'type' => 'eksternal',
            ]);

            // Assign default role 'Pengunjung'
            $user->assignRole('Pengunjung');
        } catch (\Exception $e) {
            $this->dispatch('resetSubmitButton');
            $this->addError('email', 'Registration failed. Please try again.');

            return;
        }

        return $this->sendVerificationEmail($user);
    }

    /**
     * Akun aktif otomatis setelah pemilik mengklik tautan verifikasi email,
     * tanpa persetujuan admin.
     */
    protected function sendVerificationEmail(User $user)
    {
        try {
            event(new Registered($user));
        } catch (\Throwable $e) {
            Log::error('Gagal kirim email verifikasi pendaftaran', [
                'user_id' => $user->getKey(),
                'error' => $e->getMessage(),
            ]);

            session()->flash('warning', 'Pendaftaran berhasil, tetapi email verifikasi gagal dikirim. Silakan login untuk mengirim ulang tautan verifikasi.');

            return redirect()->route('login');
        }

        session()->flash('success', "Pendaftaran berhasil! Kami telah mengirim tautan verifikasi ke {$user->email}. Klik tautan tersebut untuk mengaktifkan akun Anda sebagai Peminjam, lalu login.");

        return redirect()->route('login');
    }

    public function render()
    {
        return view('livewire.auth.register-page');
    }
}
