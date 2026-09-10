<?php

namespace App\Http\Responses;

use App\Filament\Pages\Dashboard;
use Filament\Http\Responses\Auth\Contracts\LoginResponse as Contractable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Livewire\Features\SupportRedirects\Redirector;

class LoginResponse implements Contractable
{
    /**
     * Redirect setelah login Filament berhasil.
     *
     * Masalah subpath: ForceBasePath me-strip APP_BASE_PATH dari REQUEST_URI
     * agar router mencocokkan route tanpa prefix. Efek sampingnya, $request->url()
     * mengembalikan URL TANPA basepath (mis. https://domain/admin, bukan
     * https://domain/kageo/admin). Itulah nilai yang disimpan Filament sebagai
     * `url.intended` di session — sehingga redirect()->intended() mendarat di
     * /admin, bukan /kageo/admin.
     *
     * filament()->getUrl() menggunakan url() / route() Laravel yang memakai
     * URL::forceRootUrl (sudah di-set ForceBasePath ke host + basepath),
     * sehingga hasilnya selalu menyertakan subpath yang benar.
     */
    public function toResponse($request): RedirectResponse | Redirector
    {
        // Hapus url.intended yang mungkin salah (tanpa basepath) dari session.
        session()->forget('url.intended');

        $user = Auth::user();

        // User tanpa akses dashboard langsung diarahkan ke halaman pertama
        // yang berhak diakses, tanpa mampir dulu ke /admin (dashboard).
        if ($user && !$user->can('page_Dashboard')) {
            $targetUrl = Dashboard::getFirstAccessibleUrl($user);

            if ($targetUrl) {
                return redirect($targetUrl);
            }
        }

        return redirect(filament()->getUrl());
    }
}

