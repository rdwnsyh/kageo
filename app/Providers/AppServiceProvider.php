<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $parsedUrl = parse_url(URL::current());
        $host = $parsedUrl['host'] ?? null;

        // Pastikan host ada dan bukan central domain
        if ($host && ! in_array($host, config('tenancy.central_domains', []))) {

            Livewire::setUpdateRoute(function ($handle) {
                return Route::post('/livewire/update', $handle)
                    ->middleware([
                        'web',
                        InitializeTenancyByDomain::class,
                    ]);
            });

        }
    }
}
