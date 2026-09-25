<?php

namespace App\Providers;

use App\Http\Responses\LoginResponse;
use App\Http\Responses\LogoutResponse;
use App\Models\Activity;
use App\Models\Export;
use App\Models\Import;
use App\Models\Role;
use App\Policies\ActivityPolicy;
use App\Policies\RolePolicy;
use Filament\Http\Responses\Auth\Contracts\LoginResponse as LoginResponseContract;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as SpatieRole;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bind custom Filament auth responses ke service container.
     *
     * LoginResponse: fix redirect setelah form login di subpath deployment.
     * ForceBasePath me-strip APP_BASE_PATH dari REQUEST_URI sehingga
     * $request->url() (dan url.intended yang disimpan Filament) tidak memuat
     * subpath. filament()->getUrl() menggunakan URL::forceRootUrl yang sudah
     * di-set ForceBasePath, sehingga selalu menghasilkan URL yang benar.
     */
    public function register(): void
    {
        $this->app->bind(LoginResponseContract::class, LoginResponse::class);
        $this->app->bind(LogoutResponseContract::class, LogoutResponse::class);

        // Model export/import Filament ber-UUID: Filament membuatnya lewat
        // app(Export::class) dan route unduhan me-resolve parameter lewat container.
        $this->app->bind(\Filament\Actions\Exports\Models\Export::class, Export::class);
        $this->app->bind(\Filament\Actions\Imports\Models\Import::class, Import::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot()
    {
        // Naikkan batas memori PHP untuk proses berat seperti impor CSV / Filament action
        @ini_set('memory_limit', '512M');
        // Subpath deployment di CONSOLE/QUEUE: ForceBasePath (yang menyetel
        // URL::forceRootUrl + strip prefix) HANYA jalan di request web. Di queue
        // worker / artisan, ia tidak jalan, sehingga URL yang di-generate (mis.
        // link "download failed rows" pada notifikasi import, atau URL di email)
        // memakai APP_URL tanpa prefix -> 404 di subpath. Set root manual dari
        // APP_URL + base_path supaya URL di console/queue ikut prefix (mis. /kageo).
        $consoleBasePath = (string) config('app.base_path', '');
        if ($consoleBasePath !== '' && $this->app->runningInConsole()) {
            URL::forceRootUrl(rtrim((string) config('app.url'), '/').$consoleBasePath);
        }

        // Grant all permissions to super_admin and Administrator roles
        Gate::before(function ($user, $ability) {
            return $user->hasAnyRole(['super_admin', 'Administrator']) ? true : null;
        });

        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(SpatieRole::class, RolePolicy::class);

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

        // Subpath deployment: route Livewire TIDAK boleh di-prefix manual.
        // ForceBasePath sudah (a) meng-strip prefix dari REQUEST_URI sebelum
        // routing, dan (b) memanggil URL::forceRootUrl(host + APP_BASE_PATH)
        // sehingga SEMUA URL yang di-generate otomatis dapat prefix "/kageo".
        //
        // Kalau route di sini didaftarkan sebagai "/kageo/livewire/update",
        // maka:
        //   - Endpoint yang dikirim ke browser jadi DOBEL prefix
        //     ("/kageo/kageo/livewire/update") karena getUpdateUri() memanggil
        //     url()->toRoute() yang menambah forced-root "/kageo" DI ATAS uri
        //     route yang sudah "/kageo/..." -> POST 419 "Page Expired".
        //   - Request masuk (setelah di-strip jadi "/livewire/update") tak
        //     cocok dengan route "/kageo/livewire/update".
        //
        // Maka: biarkan Livewire memakai default-nya yang prefix-less
        // ("/livewire/update", "/livewire/livewire.js") — konsisten dengan
        // route di routes/web.php. Prefix cukup dari forceRootUrl saja.

        // Tandatangani URL upload Livewire secara RELATIF (path saja), lalu prepend
        // base path. Tahan multi-host (domain/IP), proxy, dan beda http/https.
        // Berpasangan dengan App\Http\Controllers\LivewireUploadController.
        \Facades\Livewire\Features\SupportFileUploads\GenerateSignedUploadUrl::swap(
            new class extends GenerateSignedUploadUrl
            {
                public function forLocal()
                {
                    $basePath = (string) config('app.base_path', '');

                    $expiration = now()->addMinutes(
                        FileUploadConfiguration::maxUploadTime()
                    );

                    // Deploy di root domain: pakai perilaku standar Laravel (relatif).
                    if ($basePath === '') {
                        return URL::temporarySignedRoute(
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
                    $relative = '/livewire/upload-file?expires='.$expiration->getTimestamp();

                    $key = Config::get('app.key');
                    $key = is_array($key) ? ($key[0] ?? '') : $key;

                    $signature = hash_hmac('sha256', $relative, $key);

                    return $basePath.$relative.'&signature='.$signature;
                }
            }
        );
    }
}
