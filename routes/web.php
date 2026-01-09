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

// Semua route dibawah /kageo
Route::prefix('kageo')->group(function () {
    
    // Public Routes
    Route::get('/', HomePage::class)->name('home');
    Route::get('/categories', CategoriesPage::class);
    Route::get('/koleksi', KoleksiPage::class);
    Route::get('/koleksi/{id}', KoleksiDetailPage::class);
    Route::get('/search', SearchPage::class);
    Route::get('/cart', CartPage::class)->name('cart');
    
    // Guest Routes
    Route::middleware('guest')->group(function () {
        Route::get('/register', RegisterPage::class)->name('register');
        Route::get('/forgot', ForgotPasswordPage::class)->name('password.request');
        Route::get('/reset/{token}', ResetPasswordPage::class)->name('password.reset');
        Route::get('/login', LoginPage::class)->name('login');
    });
    
    // SSO Routes
    Route::get('/login/sso', [SSOController::class, 'login'])->name('login.sso');
    
    // Admin route - redirect to SSO login  
    Route::get('/admin/login', [SSOController::class, 'login'])->name('filament.admin.auth.login');
    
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
    
});