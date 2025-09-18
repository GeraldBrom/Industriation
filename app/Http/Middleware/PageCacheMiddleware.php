<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Services\PageCacheService;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

class PageCacheMiddleware
{
    public function __construct(
        private PageCacheService $pageCacheService
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ...$options): BaseResponse
    {
        // Проверяем, включено ли кэширование
        if (!config('page_cache.enabled', true)) {
            return $next($request);
        }

        // Проверяем, можно ли кэшировать этот запрос
        if (!$this->shouldCache($request)) {
            return $next($request);
        }

        // Получаем конфигурацию для данной страницы
        $pageConfig = $this->pageCacheService->getPageConfig($request->url());
        
        // Генерируем ключ кэша
        $cacheKey = $this->pageCacheService->generateCacheKey($request, $pageConfig);
        
        // Пытаемся получить из кэша
        $cacheStore = config('page_cache.store') ?: config('cache.default');
        $cachedData = Cache::store($cacheStore)->get($cacheKey);
        
        if ($cachedData !== null) {
            $this->pageCacheService->updateStats('hit_read'); // Обновляем статистику
            return $this->createResponseFromCache($cachedData, $request);
        }

        // Если данных в кэше нет - это промах
        $this->pageCacheService->updateStats('miss');

        // Выполняем запрос
        $response = $next($request);

        // Кэшируем ответ, если он подходит для кэширования
        if ($this->shouldCacheResponse($response)) {
            $this->pageCacheService->cachePage(
                $cacheKey,
                $response->getContent(),
                $response->headers->all(),
                $response->getStatusCode(),
                $pageConfig
            );
            $this->pageCacheService->updateStats('hit_write'); // Статистика записи в кэш
        }

        return $response;
    }

    /**
     * Проверяет, следует ли кэшировать данный запрос
     */
    private function shouldCache(Request $request): bool
    {
        // Кэшируем только разрешенные HTTP методы
        $cacheableMethods = config('page_cache.cacheable_methods', ['GET', 'HEAD']);
        if (!in_array($request->method(), $cacheableMethods)) {
            return false;
        }

        // Проверяем исключенные пути
        $excludePaths = config('page_cache.exclude_paths', []);
        $currentPath = $request->getPathInfo();
        
        foreach ($excludePaths as $excludePath) {
            if (Str::is($excludePath, $currentPath)) {
                return false;
            }
        }

        // Не кэшируем запросы с неразрешенными query параметрами
        $allowedParams = config('page_cache.allowed_query_params', ['page', 'per_page', 'sort', 'order']);
        $queryParams = array_keys($request->query());
        $hasDisallowedParams = !empty(array_diff($queryParams, $allowedParams));
        
        if ($hasDisallowedParams) {
            return false;
        }

        // Не кэшируем запросы с POST данными
        if ($request->method() !== 'GET' && $request->method() !== 'HEAD' && !empty($request->all())) {
            return false;
        }

        return true;
    }

    /**
     * Проверяет, следует ли кэшировать ответ
     */
    private function shouldCacheResponse(BaseResponse $response): bool
    {
        $cacheableStatusCodes = config('page_cache.cacheable_status_codes', [200, 301, 302, 404]);
        return in_array($response->getStatusCode(), $cacheableStatusCodes);
    }

    /**
     * Создает ответ из кэшированных данных
     */
    private function createResponseFromCache(array $cachedData, Request $request): BaseResponse
    {
        $response = new Response(
            $cachedData['content'],
            $cachedData['status'],
            $cachedData['headers']
        );

        // Добавляем заголовки о кэшировании
        $response->headers->set('X-Cache', 'HIT');
        $response->headers->set('X-Cache-Date', date('r', $cachedData['cached_at']));
        
        // Добавляем debug заголовки, если включен debug режим
        if (config('page_cache.debug', false)) {
            $response->headers->set('X-Cache-Key', md5($request->url()));
            $response->headers->set('X-Cache-TTL', $cachedData['config']['ttl'] ?? 'default');
        }
        
        return $response;
    }
}
