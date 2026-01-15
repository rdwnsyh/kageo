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
        // Hanya jalankan kalau bukan CLI
        if (!$this->app->runningInConsole()) {
            
            // 1. Handle HTTPS dari reverse proxy
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
                    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
            
            if ($isHttps) {
                URL::forceScheme('https');
            }
            
            // 2. Detect base path dari REQUEST_URI
            $requestUri = $_SERVER['REQUEST_URI'] ?? '';
            $scheme = $isHttps ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? '';
            
            // Cek kalau ada /kageo di path
            if (strpos($requestUri, '/kageo') === 0) {
                $baseUrl = $scheme . '://' . $host . '/kageo';
                URL::forceRootUrl($baseUrl);
            } else {
                // Kalau ga ada /kageo, set URL normal
                $baseUrl = $scheme . '://' . $host;
                URL::forceRootUrl($baseUrl);
            }
        }
    }
    
}
