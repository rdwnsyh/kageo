<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Tautan verifikasi email dari pendaftaran. Setelah email terverifikasi,
 * akun eksternal langsung aktif (bisa login) dan menjadi Peminjam tanpa
 * persetujuan admin.
 *
 * Signature divalidasi terhadap URL yang direkonstruksi dari root aplikasi
 * (host + base path), bukan request()->url(), karena di deployment subpath
 * (/kageo) prefix sudah di-strip ForceBasePath sehingga middleware `signed`
 * bawaan selalu menolak tautan yang sah. Lihat LivewirePreviewController.
 */
class VerifyEmailController extends Controller
{
    public function __invoke(Request $request, string $uuid, string $hash): RedirectResponse
    {
        $signedUrl = rtrim(url('/'), '/').$request->getPathInfo();
        $queryString = (string) $request->server->get('QUERY_STRING');
        $original = Request::create($signedUrl.($queryString !== '' ? '?'.$queryString : ''));

        if (! URL::hasValidSignature($original)) {
            return redirect()->route('login')
                ->with('error', 'Tautan verifikasi tidak valid atau sudah kedaluwarsa. Silakan login untuk meminta tautan baru.');
        }

        $user = User::whereUuid($uuid)->first();

        if (! $user || ! hash_equals($hash, sha1($user->getEmailForVerification()))) {
            return redirect()->route('login')
                ->with('error', 'Tautan verifikasi tidak cocok dengan akun mana pun.');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('login')
                ->with('success', 'Email Anda sudah terverifikasi sebelumnya. Silakan login.');
        }

        $user->markEmailAsVerified();
        $user->promoteVisitorToBorrower();
        event(new Verified($user));

        return redirect()->route('login')
            ->with('success', 'Email berhasil diverifikasi. Akun Anda sudah aktif dan bisa langsung mengajukan peminjaman. Silakan login.');
    }
}
