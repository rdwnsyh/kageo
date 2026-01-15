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
        // Deteksi HTTPS dari reverse proxy
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
            URL::forceScheme('https');
            $_SERVER['HTTPS'] = 'on';
        }
        
        // Auto detect base URL
        if (!$this->app->runningInConsole()) {
            $url = request()->getScheme() . '://' . request()->getHttpHost();
            
            // Deteksi sub-path
            $basePath = rtrim(dirname(request()->getScriptName()), '/');
            if ($basePath && $basePath !== '/') {
                $url .= $basePath;
            }
            
            URL::forceRootUrl($url);
        }
    }

    
}
