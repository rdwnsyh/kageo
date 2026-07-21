<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureUserIsInternal;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');

        // Global middleware untuk subpath deployment — HARUS jalan sebelum
        // routing agar prefix (APP_BASE_PATH) di-strip untuk pencocokan route.
        $middleware->prepend(\App\Http\Middleware\ForceBasePath::class);
        $middleware->web(append: [
            \App\Http\Middleware\FrontendAccessControl::class,
            \App\Http\Middleware\CheckPasswordExpiration::class,
        ]);
        $middleware->alias([
            'cas.auth' => \App\Http\Middleware\CasAuthenticate::class,
            'filament.sso.logout' => \App\Http\Middleware\FilamentSSOLogout::class,
            'internal' => EnsureUserIsInternal::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'livewire/*'
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e, \Illuminate\Http\Request $request) {
            if ($request->is('admin*') || $request->is('kageo/admin*')) {
                abort(404);
            }
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() === 403) {
                if ($request->is('admin*') || $request->is('kageo/admin*')) {
                    abort(404);
                }
            }
        });
    })->create();
