<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/login');
        $middleware->alias([
            'checkRole' => App\Http\Middleware\UserProfil\CheckRole::class,
            'checkFase' => App\Http\Middleware\UserProfil\CheckFase::class,
            'validateSettingRkbu' => App\Http\Middleware\ValidateSettingRkbuInput::class,
            'protectSettingRkbuReferences' => App\Http\Middleware\ProtectSettingRkbuReferences::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            $user = $request->user();
            $isSuperAdmin = false;
            try {
                $isSuperAdmin = $user?->hasRole('Super Admin') ?? false;
            } catch (Throwable) {
                // If roles cannot be loaded during an exception, show the safe page.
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
                return null;
            }

            $prepared = $exception;
            if ($exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                $status = 404;
            } elseif ($exception instanceof \Illuminate\Auth\Access\AuthorizationException) {
                $status = 403;
            } else {
                $status = $prepared instanceof HttpExceptionInterface
                    ? $prepared->getStatusCode()
                    : 500;
            }

            return app(\App\Services\ErrorNotificationService::class)
                ->response($request, $exception, $status);
        });
    })->create();
