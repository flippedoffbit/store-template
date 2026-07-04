<?php

use App\Http\Controllers\PaymentProxyWebhookController;
use App\Http\Controllers\PaymentWebhookController;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Outside the web/api groups: no session, cookies, or CSRF —
            // gateways and proxies POST here with no browser in the loop.
            // SubstituteBindings is added explicitly so {gateway:code}/
            // {proxy:code} still resolve via route-model binding (it's
            // normally supplied by the web/api middleware groups).
            Route::post('/webhooks/gateways/{gateway:code}', PaymentWebhookController::class)
                ->middleware(SubstituteBindings::class);
            Route::post('/webhooks/proxies/{proxy:code}', PaymentProxyWebhookController::class)
                ->middleware(SubstituteBindings::class);
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
