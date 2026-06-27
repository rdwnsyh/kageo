<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;

use Illuminate\Support\Facades\Gate;
use Spatie\Activitylog\Models\Activity;
use App\Policies\ActivityPolicy;
use Spatie\Permission\Models\Role;
use App\Policies\RolePolicy;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot()
    {
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        if (config('app.env') !== 'local') {
            Livewire::setUpdateRoute(function ($handle) {
               return Route::post(env('LIVEWIRE_UPDATE_URL'), $handle)->middleware(['web']);
            });

            Livewire::setScriptRoute(function ($handle) {
                return Route::get('/kageo/livewire/livewire.js', $handle);
            });
        }
    }
}
