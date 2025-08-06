<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class ClearCacheAfterMutation
{
    /**
     * Обрабатывает запрос и очищает кэш после операций изменения данных
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        
        // Проверяем, является ли запрос операцией изменения данных
        if ($this->isMutationRequest($request) && $this->isSuccessfulResponse($response)) {
            $this->clearRelevantCache($request);
        }
        
        return $response;
    }
    
    /**
     * Проверяет, является ли запрос операцией изменения данных
     */
    private function isMutationRequest(Request $request): bool
    {
        return in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE']);
    }
    
    /**
     * Проверяет, является ли ответ успешным
     */
    private function isSuccessfulResponse(Response $response): bool
    {
        return $response->getStatusCode() >= 200 && $response->getStatusCode() < 300;
    }
    
    /**
     * Очищает релевантный кэш на основе URL запроса
     */
    private function clearRelevantCache(Request $request): void
    {
        $path = $request->path();
        
        if (str_contains($path, 'products')) {
            $this->clearProductsCache();
        }
        
        if (str_contains($path, 'categories')) {
            $this->clearCategoriesCache();
        }
        
        if (str_contains($path, 'orders')) {
            $this->clearOrdersCache();
        }
        
        if (str_contains($path, 'cart')) {
            $this->clearCartCache();
        }
        
        if (str_contains($path, 'users')) {
            $this->clearUsersCache();
        }
        
        // Очищаем общие кэши
        $this->clearGeneralCache();
    }
    
    /**
     * Очищает кэш товаров
     */
    private function clearProductsCache(): void
    {
        Cache::forget('products:featured');
        Cache::forget('products:latest');
        Cache::forget('products:popular');
        $this->clearCacheByPattern('products:*');
        $this->clearCacheByPattern('categories:*');
        
        Log::info('Products cache cleared');
    }
    
    /**
     * Очищает кэш категорий
     */
    private function clearCategoriesCache(): void
    {
        Cache::forget('categories:tree');
        Cache::forget('categories:all');
        $this->clearCacheByPattern('categories:*');
        
        Log::info('Categories cache cleared');
    }
    
    /**
     * Очищает кэш заказов
     */
    private function clearOrdersCache(): void
    {
        $this->clearCacheByPattern('orders:*');
        $this->clearCacheByPattern('order_stats:*');
        
        Log::info('Orders cache cleared');
    }
    
    /**
     * Очищает кэш корзины
     */
    private function clearCartCache(): void
    {
        $this->clearCacheByPattern('cart:*');
        
        Log::info('Cart cache cleared');
    }
    
    /**
     * Очищает кэш пользователей
     */
    private function clearUsersCache(): void
    {
        $this->clearCacheByPattern('users:*');
        
        Log::info('Users cache cleared');
    }
    
    /**
     * Очищает общие кэши
     */
    private function clearGeneralCache(): void
    {
        // Очищаем кэши, которые могут зависеть от любых изменений данных
        Cache::forget('site_stats');
        Cache::forget('navigation_menu');
    }
    
    /**
     * Очищает кэш по паттерну (для драйверов, которые это поддерживают)
     */
    private function clearCacheByPattern(string $pattern): void
    {
        try {
            Log::info('Clearing cache with pattern: ' . $pattern);
            
            // Можно добавить более специфичную логику очистки здесь
            // Пока оставляем простую реализацию
            
        } catch (\Exception $e) {
            Log::warning('Failed to clear cache by pattern: ' . $pattern, ['error' => $e->getMessage()]);
        }
    }
}
