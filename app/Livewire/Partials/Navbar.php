<?php

namespace App\Livewire\Partials;

use App\Helpers\CartManagement;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class Navbar extends Component
{
    public $total_count = 0;

    public function mount()
    {
        $this->total_count = count(CartManagement::getCartItemsFromCookie());
    }

    #[On('update-cart-count')]
    public function updateCartCount($total_count)
    {
        $this->total_count = $total_count;
    }

    /**
     * ✅ Handle Logout - Internal User (SSO)
     */
    public function logoutSSO()
    {
        $user = Auth::user();
        $isAdminOrSimilar = $user && !$user->hasAnyRole(['Pengunjung', 'Peminjam']);

        // Logout user
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
        session()->forget(['cas_user', 'cas_attributes', 'pending_sso_user']);

        // Skip CAS redirect on local development
        if (config('app.env') === 'local') {
            if ($isAdminOrSimilar) {
                return redirect()->route('filament.admin.auth.login')->with('success', 'Logout successful');
            }
            return redirect()->route('login')->with('success', 'Logout successful');
        }

        // Build CAS Login URL
        $casHostname = config('cas.cas_hostname');
        $casPort = config('cas.cas_port', 443);
        $casUri = config('cas.cas_uri', '/cas');
        
        $serviceUrl = $isAdminOrSimilar 
            ? route('filament.admin.auth.login') 
            : route('login.sso');

        $casLoginUrl = sprintf(
            'https://%s:%d%s/login?service=%s',
            $casHostname,
            $casPort,
            $casUri,
            urlencode($serviceUrl)
        );

        // Redirect ke CAS Login
        return redirect($casLoginUrl);
    }

    /**
     * ✅ Handle Logout - External User (Regular)
     */
    public function logoutRegular()
    {
        $user = Auth::user();
        $isAdminOrSimilar = $user && !$user->hasAnyRole(['Pengunjung', 'Peminjam']);

        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        if ($isAdminOrSimilar) {
            return redirect()->route('filament.admin.auth.login')->with('success', 'Logout successful');
        }

        return redirect()->route('login')->with('success', 'Logout successful');
    }

    public function render()
    {
        return view('livewire.partials.navbar');
    }
}
