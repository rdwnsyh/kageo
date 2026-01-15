<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as LogoutResponseContract;
use App\Http\Responses\LogoutResponse;
use Illuminate\Support\Facades\URL;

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

   public function boot()
    {
        // // Force HTTPS hanya kalau ada X-Forwarded-Proto
        // if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        //     URL::forceScheme('https');
        //     $_SERVER['HTTPS'] = 'on';
        // }
        
        // // Detect base path dari REQUEST_URI (untuk semua environment)
        // if (!$this->app->runningInConsole()) {
        //     $requestUri = $_SERVER['REQUEST_URI'] ?? '';
            
        //     // Cek apakah ada /kageo di awal URI
        //     if (strpos($requestUri, '/kageo') === 0) {
        //         // Pakai scheme yang sedang digunakan (auto detect http/https)
        //         $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
        //                 (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        //                 ? 'https' : 'http';
                
        //         $host = $_SERVER['HTTP_HOST'] ?? '';
        //         $fullUrl = $scheme . '://' . $host . '/kageo';
                
        //         URL::forceRootUrl($fullUrl);
        //         config(['app.url' => $fullUrl]);
        //     }
        // }
    }
    
}
