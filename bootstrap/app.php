<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware) {
        // Exclude IPN callbacks from CSRF verification
        $middleware->validateCsrfTokens(except: [
            'payment/momo/ipn',
            'payment/vnpay/ipn',
            'payment/ipn/*',
        ]);

        // add throttle middleware pasword reset
        $middleware->alias([
            'security-headers' => \App\Http\Middleware\SecurityHeaders::class,
            'throttle:password-reset' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
            'throttle:password-reset,1,1' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
            'locale' => \App\Http\Middleware\SetLocale::class,
            'request-id' => \App\Http\Middleware\RequestId::class,
            '2fa' => \App\Http\Middleware\TwoFactorMiddleware::class,
            'check.token.expiry' => \App\Http\Middleware\CheckTokenExpiry::class,
            // spatie/laravel-permission (T13): use with the admin guard, e.g. permission:products.view,admin
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin/*')) {
                return route('admin.login');
            }

            return route('login');
        });
        $middleware->redirectUsersTo(function (Request $request) {
            if ($request->is('admin/*')) {
                return route('admin.dashboard');
            }

            return route('index');
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // custom page redirect for 404
        // dd($exceptions);
        // abort(404);
    })->create();
