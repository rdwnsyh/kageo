<?php

namespace App\Livewire\Partials;

use App\Helpers\CartManagement;
use App\Http\Controllers\Auth\SSOController;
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
     * Logout untuk sesi yang lahir dari SSO I AM ESDM.
     *
     * Sesi lokal dihancurkan lebih dulu, lalu browser diarahkan ke end-session
     * endpoint Keycloak supaya global session-nya ikut ditutup.
     */
    public function logoutSSO()
    {
        $user = Auth::user();
        $isAdminOrSimilar = $user && ! $user->hasAnyRole(['Pengunjung', 'Peminjam']);
        $viaSso = (bool) session('login_via_sso');

        $redirectTo = SSOController::terminateSession(request(), $viaSso, $isAdminOrSimilar);

        return redirect()->away($redirectTo);
    }

    /**
     * Logout biasa (login email/password).
     */
    public function logoutRegular()
    {
        $user = Auth::user();
        $isAdminOrSimilar = $user && ! $user->hasAnyRole(['Pengunjung', 'Peminjam']);

        $redirectTo = SSOController::terminateSession(request(), false, $isAdminOrSimilar);

        return redirect()->to($redirectTo)->with('success', 'Logout successful');
    }

    public function render()
    {
        return view('livewire.partials.navbar');
    }
}
