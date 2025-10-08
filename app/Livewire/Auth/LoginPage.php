<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class LoginPage extends Component
{
    public $email;
    public $password;

    /**
     * ✅ Regular email/password login
     */
    public function save()
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            session()->regenerate();
            return redirect()->intended('/admin');
        }

        $this->addError('email', 'Invalid credentials');
    }

    /**
     * ✅ Redirect to SSO login (CAS middleware will handle authentication)
     */
    public function loginWithSSO()
    {
        return redirect()->route('login.sso');
    }

    /**
     * ✅ SSO callback - handled by CasAuthenticate middleware
     * Jika sampai method ini dipanggil, berarti user sudah authenticated
     */
    public function sso()
    {
        // Middleware sudah handle authentication
        // Just redirect to intended page
        return redirect()->intended('/admin');
    }

    /**
     * ✅ SSO Logout
     */
    public function logoutSso()
    {
        try {
            // Logout from Laravel
            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();

            // Clear sessions
            session()->forget(['cas_user', 'cas_attributes', 'pegawai_data']);

            Log::info('User logged out');

            // ✅ CAS logout dengan redirect
            if (cas()->isAuthenticated()) {
                $logoutUrl = config('cas.cas_logout_url') . '?service=' . urlencode(url('/'));
                return redirect($logoutUrl);
            }

            return redirect('/')->with('success', 'Logged out successfully');
        } catch (\Exception $e) {
            Log::error('SSO Logout Error: ' . $e->getMessage());
            return redirect('/')->with('error', 'Logout failed');
        }
    }

    public function render()
    {
        return view('livewire.auth.login-page');
    }
}
