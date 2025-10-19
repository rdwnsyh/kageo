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
use Illuminate\Http\Request;
use App\Http\Controllers\Auth\SSOController;

// Public Routes - Dapat diakses tanpa login
Route::get('/', HomePage::class)->name('home');
Route::get('/categories', CategoriesPage::class);
Route::get('/koleksi', KoleksiPage::class);
Route::get('/koleksi/{id}', KoleksiDetailPage::class);
Route::get('/search', SearchPage::class);

// Guest Routes
Route::middleware('guest')->group(function () { // Jika menggunakan 'guest', pastikan tidak bertabrakan
    Route::get('/register', RegisterPage::class)->name('register');
    Route::get('/forgot', ForgotPasswordPage::class)->name('password.request');
    Route::get('/reset/{token}', ResetPasswordPage::class)->name('password.reset');
    Route::get('/login', LoginPage::class)->name('login');
});

// SSO Route (PISAHKAN dari guest middleware)
Route::get('/login/sso', [SSOController::class, 'login'])->name('login.sso');
Route::get('/login/sso/callback', [SSOController::class, 'login'])->name('login.sso.callback');
Route::get('/logout/sso', [SSOController::class, 'logout'])->name('logout.sso');
Route::post('/logout/sso', [SSOController::class, 'logout'])->name('logout.sso.post');

// Protected Routes - Memerlukan authentication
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
