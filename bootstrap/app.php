<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->group(base_path('routes/user.php'));
            Route::middleware('web')
                ->group(base_path('routes/static-page.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Регистрируем middleware
        $middleware->alias([
            'web-auth' => \App\Http\Middleware\WebAuthMiddleware::class,
            'debugbar-control' => \App\Http\Middleware\DebugBarControlMiddleware::class,
            'page-cache' => \App\Http\Middleware\PageCacheMiddleware::class,
        ]);

        // Добавляем middleware ко всем web маршрутам
        $middleware->web(append: [
            \App\Http\Middleware\WebAuthMiddleware::class,
            \App\Http\Middleware\NoIndexMiddleware::class,
        ]);

        // Исключаем API маршруты корзины и заказов из CSRF защиты
        $middleware->validateCsrfTokens(except: [
            'api/cart/*',
            'api/orders/*',
        ]);
    })
    ->withCommands([
        \App\Console\Commands\FilterGenareteAtributeValue::class,
        \App\Console\Commands\PageCacheCommand::class,
    ])
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
