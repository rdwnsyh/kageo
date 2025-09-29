<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Subfission\Cas\Facades\Cas;
use App\Models\User;

class SSOLoginPage extends Component
{
    public $loading = false;
    public $error = null;
    public $success = null;

    public function mount()
    {
        if (Auth::check()) {
            return redirect('/');
        }

        if (request()->has('ticket')) {
            $this->handleTicketValidation();
        }
    }

    public function loginWithSSO()
    {
        try {
            $this->loading = true;
            Log::info('Initiating SSO login');

            $serviceUrl = route('sso.callback');
            return redirect()->away($this->buildCasLoginUrl($serviceUrl));
        } catch (\Exception $e) {
            Log::error('SSO Login Error: ' . $e->getMessage());
            $this->error = 'Gagal memulai proses SSO. Silakan coba lagi.';
            $this->loading = false;
        }
    }

    public function handleTicketValidation()
    {
        try {
            $ticket = request()->get('ticket');
            Log::info('Processing ticket: ' . $ticket);

            if (Cas::isAuthenticated()) {
                $casUser = Cas::user();
                $casAttributes = Cas::getAttributes();

                $user = $this->getOrCreateUser($casUser, $casAttributes);

                if ($user) {
                    Auth::login($user, true);
                    $user->updateLastLogin();

                    Log::info('User logged in successfully: ' . $user->email);
                    session()->flash('success', 'Login SSO berhasil!');

                    return redirect(session()->get('url.intended', '/'));
                }

                throw new \Exception('Gagal membuat user dari data SSO');
            }

            throw new \Exception('Validasi ticket gagal');
        } catch (\Exception $e) {
            Log::error('Ticket validation error: ' . $e->getMessage());
            $this->error = 'Validasi SSO gagal: ' . $e->getMessage();
        }
    }

    private function buildCasLoginUrl($serviceUrl)
    {
        $casServer = 'https://' . config('cas.cas_hostname');
        if (config('cas.cas_port') != 443) {
            $casServer .= ':' . config('cas.cas_port');
        }
        $casServer .= config('cas.cas_uri') . '/login';

        return $casServer . '?service=' . urlencode($serviceUrl);
    }

    private function getOrCreateUser($casUser, $casAttributes)
    {
        try {
            $email = $this->extractEmail($casAttributes, $casUser);
            $name = $this->extractName($casAttributes, $casUser);

            $user = User::where('cas_username', $casUser)
                ->orWhere('email', $email)
                ->first();

            if (!$user) {
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'cas_username' => $casUser,
                    'cas_attributes' => json_encode($casAttributes),
                    'password' => bcrypt('cas-user-' . time()),
                    'email_verified_at' => now(),
                ]);

                Log::info('New CAS user created: ' . $email);
            } else {
                $user->update([
                    'cas_username' => $casUser,
                    'cas_attributes' => json_encode($casAttributes),
                    'name' => $name,
                ]);

                Log::info('Existing user updated with CAS data: ' . $email);
            }

            return $user;
        } catch (\Exception $e) {
            Log::error('Error creating user: ' . $e->getMessage());
            return null;
        }
    }

    private function extractEmail($attributes, $username)
    {
        $emailFields = ['mail', 'email', 'emailAddress', 'userPrincipalName'];

        foreach ($emailFields as $field) {
            if (isset($attributes[$field]) && !empty($attributes[$field])) {
                $email = is_array($attributes[$field]) ? $attributes[$field][0] : $attributes[$field];
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return $email;
                }
            }
        }

        return $username . '@esdm.go.id';
    }

    private function extractName($attributes, $username)
    {
        $nameFields = ['displayName', 'cn', 'name', 'fullName', 'givenName'];

        foreach ($nameFields as $field) {
            if (isset($attributes[$field]) && !empty($attributes[$field])) {
                $name = is_array($attributes[$field]) ? $attributes[$field][0] : $attributes[$field];
                if (!empty(trim($name))) {
                    return $name;
                }
            }
        }

        return $username;
    }

    public function clearError()
    {
        $this->error = null;
    }

    public function render()
    {
        return view('livewire.auth.s-s-o-login-page');
    }
}
