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
        // Force HTTPS
        if (request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }
        
        // Detect base path dari REQUEST_URI
        if (!$this->app->runningInConsole()) {
            $requestUri = $_SERVER['REQUEST_URI'] ?? '';
            
            // Cek apakah ada /kageo di awal URI
            if (strpos($requestUri, '/kageo') === 0) {
                $scheme = request()->getScheme();
                $host = request()->getHttpHost();
                $fullUrl = $scheme . '://' . $host . '/kageo';
                
                URL::forceRootUrl($fullUrl);
                config(['app.url' => $fullUrl]);
            }
        }
    }

    
}
