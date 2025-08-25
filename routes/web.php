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

//Route::get('/', function () {
//    return view('welcome');
//});

Route::get('/', HomePage::class);
Route::get('/categories', CategoriesPage::class);
Route::get('/koleksi', KoleksiPage::class);
Route::get('/cart', CartPage::class);
Route::get('/koleksi/{id}', KoleksiDetailPage::class);
Route::get('/search', SearchPage::class);

Route::middleware('guest')->group(function () {
    Route::get('/login', LoginPage::class)->name('login');
    Route::get('/register', RegisterPage::class);
    Route::get('/forgot', ForgotPasswordPage::class)->name('password.request');
    Route::get('/reset/{token}', ResetPasswordPage::class)->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Route::get('/logout', function () {
        Auth::logout();
        return redirect('/');
    });
    Route::get('/checkout', CheckoutPage::class);
    Route::get('/my-loans', MyLoanPage::class);
    Route::get('/my-loans/{loan_id}', LoanDetailPage::class)->name('my-loans.show');

    Route::get('/success', SuccessPage::class)->name('success');
    Route::get('/cancel', CancelPage::class)->name('cancel');

    // Password expiration routes
    Route::get('/password/expired', PasswordExpirationPage::class)
        ->name('password.expired.show');
    Route::post('/password/expired/update', [PasswordExpirationPage::class, 'save'])
        ->name('password.expired.update');

    // Route::get('/get-storage-data', [KoleksiController::class, 'getStorageData'])->name('getStorageData');
    // Route::get('/get-laci-data', [KoleksiController::class, 'getLaciData'])->name('getLaciData');
    // Route::get('/get-slot-data', [KoleksiController::class, 'getSlotData'])->name('getSlotData');

});
