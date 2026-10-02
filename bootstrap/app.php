<?php

use App\Http\Controllers\MediaController;
use App\Http\Middleware\CheckKeycloakSession;
use App\Http\Middleware\CheckPasswordExpiration;
use App\Http\Middleware\EnsureUserIsInternal;
use App\Http\Middleware\FilamentSSOLogout;
use App\Http\Middleware\ForceBasePath;
use App\Http\Middleware\FrontendAccessControl;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Proxy file unggahan (lihat MediaController). Di luar grup "web"
        // agar tiap <img> tidak memulai/menulis session — kecuali folder
        // dokumen pribadi (KTP/surat) yang hanya untuk user yang sudah login.
        then: function () {
            $private = implode('|', MediaController::PRIVATE_DIRECTORIES);

            // Cukup baca session login — bukan seluruh grup "web", karena
            // FrontendAccessControl me-redirect admin ke /admin.
            Route::middleware([EncryptCookies::class, StartSession::class, 'auth'])
                ->get('/media/{folder}/{path}', [MediaController::class, 'private'])
                ->where(['folder' => $private, 'path' => '.*'])
                ->name('media.private');

            Route::get('/media/{path}', MediaController::class)
                ->where('path', "(?!(?:{$private})/).*")
                ->name('media');
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');

        // Global middleware untuk subpath deployment — HARUS jalan sebelum
        // routing agar prefix (APP_BASE_PATH) di-strip untuk pencocokan route.
        $middleware->prepend(ForceBasePath::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [
            FrontendAccessControl::class,
            // Sinkronisasi sesi SSO ESDM. No-op untuk sesi non-SSO.
            CheckKeycloakSession::class,
            CheckPasswordExpiration::class,
        ]);
        $middleware->alias([
            'keycloak.session' => CheckKeycloakSession::class,
            'filament.sso.logout' => FilamentSSOLogout::class,
            'internal' => EnsureUserIsInternal::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'livewire/*',
            // Webhook back-channel logout dikirim langsung dari server Keycloak,
            // tanpa membawa token CSRF aplikasi. Verifikasinya memakai signature
            // Logout Token (JWT), bukan CSRF.
            'auth/backchannel-logout',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if ($request->is('admin*') || $request->is('kageo/admin*')) {
                abort(404);
            }
        });

        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() === 403) {
                if ($request->is('admin*') || $request->is('kageo/admin*')) {
                    abort(404);
                }
            }
        });
    })->create();
