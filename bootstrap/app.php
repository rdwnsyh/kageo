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
        // Register middleware alias
        // Add global middleware untuk base path
        $middleware->web(prepend: [
            \App\Http\Middleware\ForceBasePath::class,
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
        //
    })->create();
