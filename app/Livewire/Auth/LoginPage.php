<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Http;
use App\Models\User;

class LoginPage extends Component
{
    public $email;
    public $password;

    public function save()
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt(['email' => $this->email, 'password' => $this->password])) {
            return redirect()->intended('/dashboard');
        }

        $this->addError('email', 'Invalid credentials');
    }

    /**
     * Handle SSO login via CAS ESDM
     */
    public function sso() // Hapus parameter Request
    {
        try {
            // Check if CAS authentication is successful
            if (!cas()->checkAuthentication()) {
                return redirect()->route('login')->with('error', 'CAS authentication failed');
            }

            // Get CAS user data
            $casUser = cas()->user(); // This should be NIP
            $attributes = cas()->getAttributes();

            Log::info('CAS SSO Login', [
                'cas_user' => $casUser,
                'attributes' => $attributes
            ]);

            // Call SIPEG API to get employee data
            $sipegResponse = Http::withHeaders([
                'APIKey' => config('app.sipeg.api_key', 'SIPEG'),
                'client-id' => config('app.sipeg.id'),
                'client-secret' => config('app.sipeg.secret'),
            ])->get(config('app.sipeg.host') . '/sso-info', ['nip' => $casUser]);

            if (!$sipegResponse->successful()) {
                Log::error('SIPEG SSO API failed', [
                    'nip' => $casUser,
                    'status' => $sipegResponse->status(),
                    'body' => $sipegResponse->body()
                ]);
                return redirect()->route('login')->with('error', 'Failed to get employee data from SIPEG');
            }

            $pegawaiData = $sipegResponse->json()['data'] ?? $sipegResponse->json();

            // Store employee data in session
            Session::put('pegawai_data', $pegawaiData);
            Session::put('cas_user', $casUser);
            Session::put('cas_attributes', $attributes);

            // Find or create user
            $user = User::where('nip', $casUser)->first();

            if (!$user) {
                $user = User::create([
                    'name' => $pegawaiData['nama_full'] ?? $attributes['nama'] ?? $casUser,
                    'email' => $pegawaiData['email'] ?? $attributes['email'] ?? $casUser . '@esdm.go.id',
                    'nip' => $casUser,
                    'nik' => $pegawaiData['nik'] ?? null,
                    'password' => bcrypt(uniqid()), // Random password for SSO users
                ]);
            }

            // Login the user
            Auth::login($user);

            Log::info('SSO Login successful', ['user_id' => $user->id, 'nip' => $casUser]);

            return redirect()->intended('/dashboard');
        } catch (\Exception $e) {
            Log::error('SSO Login Error: ' . $e->getMessage());
            return redirect()->route('login')->with('error', 'SSO authentication failed: ' . $e->getMessage());
        }
    }

    /**
     * Handle SSO logout
     */
    public function logoutSso()
    {
        try {
            // Logout from Laravel
            Auth::logout();
            Session::invalidate();
            Session::regenerateToken();

            // Clear employee data from session
            Session::forget(['pegawai_data', 'cas_user', 'cas_attributes']);

            // CAS logout if authenticated
            if (cas()->isAuthenticated()) {
                cas()->logout();
            }

            return redirect('/')->with('success', 'Logged out successfully');
        } catch (\Exception $e) {
            Log::error('SSO Logout Error: ' . $e->getMessage());
            return redirect('/')->with('error', 'Logout failed');
        }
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
