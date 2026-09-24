<?php

namespace App\Livewire\Auth;

use App\Services\Auth\LoginOtpService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Langkah kedua login user eksternal: memasukkan kode OTP 6 digit
 * yang dikirim ke email. Login baru dianggap sukses setelah kode benar.
 */
class LoginOtpPage extends Component
{
    public string $code = '';

    public string $maskedEmail = '';

    public int $resendIn = 0;

    public function mount(LoginOtpService $otp)
    {
        $user = $otp->pendingUser();

        if (! $user) {
            $otp->cancel();

            return redirect()->route('login');
        }

        $this->maskedEmail = $this->maskEmail($user->email);
        $this->resendIn = $otp->resendAvailableIn($user);
    }

    public function verify(LoginOtpService $otp)
    {
        $this->code = preg_replace('/\D/', '', $this->code);

        $this->validate(
            ['code' => 'required|digits:6'],
            [
                'code.required' => 'Kode OTP wajib diisi.',
                'code.digits' => 'Kode OTP harus 6 digit angka.',
            ],
        );

        $user = $otp->pendingUser();

        if (! $user || LoginOtpService::requiresEmailVerification($user)) {
            $otp->cancel();
            session()->flash('error', 'Sesi verifikasi berakhir. Silakan login kembali.');

            return redirect()->route('login');
        }

        $result = $otp->verify($user, $this->code);

        if ($result === LoginOtpService::RESULT_OK) {
            $redirect = $otp->redirectTo();
            $remember = $otp->remember();
            $otp->cancel();

            Auth::login($user, $remember);
            session()->regenerate();

            // Login via password: bersihkan sisa state SSO (lihat LoginPage).
            session()->forget([
                'login_via_sso',
                'keycloak_session_sid',
                'keycloak_id_token',
                'keycloak_refresh_token',
                'last_session_check',
            ]);

            return redirect()->to($redirect);
        }

        $this->code = '';

        match ($result) {
            LoginOtpService::RESULT_EXPIRED => $this->addError('code', 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode.'),
            LoginOtpService::RESULT_LOCKED => $this->addError('code', 'Terlalu banyak kode salah. Silakan kirim ulang kode baru.'),
            default => $this->addError('code', 'Kode OTP salah. Sisa percobaan: '.$otp->remainingAttempts($user).'.'),
        };
    }

    public function resend(LoginOtpService $otp)
    {
        $user = $otp->pendingUser();

        if (! $user) {
            return redirect()->route('login');
        }

        $this->resendIn = $otp->resendAvailableIn($user);

        if ($this->resendIn > 0) {
            $this->addError('code', "Tunggu {$this->resendIn} detik sebelum mengirim ulang kode.");

            return;
        }

        try {
            $otp->send($user);
        } catch (\RuntimeException $e) {
            $this->addError('code', $e->getMessage());

            return;
        }

        $this->code = '';
        $this->resetErrorBag();
        $this->resendIn = LoginOtpService::RESEND_COOLDOWN_SECONDS;
        session()->flash('success', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    public function cancel(LoginOtpService $otp)
    {
        $otp->cancel();

        return redirect()->route('login');
    }

    protected function maskEmail(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visible = Str::substr($name, 0, min(2, Str::length($name)));

        return $visible.str_repeat('*', max(1, Str::length($name) - Str::length($visible))).'@'.$domain;
    }

    public function render()
    {
        return view('livewire.auth.login-otp-page', [
            'ttlMinutes' => LoginOtpService::TTL_MINUTES,
        ]);
    }
}
