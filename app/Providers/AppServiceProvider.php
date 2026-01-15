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
        // 1. Force HTTPS untuk reverse proxy
        if (request()->header('X-Forwarded-Proto') === 'https' || 
            (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) {
            URL::forceScheme('https');
            $_SERVER['HTTPS'] = 'on';
        }
        
        // 2. Auto-detect base path (hanya untuk web request)
        if (!$this->app->runningInConsole() && request()->getHttpHost()) {
            // Detect base path dari directory index.php
            $scriptPath = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
            $basePath = rtrim(dirname($scriptPath), '/');
            
            // Kalau basePath cuma '/' atau kosong, berarti root
            $basePath = ($basePath === '/' || $basePath === '\\') ? '' : $basePath;
            
            // Build full URL
            $scheme = request()->getScheme();
            $host = request()->getHttpHost();
            $fullUrl = $scheme . '://' . $host . $basePath;
            
            // Set ke Laravel
            URL::forceRootUrl($fullUrl);
            config(['app.url' => $fullUrl]);
        }
    }

    
}
