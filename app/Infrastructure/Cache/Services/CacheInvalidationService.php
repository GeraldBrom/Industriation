<?php

declare(strict_types=1);

namespace App\Infrastructure\Cache\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CacheInvalidationService
{
    /**
     * Очищает кэш после операции изменения данных
     */
    public function invalidateAfterMutation(string $type, ?int $id = null): void
    {
        match ($type) {
            'products' => $this->invalidateProductsCache($id),
            'categories' => $this->invalidateCategoriesCache($id),
            'orders' => $this->invalidateOrdersCache($id),
            'cart' => $this->invalidateCartCache($id),
            'users' => $this->invalidateUsersCache($id),
            'manufacturers' => $this->invalidateManufacturersCache($id),
            default => null
        };
        
        // Всегда очищаем общие кэши
        $this->invalidateGeneralCache();
    }
    
    /**
     * Очищает кэш товаров после мутации
     */
    public function invalidateProductsCache(?int $productId = null): void
    {
        $keys = [
            'products:featured',
            'products:latest',
            'products:popular',
            'products:count'
        ];
        
        foreach ($keys as $key) {
            Cache::forget($key);
        }
        
        if ($productId) {
            Cache::forget("products:details:{$productId}");
            Cache::forget("products:related:{$productId}");
            Cache::forget("products:attributes:{$productId}");
        }
        
        // Очищаем кэш категорий, так как товары связаны с категориями
        $this->invalidateCategoriesCache();
        
        Log::info('Products cache invalidated', ['product_id' => $productId]);
    }
    
    /**
     * Очищает кэш категорий после мутации
     */
    public function invalidateCategoriesCache(?int $categoryId = null): void
    {
        $keys = [
            'categories:tree',
            'categories:all',
            'categories:with_products',
            'categories:root',
            'categories:navigation'
        ];
        
        foreach ($keys as $key) {
            Cache::forget($key);
        }
        
        if ($categoryId) {
            Cache::forget("categories:details:{$categoryId}");
            Cache::forget("categories:products:{$categoryId}");
            Cache::forget("categories:children:{$categoryId}");
            Cache::forget("categories:path:{$categoryId}");
        }
        
        Log::info('Categories cache invalidated', ['category_id' => $categoryId]);
    }
    
    /**
     * Очищает кэш заказов после мутации
     */
    public function invalidateOrdersCache(?int $orderId = null): void
    {
        $keys = [
            'orders:statistics',
            'orders:recent',
            'orders:status_counts'
        ];
        
        foreach ($keys as $key) {
            Cache::forget($key);
        }
        
        if ($orderId) {
            Cache::forget("orders:details:{$orderId}");
            Cache::forget("orders:items:{$orderId}");
        }
        
        Log::info('Orders cache invalidated', ['order_id' => $orderId]);
    }
    
    /**
     * Очищает кэш корзины после мутации
     */
    public function invalidateCartCache(?int $userId = null): void
    {
        if ($userId) {
            Cache::forget("cart:user:{$userId}");
            Cache::forget("cart:count:{$userId}");
            Cache::forget("cart:total:{$userId}");
        }
        
        Log::info('Cart cache invalidated', ['user_id' => $userId]);
    }
    
    /**
     * Очищает кэш пользователей после мутации
     */
    public function invalidateUsersCache(?int $userId = null): void
    {
        $keys = [
            'users:statistics',
            'users:roles_count',
            'users:recent'
        ];
        
        foreach ($keys as $key) {
            Cache::forget($key);
        }
        
        if ($userId) {
            Cache::forget("users:profile:{$userId}");
            Cache::forget("users:orders:{$userId}");
            Cache::forget("users:permissions:{$userId}");
        }
        
        Log::info('Users cache invalidated', ['user_id' => $userId]);
    }
    
    /**
     * Очищает кэш производителей после мутации
     */
    public function invalidateManufacturersCache(?int $manufacturerId = null): void
    {
        $keys = [
            'manufacturers:all',
            'manufacturers:active',
            'manufacturers:with_products'
        ];
        
        foreach ($keys as $key) {
            Cache::forget($key);
        }
        
        if ($manufacturerId) {
            Cache::forget("manufacturers:details:{$manufacturerId}");
            Cache::forget("manufacturers:products:{$manufacturerId}");
        }
        
        Log::info('Manufacturers cache invalidated', ['manufacturer_id' => $manufacturerId]);
    }
    
    /**
     * Очищает общие кэши после мутации
     */
    public function invalidateGeneralCache(): void
    {
        $keys = [
            'site_stats',
            'navigation_menu',
            'dashboard_stats',
            'featured_content',
            'homepage_data'
        ];
        
        foreach ($keys as $key) {
            Cache::forget($key);
        }
        
        Log::info('General cache invalidated');
    }
    
    /**
     * Очищает кэш по паттерну (поддерживается не всеми драйверами кэша)
     */
    public function invalidateByPattern(string $pattern): void
    {
        try {
            // Для Redis можно использовать паттерны
            if (config('cache.default') === 'redis') {
                $keys = Cache::getRedis()->keys($pattern);
                if (!empty($keys)) {
                    Cache::getRedis()->del($keys);
                }
            }
            
            Log::info('Cache invalidated by pattern', ['pattern' => $pattern]);
        } catch (\Exception $e) {
            Log::warning('Failed to invalidate cache by pattern', [
                'pattern' => $pattern,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Очищает все кэши (используйте с осторожностью)
     */
    public function invalidateAll(): void
    {
        Cache::flush();
        Log::warning('All cache invalidated');
    }
}
