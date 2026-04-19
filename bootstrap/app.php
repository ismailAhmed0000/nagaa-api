<?php

use App\Http\Middleware\AssignRequestContext;
use App\Http\Middleware\AuthenticateIntegrationClient;
use App\Http\Middleware\EnsureIdempotencyKey;
use Illuminate\Http\Request;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->appendToGroup('api', AssignRequestContext::class);
        $middleware->alias([
            'integration.client' => AuthenticateIntegrationClient::class,
            'idempotency' => EnsureIdempotencyKey::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Throwable $throwable, Request $request) {
            if (! $request->expectsJson() && ! $request->is('api/*')) {
                return null;
            }

            $status = method_exists($throwable, 'getStatusCode')
                ? $throwable->getStatusCode()
                : HttpResponse::HTTP_INTERNAL_SERVER_ERROR;

            return response()->json([
                'success' => false,
                'message' => $throwable->getMessage() ?: 'Unexpected server error.',
                'error_code' => class_basename($throwable),
                'request_id' => $request->attributes->get('request_id'),
            ], $status);
        });
    })->create();
