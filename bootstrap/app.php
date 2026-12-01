<?php

use App\Http\Middleware\EnsureCustomerAccountIsActive;
use App\Http\Middleware\EnsureStorefrontAccountIsActive;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->routeIs('admin.*')) {
                return route('admin.login');
            }

            return Route::has('customer.login')
                ? route('customer.login')
                : route('home');
        });
        $middleware->redirectUsersTo(function (Request $request) {
            return $request->user()?->hasAnyRole('administrator')
                ? route('admin.dashboard')
                : route('home');
        });
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'customer.active' => EnsureCustomerAccountIsActive::class,
            'storefront.account.active' => EnsureStorefrontAccountIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
