<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Регистрируем middleware
        $middleware->alias([
            'web-auth' => \App\Http\Middleware\WebAuthMiddleware::class,
        ]);

        // Добавляем web-auth middleware ко всем web маршрутам
        $middleware->web(append: [
            \App\Http\Middleware\WebAuthMiddleware::class,
        ]);

        // Исключаем API маршруты корзины и заказов из CSRF защиты
        $middleware->validateCsrfTokens(except: [
            'api/cart/*',
            'api/orders/*',
        ]);
    })
    ->withCommands([
        \App\Console\Commands\FilterGenareteAtributeValue::class,
    ])
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
