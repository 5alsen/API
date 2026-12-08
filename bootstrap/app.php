<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Exceptions\DomainException;
use App\Shared\Http\ApiResponse;
use App\Shared\Http\ErrorCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $http = new class
            {
                use ApiResponse;
            };

            if ($exception instanceof ValidationException) {
                return $http->error(
                    $exception->getMessage(),
                    ErrorCode::ValidationError,
                    422,
                    $exception->errors(),
                );
            }

            if ($exception instanceof AuthenticationException) {
                $message = $exception->getMessage() !== '' ? $exception->getMessage() : 'Unauthenticated.';

                return $http->error($message, ErrorCode::Unauthenticated, 401);
            }

            if ($exception instanceof DomainException) {
                return $http->error(
                    $exception->getMessage(),
                    $exception->errorCode,
                    $exception->status,
                    null,
                    $exception->subCode(),
                );
            }

            if ($exception instanceof BusinessRuleException) {
                return $http->error(
                    $exception->getMessage(),
                    match ($exception->status) {
                        401 => ErrorCode::Unauthenticated,
                        403 => ErrorCode::Forbidden,
                        404 => ErrorCode::NotFound,
                        409 => ErrorCode::Conflict,
                        429 => ErrorCode::RateLimited,
                        500 => ErrorCode::ServerError,
                        default => ErrorCode::BusinessRuleViolation,
                    },
                    $exception->status,
                    null,
                    $exception->errorCode,
                );
            }

            if ($exception instanceof ThrottleRequestsException) {
                $response = $http->error(
                    'Too many requests. Please try again shortly.',
                    ErrorCode::RateLimited,
                    429,
                );
                $response->headers->add($exception->getHeaders());

                return $response;
            }

            if ($exception instanceof AuthorizationException || $exception instanceof AccessDeniedHttpException) {
                $message = $exception->getMessage() !== '' ? $exception->getMessage() : 'This action is unauthorized.';

                return $http->error($message, ErrorCode::Forbidden, 403);
            }

            if ($exception instanceof ModelNotFoundException || $exception instanceof NotFoundHttpException) {
                return $http->error('Not found.', ErrorCode::NotFound, 404);
            }

            if ($exception instanceof HttpExceptionInterface) {
                $status = $exception->getStatusCode();
                $message = $exception->getMessage() !== '' ? $exception->getMessage() : 'Request failed.';

                if ($status >= 500) {
                    $message = app()->isProduction() ? 'Server error.' : $message;
                }

                $code = ErrorCode::tryFromStatus($status);
                $response = $code === null
                    ? response()->json([
                        'success' => false,
                        'message' => $message,
                        'data' => null,
                        'meta' => null,
                        'errors' => null,
                        'code' => null,
                        'sub_code' => null,
                    ], $status)
                    : $http->error($message, $code, $status);

                $response->headers->add($exception->getHeaders());

                return $response;
            }

            $message = app()->isProduction()
                ? 'Server error.'
                : ($exception->getMessage() !== '' ? $exception->getMessage() : 'Server error.');

            return $http->error($message, ErrorCode::ServerError, 500);
        });
    })->create();
