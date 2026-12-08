<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SetLocale;
use App\Shared\Exceptions\BusinessRuleException;
use App\Shared\Exceptions\DomainException;
use App\Shared\Http\ApiResponse;
use App\Shared\Http\ErrorCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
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

        $middleware->api(append: [
            SetLocale::class,
        ]);

        // After auth:sanctum so an authenticated call reads X-Locale once the
        // user is known. Login has no auth middleware, so it still sees the header.
        $middleware->appendToPriorityList(AuthenticatesRequests::class, SetLocale::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            // 405 and unauthenticated failures are raised before route middleware
            // finishes, so the header is applied here as well as in SetLocale.
            $locale = $request->header('X-Locale');
            if (is_string($locale) && in_array($locale, ['ar', 'en'], true)) {
                app()->setLocale($locale);
            }

            $http = new class
            {
                use ApiResponse;
            };

            if ($exception instanceof ValidationException) {
                return $http->error(
                    __('messages.validation_failed'),
                    ErrorCode::ValidationError,
                    422,
                    $exception->errors(),
                );
            }

            if ($exception instanceof AuthenticationException) {
                return $http->error(__('messages.unauthenticated'), ErrorCode::Unauthenticated, 401);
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
                    __('messages.rate_limited'),
                    ErrorCode::RateLimited,
                    429,
                );
                $response->headers->add($exception->getHeaders());

                return $response;
            }

            if ($exception instanceof AuthorizationException || $exception instanceof AccessDeniedHttpException) {
                return $http->error(__('messages.forbidden'), ErrorCode::Forbidden, 403);
            }

            if ($exception instanceof ModelNotFoundException || $exception instanceof NotFoundHttpException) {
                return $http->error(__('messages.not_found'), ErrorCode::NotFound, 404);
            }

            if ($exception instanceof HttpExceptionInterface) {
                $status = $exception->getStatusCode();
                $message = match ($status) {
                    405 => __('messages.method_not_allowed'),
                    415 => __('messages.unsupported_media_type'),
                    default => $exception->getMessage() !== '' ? $exception->getMessage() : __('messages.server_error'),
                };

                if ($status >= 500) {
                    $message = app()->isProduction()
                        ? __('messages.server_error')
                        : ($exception->getMessage() !== '' ? $exception->getMessage() : __('messages.server_error'));
                }

                $response = $http->error($message, ErrorCode::fromStatus($status), $status);

                $response->headers->add($exception->getHeaders());

                return $response;
            }

            $message = app()->isProduction()
                ? __('messages.server_error')
                : ($exception->getMessage() !== '' ? $exception->getMessage() : __('messages.server_error'));

            return $http->error($message, ErrorCode::ServerError, 500);
        });
    })->create();
