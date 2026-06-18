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
    public function boot()
    {
        Livewire::setUpdateRoute(function ($handle) {
           return Route::post(env('LIVEWIRE_UPDATE_URL'), $handle)->middleware(['web']);
        });

        Livewire::setScriptRoute(function ($handle) {
            return Route::get('/kageo/livewire/livewire.js', $handle);
        });
    }
}
