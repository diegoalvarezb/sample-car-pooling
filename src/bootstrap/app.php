<?php

use App\Api\Middleware\ValidateAcceptHeader;
use App\Api\Middleware\ValidateFormRequest;
use App\Api\Middleware\ValidateJsonRequest;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../app/Api/Routes/api.php',
        apiPrefix: '/',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Remove web middleware group (we're API-only)
        $middleware->web(remove: [
            \Illuminate\Cookie\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        ]);

        // API middleware configuration
        $middleware->api(prepend: [
            ValidateAcceptHeader::class,
        ]);

        // Register custom middleware aliases
        $middleware->alias([
            'request.json' => ValidateJsonRequest::class,
            'request.form' => ValidateFormRequest::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Ensure all exceptions return JSON for API
        $exceptions->shouldRenderJsonWhen(fn () => true);

        // Handle validation exceptions
        $exceptions->render(function (ValidationException $exception) {
            $body = ['message' => $exception->getMessage()];

            return response()->json($body, 400);
        });

        // Handle method not allowed exceptions
        $exceptions->render(function (MethodNotAllowedHttpException $exception) {
            $body = ['message' => $exception->getMessage()];

            return response()->json($body, 400);
        });
    })->create();
