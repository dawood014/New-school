<?php

use App\Http\Middleware\EnsureSchoolSubscription;
use App\Http\Middleware\EnsureUserHasPermission;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\TrackNavigation;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'permission' => EnsureUserHasPermission::class,
            'subscription' => EnsureSchoolSubscription::class,
        ]);

        $middleware->web(append: [
            TrackNavigation::class,
        ]);

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');
        $middleware->validateCsrfTokens(except: [
            'whatsapp/webhook',
            'payments/jazzcash/return',
            'payments/easypaisa/return',
            'biometric/ingest',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
