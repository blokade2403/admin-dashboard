<?php

namespace App\Exceptions;

use Throwable;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        "current_password",
        "password",
        "password_confirmation",
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $exception)
    {
        $prepared = $this->prepareException($exception);
        $user = $request->user();
        $isSuperAdmin = false;
        try {
            $isSuperAdmin = $user?->hasRole('Super Admin') ?? false;
        } catch (Throwable) {
            // Fall back to the safe notification when role data is unavailable.
        }

        if (
            ! \App\Services\ErrorNotificationService::isEnabled()
            ||
            $request->expectsJson()
            || $exception instanceof ValidationException
            || $exception instanceof AuthenticationException
            || $exception instanceof HttpResponseException
            || ! $user
            || $isSuperAdmin
        ) {
            return parent::render($request, $exception);
        }

        $status = $prepared instanceof HttpExceptionInterface
            ? $prepared->getStatusCode()
            : 500;

        return app(\App\Services\ErrorNotificationService::class)
            ->response($request, $exception, $status);
    }
}
