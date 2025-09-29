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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Livewire\Auth\ResetPasswordPage;
use App\Livewire\Auth\ForgotPasswordPage;
use App\Http\Controllers\KoleksiController;
use App\Livewire\Auth\PasswordExpirationPage;
use App\Livewire\Auth\SSOLoginPage;
use App\Http\Controllers\Auth\CASController;
use App\Http\Controllers\Auth\LoginController;

// Public Routes - Dapat diakses tanpa login
Route::get('/', HomePage::class)->name('home');
Route::get('/categories', CategoriesPage::class);
Route::get('/koleksi', KoleksiPage::class);
Route::get('/koleksi/{id}', KoleksiDetailPage::class);
Route::get('/search', SearchPage::class);

// SSO Routes - Menggunakan CAS
Route::controller(CASController::class)->group(function () {
    Route::get('/login', 'authenticate')->name('login');  // Login utama langsung ke CAS
    Route::get('/cas/callback', 'callback')->name('cas.callback');
    Route::get('/logout', 'logout')->name('logout');
});

// Guest Routes - Hanya untuk user yang belum login
Route::middleware('guest')->group(function () {
    Route::get('/register', RegisterPage::class)->name('register');
    Route::get('/forgot', ForgotPasswordPage::class)->name('password.request');
    Route::get('/reset/{token}', ResetPasswordPage::class)->name('password.reset');
    Route::get('login', LoginPage::class)->name('login');
    Route::get('login/sso', [LoginController::class, 'sso'])
        ->middleware('cas')
        ->name('login.sso');
});

// Authentication Routes
Route::get('logout/sso', [LoginController::class, 'logoutSso'])
    ->name('logout.sso');

// Protected Routes - Memerlukan authentication
Route::middleware(['cas.auth'])->group(function () {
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
