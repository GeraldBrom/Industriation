<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Application\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class ProductCacheService
{
    private const CACHE_TTL = 900; // 15 минут для товаров
    private const CACHE_KEY_PREFIX = 'products:';
    private const CATALOG_CACHE_TTL = 1800; // 30 минут для каталога
    private const POPULAR_CACHE_TTL = 3600; // 1 час для популярных товаров
    private const FEATURED_CACHE_TTL = 7200; // 2 часа для рекомендуемых товаров
    private const CATEGORY_THRESHOLD = 20; // Порог для выбора стратегии запроса
    private const LONG_CACHE_TTL = 3600; // 1 час для редко изменяемых данных
    private const HEAVY_QUERY_CACHE_TTL = 1800; // 30 минут для тяжелых запросов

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
                    'products.slug',
                    'products.price',
                    'products.main_image',
                    'products.quantity',
                    'products.quantity_remote',
                    'products.quantity_days',
                    'products.is_featured',
                    'products.sort_order', // Добавляем sort_order для сортировки с DISTINCT
                ])
                ->with(['images' => function($query) {
                    $query->orderBy('sort_order')->limit(5); // Ограничиваем количество изображений
                }])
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
     * Получить кэшированные товары по категориям с фильтрами
     * ОПТИМИЗИРОВАНО: улучшен запрос с множественными категориями, добавлено кэширование
     */
    public function getProductsByCategoriesWithFilters(array $categoryIds, array $filters = [], int $page = 1, int $perPage = 40): array
    {
        // Сортируем ID категорий для стабильного ключа кэша
        sort($categoryIds);
        $filtersHash = md5(serialize($filters));
        $cacheKey = self::CACHE_KEY_PREFIX . 'categories_filtered:' . md5(implode(',', $categoryIds)) . ':filters:' . $filtersHash . ':page:' . $page . ':per:' . $perPage;

        return Cache::remember($cacheKey, self::CACHE_TTL, function() use ($categoryIds, $filters, $page, $perPage, $filtersHash) {

            // ОПТИМИЗАЦИЯ 1: Получаем общее количество отдельно с оптимизированным кэшем
            $totalCacheKey = self::CACHE_KEY_PREFIX . 'optimized_count:' . md5(implode(',', $categoryIds)) . ':filters:' . $filtersHash;

            // Для больших категорий увеличиваем время кэширования
            $countCacheTtl = count($categoryIds) > 200 ? self::HEAVY_QUERY_CACHE_TTL : self::LONG_CACHE_TTL;

            $total = Cache::remember($totalCacheKey, $countCacheTtl, function() use ($categoryIds, $filters) {
                return $this->getOptimizedProductsCount($categoryIds, $filters);
            });

            // ОПТИМИЗАЦИЯ 2: Улучшенный запрос для множественных категорий
            // Если категорий много (больше 20), используем JOIN, если мало - EXISTS
            $query = Product::active()
                ->select([
                    'products.id',
                    'products.name',
                    'products.sku',
                    'products.slug',
                    'products.price',
                    'products.main_image',
                    'products.quantity',
                    'products.quantity_remote',
                    'products.quantity_days',
                    'products.is_featured',
                    'products.sort_order',
                    'products.manufacturer_id',
                ])
                ->with(['images' => function($query) {
                    $query->orderBy('sort_order')->limit(3); // Уменьшаем с 5 до 3
                }]);

            // ОПТИМИЗИРОВАННЫЙ выбор стратегии запроса в зависимости от количества категорий
            $categoryCount = count($categoryIds);

            if ($categoryCount > self::CATEGORY_THRESHOLD) {
                // Для большого количества категорий используем JOIN + DISTINCT (быстрее в 2.8 раза!)
                $query->join('product_categories', 'products.id', '=', 'product_categories.product_id')
                      ->whereIn('product_categories.category_id', $categoryIds)
                      ->distinct();
            } else {
                // Для небольшого количества категорий используем EXISTS
                $query->whereExists(function($subQuery) use ($categoryIds) {
                    $subQuery->select(DB::raw(1))
                             ->from('product_categories')
                             ->whereColumn('product_categories.product_id', 'products.id')
                             ->whereIn('product_categories.category_id', $categoryIds);
                });
            }

            // Применяем фильтры
            $this->applyFiltersToQuery($query, $filters);

            // Сортировка
            $sortBy = $filters['sort'] ?? null;
            if ($sortBy) {
                $query->sortBy($sortBy);
            } else {
                $query->orderBy('products.sort_order')->orderBy('products.id');
            }

            // ОПТИМИЗАЦИЯ 3: Получаем данные с обычной пагинацией
            $offset = ($page - 1) * $perPage;
            $items = $query->offset($offset)->limit($perPage)->get();

            // Вычисляем пагинацию на основе кэшированного total
            $lastPage = (int) ceil($total / $perPage);

            return [
                'data' => $items,
                'pagination' => [
                    'current_page' => $page,
                    'last_page' => $lastPage,
                    'per_page' => $perPage,
                    'total' => $total,
                    'has_more_pages' => $page < $lastPage,
                ],
            ];
        });
    }

    /**
     * Оптимизированный подсчет товаров для категорий
     * ОПТИМИЗИРОВАНО: если категорий мало - используем EXISTS, если много - упрощенный COUNT с ограничениями
     */
    public function getOptimizedProductsCount(array $categoryIds, array $filters = []): int
    {
        // Если фильтров нет, используем быстрый подсчет без фильтров
        if (empty($filters['manufacturers']) && empty($filters['attributes']) && empty($filters['price'])) {
            return $this->getBaseCategoryProductsCount($categoryIds);
        }

        // Если фильтры есть, используем полный подсчет но с оптимизациями
        $query = Product::active();

        // ОПТИМИЗИРОВАННЫЙ выбор стратегии запроса в зависимости от количества категорий
        $categoryCount = count($categoryIds);

        if ($categoryCount > self::CATEGORY_THRESHOLD) {
            // Для большого количества категорий используем JOIN (без DISTINCT для COUNT)
            $query->join('product_categories', 'products.id', '=', 'product_categories.product_id')
                  ->whereIn('product_categories.category_id', $categoryIds);
        } else {
            // Для небольшого количества категорий используем EXISTS
            $query->whereExists(function($subQuery) use ($categoryIds) {
                $subQuery->select(DB::raw(1))
                         ->from('product_categories')
                         ->whereColumn('product_categories.product_id', 'products.id')
                         ->whereIn('product_categories.category_id', $categoryIds);
            });
        }

        // Применяем фильтры
        $this->applyFiltersToQuery($query, $filters);

        // Для COUNT с JOIN используем DISTINCT
        if ($categoryCount > self::CATEGORY_THRESHOLD) {
            return $query->distinct('products.id')->count('products.id');
        }

        return $query->count();
    }

    /**
     * Базовый быстрый подсчет товаров в категориях (без фильтров)
     * Кэшируется дольше, так как изменяется реже
     */
    private function getBaseCategoryProductsCount(array $categoryIds): int
    {
        $cacheKey = self::CACHE_KEY_PREFIX . 'base_count:' . md5(implode(',', $categoryIds));

        return Cache::remember($cacheKey, self::LONG_CACHE_TTL * 2, function() use ($categoryIds) {
            // Используем самый быстрый запрос для базового подсчета
            if (count($categoryIds) === 1) {
                // Для одной категории - простой JOIN
                return Product::active()
                    ->join('product_categories', 'products.id', '=', 'product_categories.product_id')
                    ->where('product_categories.category_id', $categoryIds[0])
                    ->count();
            }

            // Для множественных категорий - EXISTS (быстрее для COUNT)
            return Product::active()
                ->whereExists(function($subQuery) use ($categoryIds) {
                    $subQuery->select(DB::raw(1))
                             ->from('product_categories')
                             ->whereColumn('product_categories.product_id', 'products.id')
                             ->whereIn('product_categories.category_id', $categoryIds);
                })
                ->count();
        });
    }

    /**
     * Применить фильтры к запросу товаров
     */
    private function applyFiltersToQuery($query, array $filters): void
    {
        // Фильтр по производителям
        if (!empty($filters['manufacturers'])) {
            $manufacturerIds = array_filter($filters['manufacturers'], 'is_numeric');
            if (!empty($manufacturerIds)) {
                $query->whereIn('products.manufacturer_id', $manufacturerIds);
            }
        }

        // Фильтр по цене
        if (!empty($filters['price'])) {
            $priceFrom = $filters['price']['from'] ?? null;
            $priceTo = $filters['price']['to'] ?? null;
            
            if (is_numeric($priceFrom) && is_numeric($priceTo)) {
                $query->byPriceRange((float) $priceFrom, (float) $priceTo);
            } elseif (is_numeric($priceFrom)) {
                $query->where('products.price', '>=', (float) $priceFrom);
            } elseif (is_numeric($priceTo)) {
                $query->where('products.price', '<=', (float) $priceTo);
            }
        }

        // Фильтр по атрибутам (прямая схема: attributes[attribute_id][]=value)
        if (!empty($filters['attributes'])) {
            foreach ($filters['attributes'] as $attributeId => $values) {
                if (!empty($values) && is_array($values) && is_numeric($attributeId)) {
                    // Прямая фильтрация: attribute_id + значения
                    $query->whereHas('attributeValues', function ($q) use ($attributeId, $values) {
                        $q->where('attribute_id', $attributeId)
                          ->whereIn('value', $values);
                    });
                }
            }
        }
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
                    'products.slug',
                    'products.price',
                    'products.main_image',
                    'products.quantity',
                    'products.quantity_remote',
                    'products.quantity_days',
                    'products.is_featured',
                    'products.sort_order', // Всегда добавляем sort_order для сортировки
                ])
                ->with(['images' => function($query) {
                    $query->orderBy('sort_order')->limit(5); // Ограничиваем количество изображений
                }])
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
        if (Cache::supportsTags()) {
            Cache::tags(['products'])->flush();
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
        $this->clearCatalogCaches();
    }

    /**
     * Очистка кэша по префиксу (для драйверов без поддержки тегов)
     */
    private function clearCacheByPrefix(string $prefix): void
    {
        // Для database драйвера очищаем только основные ключи
        // В production лучше настроить Redis для полноценной работы с тегами
        
        // Основные ключи которые могут быть в кэше
        $commonKeys = [
            $prefix . 'categories:*',
            $prefix . 'search:*',
        ];

        // Простая очистка для database драйвера
        // Точные ключи неизвестны, поэтому очищаем общий кэш
        Cache::flush(); // Внимание: очищает весь кэш приложения!
        
        // В production рекомендуется использовать Redis для избежания полной очистки
    }

    /**
     * Получить кэшированные популярные товары
     */
    public function getPopularProducts(int $limit = 10): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . 'popular:limit:' . $limit;

        return Cache::remember($cacheKey, self::POPULAR_CACHE_TTL, function() use ($limit) {
            return Product::active()
                ->select([
                    'id', 'name', 'sku', 'slug', 'price', 'main_image',
                    'quantity', 'quantity_remote', 'quantity_days', 'is_featured'
                ])
                ->with(['images' => function($query) {
                    $query->orderBy('sort_order')->limit(3);
                }])
                ->where('is_featured', true)
                ->orderBy('sort_order')
                ->orderBy('views_count', 'desc')
                ->limit($limit)
                ->get()
                ->toArray();
        });
    }

    /**
     * Получить кэшированные рекомендуемые товары
     */
    public function getFeaturedProducts(int $limit = 10): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . 'featured:limit:' . $limit;

        return Cache::remember($cacheKey, self::FEATURED_CACHE_TTL, function() use ($limit) {
            return Product::active()
                ->select([
                    'id', 'name', 'sku', 'slug', 'price', 'main_image',
                    'quantity', 'quantity_remote', 'quantity_days', 'is_featured'
                ])
                ->with(['images' => function($query) {
                    $query->orderBy('sort_order')->limit(3);
                }])
                ->where('is_featured', true)
                ->orderBy('sort_order')
                ->limit($limit)
                ->get()
                ->toArray();
        });
    }

    /**
     * Получить кэшированные новинки
     */
    public function getLatestProducts(int $limit = 10): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . 'latest:limit:' . $limit;

        return Cache::remember($cacheKey, self::CACHE_TTL, function() use ($limit) {
            return Product::active()
                ->select([
                    'id', 'name', 'sku', 'slug', 'price', 'main_image',
                    'quantity', 'quantity_remote', 'quantity_days', 'created_at'
                ])
                ->with(['images' => function($query) {
                    $query->orderBy('sort_order')->limit(3);
                }])
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get()
                ->toArray();
        });
    }

    /**
     * Получить кэшированную статистику каталога
     */
    public function getCatalogStats(): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . 'stats';

        return Cache::remember($cacheKey, self::CATALOG_CACHE_TTL, function() {
            return [
                'total_products' => Product::active()->count(),
                'featured_products' => Product::active()->where('is_featured', true)->count(),
                'in_stock_products' => Product::active()->where('quantity', '>', 0)->count(),
                'categories_with_products' => DB::table('product_categories')
                    ->join('products', 'product_categories.product_id', '=', 'products.id')
                    ->where('products.status', true)
                    ->distinct('category_id')
                    ->count('category_id'),
                'price_range' => [
                    'min' => Product::active()->min('price') ?? 0,
                    'max' => Product::active()->max('price') ?? 0,
                ],
            ];
        });
    }

    /**
     * Получить кэшированные товары по производителю
     */
    public function getProductsByManufacturer(int $manufacturerId, int $page = 1, int $perPage = 40): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . 'manufacturer:' . $manufacturerId . ':page:' . $page . ':per:' . $perPage;

        return Cache::remember($cacheKey, self::CACHE_TTL, function() use ($manufacturerId, $page, $perPage) {
            $products = Product::active()
                ->select([
                    'id', 'name', 'sku', 'slug', 'price', 'main_image',
                    'quantity', 'quantity_remote', 'quantity_days', 'manufacturer_id'
                ])
                ->with(['images' => function($query) {
                    $query->orderBy('sort_order')->limit(5);
                }])
                ->where('manufacturer_id', $manufacturerId)
                ->orderBy('sort_order')
                ->orderBy('name')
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
     * Массовое кэширование популярных запросов
     */
    public function warmupCatalogCache(): array
    {
        $results = [];

        // Прогреваем статистику
        $results['stats'] = $this->getCatalogStats();

        // Прогреваем популярные товары
        $results['popular'] = $this->getPopularProducts(20);

        // Прогреваем рекомендуемые товары
        $results['featured'] = $this->getFeaturedProducts(20);

        // Прогреваем новинки
        $results['latest'] = $this->getLatestProducts(20);

        return $results;
    }

    /**
     * Очистить специфические кэши каталога
     */
    public function clearCatalogCaches(): void
    {
        $keys = [
            self::CACHE_KEY_PREFIX . 'stats',
            self::CACHE_KEY_PREFIX . 'popular:limit:10',
            self::CACHE_KEY_PREFIX . 'popular:limit:20',
            self::CACHE_KEY_PREFIX . 'featured:limit:10',
            self::CACHE_KEY_PREFIX . 'featured:limit:20',
            self::CACHE_KEY_PREFIX . 'latest:limit:10',
            self::CACHE_KEY_PREFIX . 'latest:limit:20',
        ];

        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }

    /**
     * Инвалидировать кэш по производителю
     */
    public function invalidateManufacturerCache(int $manufacturerId): void
    {
        // Очищаем кэш товаров производителя
        if (Cache::supportsTags()) {
            Cache::tags(['manufacturer_' . $manufacturerId])->flush();
        } else {
            $this->clearCacheByPattern(self::CACHE_KEY_PREFIX . 'manufacturer:' . $manufacturerId . ':*');
        }
    }

    /**
     * Очистка кэша по паттерну
     */
    private function clearCacheByPattern(string $pattern): void
    {
        try {
            if (config('cache.default') === 'redis') {
                $keys = Cache::getRedis()->keys($pattern);
                if (!empty($keys)) {
                    Cache::getRedis()->del($keys);
                }
            }
        } catch (\Exception $e) {
            // Fallback: очищаем весь кэш товаров
            $this->clearProductsCache();
        }
    }

    /**
     * Получить информацию о состоянии кэша
     */
    public function getCacheInfo(): array
    {
        $info = [
            'cache_driver' => config('cache.default'),
            'supports_tags' => Cache::supportsTags(),
            'cache_keys' => [],
        ];

        // Проверяем существование основных ключей кэша
        $checkKeys = [
            'stats' => self::CACHE_KEY_PREFIX . 'stats',
            'popular_10' => self::CACHE_KEY_PREFIX . 'popular:limit:10',
            'featured_10' => self::CACHE_KEY_PREFIX . 'featured:limit:10',
            'latest_10' => self::CACHE_KEY_PREFIX . 'latest:limit:10',
        ];

        foreach ($checkKeys as $name => $key) {
            $info['cache_keys'][$name] = Cache::has($key);
        }

        return $info;
    }

    /**
     * Получить размер кэша (приблизительно)
     */
    public function getCacheSize(): array
    {
        $size = ['total_keys' => 0, 'estimated_size' => 0];

        try {
            if (config('cache.default') === 'redis') {
                $keys = Cache::getRedis()->keys(self::CACHE_KEY_PREFIX . '*');
                $size['total_keys'] = count($keys);

                $totalSize = 0;
                foreach ($keys as $key) {
                    $totalSize += Cache::getRedis()->memory('usage', $key) ?? 0;
                }
                $size['estimated_size'] = $totalSize;
            }
        } catch (\Exception $e) {
            $size['error'] = $e->getMessage();
        }

        return $size;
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

    /**
     * Умный прогрев кэша для множественных категорий
     * Оптимизирован для обработки тяжелых запросов
     */
    public function warmupMultipleCategoriesCache(array $categoryGroups): array
    {
        $results = [];

        foreach ($categoryGroups as $groupName => $categoryIds) {
            $startTime = microtime(true);

            // Прогреваем только первую страницу для экономии ресурсов
            $result = $this->getProductsByCategoriesWithFilters($categoryIds, [], 1, 40);

            $duration = round((microtime(true) - $startTime) * 1000, 2);

            $results[$groupName] = [
                'categories_count' => count($categoryIds),
                'products_count' => $result['pagination']['total'] ?? 0,
                'duration_ms' => $duration,
                'strategy' => count($categoryIds) > self::CATEGORY_THRESHOLD ? 'JOIN' : 'EXISTS',
                'cache_warmed' => true
            ];
        }

        return $results;
    }

    /**
     * Получить статистику производительности кэша
     */
    public function getCachePerformanceStats(): array
    {
        $stats = [
            'cache_driver' => config('cache.default'),
            'redis_available' => extension_loaded('redis'),
            'supports_tags' => Cache::supportsTags(),
            'threshold_value' => self::CATEGORY_THRESHOLD,
            'cache_ttl_values' => [
                'products' => self::CACHE_TTL,
                'catalog' => self::CATALOG_CACHE_TTL,
                'heavy_queries' => self::HEAVY_QUERY_CACHE_TTL,
                'long_cache' => self::LONG_CACHE_TTL,
            ]
        ];

        // Проверяем подключение к Redis если доступен
        if ($stats['redis_available'] && config('cache.default') === 'redis') {
            try {
                $redis = Cache::getRedis();
                $stats['redis_info'] = [
                    'memory_usage' => $redis->info('memory')['used_memory_human'] ?? 'unknown',
                    'connected_clients' => $redis->info('clients')['connected_clients'] ?? 0,
                ];
            } catch (\Exception $e) {
                $stats['redis_error'] = $e->getMessage();
            }
        }

        return $stats;
    }
}
