<?php

use App\Http\Controllers\Auth\SSOController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\LivewirePreviewController;
use App\Http\Controllers\LivewireUploadController;
use App\Livewire\Auth\ForgotPasswordPage;
use App\Livewire\Auth\LoginOtpPage;
use App\Livewire\Auth\LoginPage;
use App\Livewire\Auth\PasswordExpirationPage;
use App\Livewire\Auth\RegisterPage;
use App\Livewire\Auth\ResetPasswordPage;
use App\Livewire\CancelPage;
use App\Livewire\CartPage;
use App\Livewire\CategoriesPage;
use App\Livewire\CheckoutPage;
use App\Livewire\HomePage;
use App\Livewire\KoleksiDetailPage;
use App\Livewire\KoleksiPage;
use App\Livewire\LoanDetailPage;
use App\Livewire\MyLoanPage;
use App\Livewire\SearchPage;
use App\Livewire\SuccessPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::get('/', HomePage::class)->name('home');
Route::get('/categories', CategoriesPage::class)->name('categories');
Route::get('/koleksi', KoleksiPage::class)->name('koleksi');
Route::get('/koleksi/{uuid}', KoleksiDetailPage::class)->name('koleksi.show');
Route::get('/search', SearchPage::class)->name('search');
Route::get('/cart', CartPage::class)->name('cart');

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/register', RegisterPage::class)->name('register');
    Route::get('/forgot', ForgotPasswordPage::class)->name('password.request');
    Route::get('/reset/{token}', ResetPasswordPage::class)->name('password.reset');
    Route::get('/login', LoginPage::class)->name('login');
    // Langkah kedua login user eksternal: kode OTP 6 digit via email.
    Route::get('/login/otp', LoginOtpPage::class)->name('login.otp');
});

// Email Verification Routes
Route::get('/email/verify', function () {
    return redirect()->route('login')->with('warning', 'Silakan periksa email Anda untuk tautan verifikasi.');
})->name('verification.notice');

Route::post('/email/verification-notification', function (Request $request) {
    $user = $request->user();
    if ($user && ! $user->hasVerifiedEmail()) {
        $user->sendEmailVerificationNotification();

        return back()->with('success', 'Tautan verifikasi baru telah dikirim ke email Anda.');
    }

    return back();
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// SSO Routes — I AM ESDM (Keycloak / OIDC).
// Webhook back-channel logout WAJIB di luar middleware auth/guest: dipanggil
// server-to-server oleh Keycloak, tanpa cookie dan tanpa token CSRF.
Route::post('/auth/backchannel-logout', [SSOController::class, 'backchannelLogout'])
    ->name('sso.backchannel-logout');

Route::get('/login/sso', [SSOController::class, 'login'])->name('login.sso');
Route::get('/auth/callback', [SSOController::class, 'callback'])->name('sso.callback');
Route::match(['get', 'post'], '/logout/sso', [SSOController::class, 'logout'])->name('sso.logout');

// Filament hanya mendaftarkan POST /admin/logout. GET ke URL itu (reload,
// tombol back, bookmark, atau diketik manual) sebelumnya berakhir 405.
// User yang masih login di-logout lewat jalur SSO yang sama; tamu cukup
// dikembalikan ke halaman login admin.
Route::get('/admin/logout', function (Request $request) {
    if (! Auth::check()) {
        return redirect()->route('filament.admin.auth.login');
    }

    return app(SSOController::class)->logout($request);
})->name('admin.logout.get');

// Admin route - redirect to SSO login
// Route::get('/admin/login', [SSOController::class, 'login'])->name('filament.admin.auth.login');

// Protected Routes - User Eksternal Only
Route::middleware(['auth'])->group(function () {
    Route::get('/checkout', CheckoutPage::class)->name('checkout');
    Route::get('/my-loans', MyLoanPage::class)->name('my-loans');
    Route::get('/my-loans/{uuid}', LoanDetailPage::class)->name('my-loans.show');
    Route::get('/success', SuccessPage::class)->name('success');
    Route::get('/cancel', CancelPage::class)->name('cancel');

    // Password expiration routes
    Route::get('/password/expired', PasswordExpirationPage::class)
        ->name('password.expired.show');
    Route::post('/password/expired/update', [PasswordExpirationPage::class, 'save'])
        ->name('password.expired.update');
});

// Override route upload Livewire → controller custom (validasi signature RELATIF).
// Path '/livewire/upload-file' = path setelah prefix /kageo di-strip ForceBasePath,
// jadi berlaku untuk deploy root maupun subpath. Nama sama = menimpa route default Livewire.
Route::post('/livewire/upload-file', [LivewireUploadController::class, 'handle'])
    ->middleware(['web'])
    ->name('livewire.upload-file');

// Override route preview file Livewire (temporaryUrl) → validasi signature memakai
// root ber-prefix, agar preview gambar tidak 401 di subpath. Nama sama = menimpa default.
Route::get('/livewire/preview-file/{filename}', [LivewirePreviewController::class, 'handle'])
    ->middleware(['web'])
    ->name('livewire.preview-file');

// Email Verification Route — tautan dari email pendaftaran. Setelah terverifikasi
// akun eksternal langsung aktif. Signature divalidasi di controller (aman untuk subpath).
Route::get('/email/verify/{uuid}/{hash}', VerifyEmailController::class)
    ->middleware(['throttle:6,1'])
    ->name('verification.verify');
