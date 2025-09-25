<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Subfission\Cas\Facades\Cas;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Api\SipegController;

class LoginController extends Controller
{
    protected $sipegController;

    public function __construct(SipegController $sipegController)
    {
        $this->sipegController = $sipegController;
    }

    public function sso(Request $request)
    {
        try {
            if (!cas()->checkAuthentication()) {
                return cas()->authenticate();
            }

            // Get NIP from CAS attributes
            $attributes = cas()->getAttributes();
            $nip = $attributes['employeeNumber'] ?? null;

            if (!$nip) {
                throw new \Exception('NIP tidak ditemukan di data CAS');
            }

            // Get user data from SIPEG API
            $sipegData = $this->sipegController->getPegawaiByNip($nip);

            // Find or create user
            $user = User::updateOrCreate(
                ['nip' => $nip],
                [
                    'name' => $sipegData['nama'] ?? cas()->user(),
                    'email' => $sipegData['email'] ?? "{$nip}@esdm.go.id"
                ]
            );

            Auth::login($user);

            // Store SIPEG data in session for later use
            session(['sipeg_data' => $sipegData]);

            return redirect()->intended('/dashboard');
        } catch (\Exception $e) {
            Log::error('SSO Error: ' . $e->getMessage());
            return redirect()->route('login')
                ->with('error', 'Gagal melakukan autentikasi SSO');
        }
    }

    public function logoutSso()
    {
        // Clear session data
        session()->forget(['pegawai_data', 'cas_authenticated']);

        // Logout dari Laravel
        Auth::logout();

        // Logout dari CAS
        return Cas::logout(route('login'));
    }
}
