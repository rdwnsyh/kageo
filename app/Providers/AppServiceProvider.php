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
        // Grant all permissions to super_admin and Administrator roles
        Gate::before(function ($user, $ability) {
            return $user->hasAnyRole(['super_admin', 'Administrator']) ? true : null;
        });

        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);

        Activity::creating(function (Activity $activity) {
            $properties = $activity->properties ? collect($activity->properties) : collect();

            if (request()) {
                $properties = $properties->merge([
                    'ip_address' => request()->ip(),
                    'device_name' => request()->userAgent(),
                ]);
            }

            $activity->properties = $properties;
        });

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
