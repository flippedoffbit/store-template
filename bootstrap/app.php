<?php

use App\Http\Controllers\PaymentProxyWebhookController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Middleware\AuthenticateApiCredential;
use App\Models\Redirect;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Outside the web/api groups: no session, cookies, or CSRF —
            // gateways and proxies POST here with no browser in the loop.
            // SubstituteBindings is added explicitly so {gateway:code}/
            // {proxy:code} still resolve via route-model binding (it's
            // normally supplied by the web/api middleware groups).
            Route::post('/webhooks/gateways/{gateway:code}', PaymentWebhookController::class)
                ->middleware([SubstituteBindings::class, 'throttle:webhooks']);
            Route::post('/webhooks/proxies/{proxy:code}', PaymentProxyWebhookController::class)
                ->middleware([SubstituteBindings::class, 'throttle:webhooks']);
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['api.credential' => AuthenticateApiCredential::class]);

        // Behind a TLS-terminating reverse proxy (the "shared" Docker mode),
        // trust it so the request scheme/host and client IP are read from the
        // X-Forwarded-* headers. This closure runs before config is loaded, so
        // read the raw env var (Docker passes it as a real process env var).
        $proxies = getenv('TRUSTED_PROXIES') ?: ($_SERVER['TRUSTED_PROXIES'] ?? '');

        if ($proxies !== '') {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        // Legacy/retired URLs resolve here before falling through to the
        // normal 404 — middleware can't run this check since the 404 is
        // only known once routing has already failed to match.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->isMethod('GET')) {
                return null;
            }

            $redirect = Redirect::query()
                ->where('from_path', ltrim($request->path(), '/'))
                ->where('is_active', true)
                ->first();

            if ($redirect === null) {
                return null;
            }

            $redirect->increment('hits');

            return redirect($redirect->to_path, $redirect->status_code);
        });
    })->create();
