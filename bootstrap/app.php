<?php

use App\Exceptions\VideoProcessingException;
use App\Exceptions\VideoValidationException;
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
    ->withMiddleware(function (Middleware $middleware): void {
        // Behind the Caddy TLS reverse proxy the real request reaches nginx/php-fpm
        // over plain HTTP inside the Docker network. Trust the proxy so Laravel
        // reads X-Forwarded-* and treats the request as HTTPS (correct secure
        // cookies, absolute URLs, and scheme). Only Caddy can reach this service,
        // so trusting all proxies here is safe.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (VideoProcessingException $e, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            $status = $e instanceof VideoValidationException ? 422 : 500;

            return response()->json([
                'message' => $e->getMessage(),
                'step' => $e->step?->value,
            ], $status);
        });
    })->create();
