<?php

use App\Livewire\CartPage;
use App\Livewire\HomePage;
use App\Livewire\CancelPage;
use App\Livewire\MyLoanPage;
use App\Livewire\SearchPage;
use App\Livewire\KoleksiPage;
use App\Livewire\SuccessPage;
use App\Livewire\CheckoutPage;
use App\Livewire\Auth\LoginPage;
use App\Livewire\CategoriesPage;
use App\Livewire\LoanDetailPage;
use App\Livewire\Auth\RegisterPage;
use App\Livewire\KoleksiDetailPage;
use Illuminate\Support\Facades\Route;
use App\Livewire\Auth\ResetPasswordPage;
use App\Livewire\Auth\ForgotPasswordPage;
use App\Livewire\Auth\PasswordExpirationPage;
use App\Http\Controllers\Auth\SSOController;

// Public Routes
Route::get('/', HomePage::class)->name('home');
Route::get('/categories', CategoriesPage::class)->name('categories');
Route::get('/koleksi', KoleksiPage::class)->name('koleksi');
Route::get('/koleksi/{id}', KoleksiDetailPage::class)->name('koleksi.show');
Route::get('/search', SearchPage::class)->name('search');
Route::get('/cart', CartPage::class)->name('cart');

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/register', RegisterPage::class)->name('register');
    Route::get('/forgot', ForgotPasswordPage::class)->name('password.request');
    Route::get('/reset/{token}', ResetPasswordPage::class)->name('password.reset');
    Route::get('/login', LoginPage::class)->name('login');
});

// SSO Routes — I AM ESDM (Keycloak / OIDC).
// Webhook back-channel logout WAJIB di luar middleware auth/guest: dipanggil
// server-to-server oleh Keycloak, tanpa cookie dan tanpa token CSRF.
Route::post('/auth/backchannel-logout', [SSOController::class, 'backchannelLogout'])
    ->name('sso.backchannel-logout');

Route::get('/login/sso', [SSOController::class, 'login'])->name('login.sso');
Route::get('/auth/callback', [SSOController::class, 'callback'])->name('sso.callback');
Route::match(['get', 'post'], '/logout/sso', [SSOController::class, 'logout'])->name('sso.logout');

// Admin route - redirect to SSO login  
// Route::get('/admin/login', [SSOController::class, 'login'])->name('filament.admin.auth.login');

// Protected Routes - User Eksternal Only
Route::middleware(['auth'])->group(function () {
    Route::get('/checkout', CheckoutPage::class)->name('checkout');
    Route::get('/my-loans', MyLoanPage::class)->name('my-loans');
    Route::get('/my-loans/{loan_id}', LoanDetailPage::class)->name('my-loans.show');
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
Route::post('/livewire/upload-file', [\App\Http\Controllers\LivewireUploadController::class, 'handle'])
    ->middleware(['web'])
    ->name('livewire.upload-file');