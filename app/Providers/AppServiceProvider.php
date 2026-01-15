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
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
            URL::forceScheme('https');
        }
        
        if (!$this->app->runningInConsole()) {
            // Detect base path dari SCRIPT_NAME
            $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
            $basePath = rtrim(str_replace('/index.php', '', $scriptName), '/');
            
            if ($basePath && $basePath !== '') {
                // Set asset base path
                config(['app.asset_url' => $basePath]);
                
                // Set full URL
                $url = request()->getScheme() . '://' . request()->getHttpHost() . $basePath;
                URL::forceRootUrl($url);
            }
        }
    }

    
}
