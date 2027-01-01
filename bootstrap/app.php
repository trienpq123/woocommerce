<?php

use App\Http\Middleware\CheckTokenExpiry;
use App\Http\Middleware\PortfolioDemoAccess;
use App\Http\Middleware\RequestId;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\TwoFactorMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware) {
        if (env('TRUST_VERCEL_PROXY', false)) {
            $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        }

        $middleware->prepend(PortfolioDemoAccess::class);

        // Exclude IPN callbacks from CSRF verification
        $middleware->validateCsrfTokens(except: [
            'payment/momo/ipn',
            'payment/vnpay/ipn',
            'payment/ipn/*',
        ]);

        // add throttle middleware pasword reset
        $middleware->alias([
            'security-headers' => SecurityHeaders::class,
            'throttle:password-reset' => ThrottleRequests::class,
            'throttle:password-reset,1,1' => ThrottleRequests::class,
            'locale' => SetLocale::class,
            'request-id' => RequestId::class,
            '2fa' => TwoFactorMiddleware::class,
            'check.token.expiry' => CheckTokenExpiry::class,
            // spatie/laravel-permission (T13): use with the admin guard, e.g. permission:products.view,admin
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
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
