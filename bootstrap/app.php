<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Register middleware aliases
        $middleware->alias([
            'auth' => \App\Http\Middleware\Authenticate::class,
            'admin' => \App\Http\Middleware\AdminOnly::class,
        ]);

        // Exclude form submission routes from CSRF protection since the
        // standalone PHP pages use their own CSRF token system.
        $middleware->validateCsrfTokens(except: [
            '/auth/login',
            '/vendors/store',
            '/vendors/update/*',
            '/stalls/store',
            '/stalls/update/*',
            '/allocations/store',
            '/allocations/transfer',
            '/allocations/cancel',
            '/payments/store',
            '/users/store',
            '/users/update/*',
            '/settings/update-password',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

// Set custom config path to avoid conflicts with existing config/ files
$app->useConfigPath(__DIR__.'/../config/laravel');

return $app;
