<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class SearchPerformanceMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Засекаем время начала
        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);

        // Выполняем запрос
        $response = $next($request);

        // Вычисляем метрики производительности
        $executionTime = (microtime(true) - $startTime) * 1000; // в миллисекундах
        $memoryUsage = (memory_get_usage(true) - $startMemory) / 1024 / 1024; // в MB

        // Логируем медленные запросы
        $slowQueryThreshold = config('search.performance.slow_query_threshold', 1000);

        if ($executionTime > $slowQueryThreshold) {
            $this->logSlowQuery($request, $executionTime, $memoryUsage);
        }

        // Добавляем заголовки с метриками (только в debug режиме)
        if (config('search.performance.debug_enabled', false)) {
            $response->headers->set('X-Search-Execution-Time', round($executionTime, 2) . 'ms');
            $response->headers->set('X-Search-Memory-Usage', round($memoryUsage, 2) . 'MB');
            $response->headers->set('X-Search-Cache-Used', $this->wasCacheUsed($request) ? 'true' : 'false');
        }

        return $response;
    }

    /**
     * Логирование медленных запросов поиска
     */
    private function logSlowQuery(Request $request, float $executionTime, float $memoryUsage): void
    {
        $context = [
            'execution_time_ms' => round($executionTime, 2),
            'memory_usage_mb' => round($memoryUsage, 2),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'user_agent' => $request->userAgent(),
            'ip' => $request->ip(),
        ];

        // Добавляем параметры поиска если это поисковый запрос
        if ($this->isSearchRequest($request)) {
            $context['search_query'] = $request->input('q', '');
            $context['search_page'] = $request->input('page', 1);
            $context['search_per_page'] = $request->input('per_page', 20);
            $context['search_filters'] = $request->input('filters', []);
            $context['search_sort'] = $request->input('sort', []);
        }

        Log::warning('Медленный запрос поиска обнаружен', $context);
    }

    /**
     * Проверяем, является ли запрос поисковым
     */
    private function isSearchRequest(Request $request): bool
    {
        $searchRoutes = [
            'api/search',
            'search',
            'search/autocomplete',
            'api/search/autocomplete',
            'api/search/sku',
            'api/search/similar'
        ];

        $currentPath = trim($request->path(), '/');

        foreach ($searchRoutes as $route) {
            if (str_starts_with($currentPath, $route)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Определяем, использовался ли кэш (упрощенная версия)
     */
    private function wasCacheUsed(Request $request): bool
    {
        // Это упрощенная проверка, в реальности нужно интегрироваться с сервисом кэша
        return $request->headers->has('If-None-Match') ||
               $request->headers->has('If-Modified-Since') ||
               cache()->has('search_' . md5($request->fullUrl()));
    }
}