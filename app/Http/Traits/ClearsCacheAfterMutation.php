<?php

namespace App\Http\Traits;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

trait ClearsCacheAfterMutation
{
    /**
     * Очищает кэш после операции изменения данных
     */
    protected function clearCacheAfterMutation(string $type, ?int $id = null): void
    {
        switch ($type) {
            case 'products':
                $this->clearProductsCacheAfterMutation($id);
                break;
            case 'categories':
                $this->clearCategoriesCacheAfterMutation($id);
                break;
            case 'orders':
                $this->clearOrdersCacheAfterMutation($id);
                break;
            case 'cart':
                $this->clearCartCacheAfterMutation($id);
                break;
            case 'users':
                $this->clearUsersCacheAfterMutation($id);
                break;
        }
        
        // Всегда очищаем общие кэши
        $this->clearGeneralCacheAfterMutation();
    }
    
    /**
     * Очищает кэш товаров после мутации
     */
    protected function clearProductsCacheAfterMutation(?int $productId = null): void
    {
        Cache::forget('products:featured');
        Cache::forget('products:latest');
        Cache::forget('products:popular');
        
        if ($productId) {
            Cache::forget("products:details:{$productId}");
            Cache::forget("products:related:{$productId}");
        }
        
        // Очищаем кэш категорий, так как товары связаны с категориями
        $this->clearCategoriesCacheAfterMutation();
        
        Log::info('Products cache cleared after mutation', ['product_id' => $productId]);
    }
    
    /**
     * Очищает кэш категорий после мутации
     */
    protected function clearCategoriesCacheAfterMutation(?int $categoryId = null): void
    {
        Cache::forget('categories:tree');
        Cache::forget('categories:all');
        Cache::forget('categories:with_products');
        
        if ($categoryId) {
            Cache::forget("categories:details:{$categoryId}");
            Cache::forget("categories:products:{$categoryId}");
        }
        
        Log::info('Categories cache cleared after mutation', ['category_id' => $categoryId]);
    }
    
    /**
     * Очищает кэш заказов после мутации
     */
    protected function clearOrdersCacheAfterMutation(?int $orderId = null): void
    {
        Cache::forget('orders:statistics');
        Cache::forget('orders:recent');
        
        if ($orderId) {
            Cache::forget("orders:details:{$orderId}");
        }
        
        Log::info('Orders cache cleared after mutation', ['order_id' => $orderId]);
    }
    
    /**
     * Очищает кэш корзины после мутации
     */
    protected function clearCartCacheAfterMutation(?int $userId = null): void
    {
        if ($userId) {
            Cache::forget("cart:user:{$userId}");
            Cache::forget("cart:count:{$userId}");
        }
        
        Log::info('Cart cache cleared after mutation', ['user_id' => $userId]);
    }
    
    /**
     * Очищает кэш пользователей после мутации
     */
    protected function clearUsersCacheAfterMutation(?int $userId = null): void
    {
        Cache::forget('users:statistics');
        
        if ($userId) {
            Cache::forget("users:profile:{$userId}");
            Cache::forget("users:orders:{$userId}");
        }
        
        Log::info('Users cache cleared after mutation', ['user_id' => $userId]);
    }
    
    /**
     * Очищает общие кэши после мутации
     */
    protected function clearGeneralCacheAfterMutation(): void
    {
        Cache::forget('site_stats');
        Cache::forget('navigation_menu');
        Cache::forget('dashboard_stats');
        
        Log::info('General cache cleared after mutation');
    }
}
