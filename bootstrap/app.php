<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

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
        //
    })->create();
