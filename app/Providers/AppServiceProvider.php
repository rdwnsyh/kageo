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

    public function boot(): void
    {
        // Force HTTPS and base path for production deployment
        if (config('app.env') === 'production') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
            
            // Set base path for subdirectory deployment (e.g., /kageo)
            $basePath = env('APP_BASE_PATH', '/kageo');
            if ($basePath && $basePath !== '/') {
                // Force root URL dengan base path
                $rootUrl = rtrim(config('app.url'), '/') . $basePath;
                \Illuminate\Support\Facades\URL::forceRootUrl($rootUrl);
                
                // Set request base URL
                if (isset($_SERVER['REQUEST_URI'])) {
                    $_SERVER['SCRIPT_NAME'] = $basePath . '/index.php';
                }
            }
        }
    }
    
}
