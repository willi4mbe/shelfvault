<?php

use App\Http\Middleware\EnsureApplicationInstallationState;
use App\Http\Middleware\EnsurePublicLibraryVisibility;
use App\Http\Middleware\SetAdminLocale;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            EnsureApplicationInstallationState::class,
            EnsurePublicLibraryVisibility::class,
            SetAdminLocale::class,
        ]);

        // Off by default: trusting every proxy would let visitors forge their address and skip login limits.
        $proxies = array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))));

        if ($proxies !== []) {
            $middleware->trustProxies(at: $proxies === ['*'] ? '*' : $proxies);
        }

        // An uninstalled app must send visitors to the installer before asking them to sign in.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: EnsureApplicationInstallationState::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['settings', 'secret_password']);
    })->create();
