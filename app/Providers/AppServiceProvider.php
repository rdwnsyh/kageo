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

        // Subpath deployment: semua endpoint Livewire di-prefix dengan APP_BASE_PATH.
        // Kosong = deploy di root, biarkan Livewire pakai default-nya.
        $basePath = rtrim((string) env('APP_BASE_PATH', ''), '/');

        if ($basePath !== '') {
            Livewire::setUpdateRoute(function ($handle) use ($basePath) {
                return Route::post($basePath . '/livewire/update', $handle)->middleware(['web']);
            });

            Livewire::setScriptRoute(function ($handle) use ($basePath) {
                return Route::get($basePath . '/livewire/livewire.js', $handle);
            });
        }

        // Tandatangani URL upload Livewire secara RELATIF (path saja), lalu prepend
        // base path. Tahan multi-host (domain/IP), proxy, dan beda http/https.
        // Berpasangan dengan App\Http\Controllers\LivewireUploadController.
        \Facades\Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl::swap(
            new class extends \Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl {
                public function forLocal()
                {
                    $basePath = rtrim((string) env('APP_BASE_PATH', ''), '/');

                    $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                        'livewire.upload-file',
                        now()->addMinutes(\Livewire\Features\SupportFileUploads\FileUploadConfiguration::maxUploadTime()),
                        [],
                        absolute: false,
                    );

                    return $basePath . $url;
                }
            }
        );
    }
}
