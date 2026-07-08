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
        $basePath = (string) config('app.base_path', '');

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
                    $basePath = (string) config('app.base_path', '');

                    $expiration = now()->addMinutes(
                        \Livewire\Features\SupportFileUploads\FileUploadConfiguration::maxUploadTime()
                    );

                    // Deploy di root domain: pakai perilaku standar Laravel (relatif).
                    if ($basePath === '') {
                        return \Illuminate\Support\Facades\URL::temporarySignedRoute(
                            'livewire.upload-file', $expiration, [], absolute: false,
                        );
                    }

                    // Deploy subpath (mis. /kageo): ForceBasePath memaksa root URL =
                    // host + basePath, sehingga temporarySignedRoute(absolute:false)
                    // IKUT menandatangani prefix ("/kageo/livewire/upload-file") — sebab
                    // URL "relatif" hanya membuang scheme+host, BUKAN path dari forced
                    // root. Padahal LivewireUploadController memvalidasi path TELANJANG
                    // "/livewire/upload-file" (prefix sudah di-strip ForceBasePath),
                    // sehingga signature tak pernah cocok -> 401.
                    //
                    // Solusi: tandatangani MANUAL terhadap path telanjang — identik dengan
                    // string yang dihitung URL::hasValidSignature(absolute:false) di
                    // controller (= '/'.$request->path().'?expires=...') — lalu pasang
                    // prefix untuk browser. Scheme/host tidak masuk hitungan (relatif),
                    // jadi tahan proxy/multi-host, TANPA memutasi state URL global
                    // (aman untuk console/queue/test yang tidak melewati ForceBasePath).
                    $relative = '/livewire/upload-file?expires=' . $expiration->getTimestamp();

                    $key = \Illuminate\Support\Facades\Config::get('app.key');
                    $key = is_array($key) ? ($key[0] ?? '') : $key;

                    $signature = hash_hmac('sha256', $relative, $key);

                    return $basePath . $relative . '&signature=' . $signature;
                }
            }
        );
    }
}
