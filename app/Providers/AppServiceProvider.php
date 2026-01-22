<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as LogoutResponseContract;
use App\Http\Responses\LogoutResponse;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire; 

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind custom logout response for Filament
        $this->app->bind(LogoutResponseContract::class, LogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    // app/Providers/AppServiceProvider.php

    public function boot(): void
    {
        // Force Livewire asset path
        Livewire::setScriptRoute(function ($handle) {
            return \Illuminate\Support\Facades\Route::get('/kageo/livewire/livewire.js', $handle);
        });
    }
    
}
