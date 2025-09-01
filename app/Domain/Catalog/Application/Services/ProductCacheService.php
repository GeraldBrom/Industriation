<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Application\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

class ProductCacheService
{
    private const CACHE_TTL = 900; // 15 минут для товаров
    private const CACHE_KEY_PREFIX = 'products:';

    /**
     * Получить кэшированные товары по категориям
     */
    public function getProductsByCategories(array $categoryIds, int $page = 1, int $perPage = 40): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . 'categories:' . md5(implode(',', $categoryIds)) . ':page:' . $page . ':per:' . $perPage;

        return Cache::remember($cacheKey, self::CACHE_TTL, function() use ($categoryIds, $page, $perPage) {
            $products = Product::active()
                ->select([
                    'products.id',
                    'products.name',
                    'products.sku',
                    'products.price',
                    'products.main_image',
                    'products.quantity',
                    'products.quantity_remote',
                    'products.quantity_days',
                    'products.is_featured',
                    'products.sort_order', // Добавляем sort_order для сортировки с DISTINCT
                ])
                ->with('images') // Загружаем связанные изображения
                ->join('product_categories', 'products.id', '=', 'product_categories.product_id')
                ->whereIn('product_categories.category_id', $categoryIds)
                ->distinct()
                ->orderBy('products.sort_order')
                ->orderBy('products.name')
                ->paginate($perPage, ['*'], 'page', $page);

            return [
                'data' => $products->items(),
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                    'has_more_pages' => $products->hasMorePages(),
                ],
            ];
        });
    }

    /**
     * Получить кэшированные товары по поиску
     */
    public function searchProducts(string $query, ?int $categoryId = null, int $page = 1, int $perPage = 40): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . 'search:' . md5($query . ':cat:' . ($categoryId ?? 'all')) . ':page:' . $page;

        return Cache::remember($cacheKey, self::CACHE_TTL, function() use ($query, $categoryId, $page, $perPage) {
            $productsQuery = Product::active()
                ->select([
                    'products.id',
                    'products.name',
                    'products.sku',
                    'products.price',
                    'products.main_image',
                    'products.quantity',
                    'products.quantity_remote',
                    'products.quantity_days',
                    'products.is_featured',
                    'products.sort_order', // Всегда добавляем sort_order для сортировки
                ])
                ->with('images') // Загружаем связанные изображения
                ->where(function ($q) use ($query) {
                    $q->where('products.name', 'like', "%{$query}%")
                        ->orWhere('products.sku', 'like', "%{$query}%");
                });

            if ($categoryId) {
                $productsQuery->join('product_categories', 'products.id', '=', 'product_categories.product_id')
                             ->where('product_categories.category_id', $categoryId)
                             ->distinct();
            }

            $products = $productsQuery->orderBy('products.sort_order')->orderBy('products.name')->paginate($perPage, ['*'], 'page', $page);

            return [
                'data' => $products->items(),
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                    'has_more_pages' => $products->hasMorePages(),
                ],
            ];
        });
    }

    /**
     * Очистить кэш товаров
     */
    public function clearProductsCache(): void
    {
        $tags = Cache::supportsTags() ? ['products'] : null;
        if ($tags) {
            Cache::tags($tags)->flush();
        } else {
            // Если нет поддержки тегов, очищаем по префиксу (менее эффективно)
            $this->clearCacheByPrefix(self::CACHE_KEY_PREFIX);
        }
    }

    /**
     * Инвалидировать кэш конкретных товаров
     */
    public function invalidateProductCache(int $productId): void
    {
        // При изменении товара нужно очистить все связанные кэши
        $this->clearProductsCache();
    }

    /**
     * Очистка кэша по префиксу (для драйверов без поддержки тегов)
     */
    private function clearCacheByPrefix(string $prefix): void
    {
        try {
            // Используем Redis фасад для работы с Redis
            $keys = Redis::keys($prefix . '*');
            if (!empty($keys)) {
                Redis::del($keys);
            }
        } catch (\Exception $e) {
            // Если Redis недоступен, просто игнорируем
            // В production можно логировать ошибку
        }
    }

    /**
     * Предварительная загрузка популярных категорий в кэш
     */
    public function warmupPopularCategories(array $categoryIds): void
    {
        foreach ($categoryIds as $categoryId) {
            // Прогреваем первые 3 страницы для популярных категорий
            for ($page = 1; $page <= 3; $page++) {
                $this->getProductsByCategories([$categoryId], $page, 40);
            }
        }
    }
}
