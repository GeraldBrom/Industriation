<?php

declare(strict_types=1);

namespace App\Domain\Products\Application\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FilterCacheService
{
    private const FILTERS_CACHE_TTL = 1800; // 30 минут для фильтров
    private const QUICK_FILTERS_TTL = 900; // 15 минут для быстрых фильтров
    private const CACHE_KEY_PREFIX = 'filters:';
    /**
     * Обновить кэш фильтров для категории
     */
    public function rebuildCategoryFiltersCache(int $categoryId): void
    {
        DB::transaction(function () use ($categoryId) {
            // Очищаем старый кэш для категории
            DB::table('category_filters_cache')
                ->where('category_id', $categoryId)
                ->delete();

            // Строим новый кэш фильтров
            $filters = $this->buildCategoryFilters($categoryId);

            // Массовая вставка новых данных
            if ($filters->isNotEmpty()) {
                $this->insertFiltersInBatches($filters);
            }
        });

        // Очищаем связанные кэши
        $this->clearRelatedCaches($categoryId);
    }

    /**
     * Построение фильтров для категории
     */
    private function buildCategoryFilters(int $categoryId): \Illuminate\Support\Collection
    {
        return DB::table('product_attribute_values as pav')
            ->join('product_attributes as pa', 'pav.attribute_id', '=', 'pa.id')
            ->join('products as p', 'pav.product_id', '=', 'p.id')
            ->join('product_categories as pc', 'p.id', '=', 'pc.product_id')
            ->where('pc.category_id', $categoryId)
            ->where('p.status', true)
            ->where('pa.is_filterable', true) // только фильтруемые атрибуты
            ->select(
                DB::raw($categoryId.' as category_id'),
                'pav.attribute_id',
                'pav.value as filter_value',
                DB::raw('COUNT(*) as products_count'),
                DB::raw('CASE 
                    WHEN pa.is_range = 1 THEN "range"
                    WHEN pa.type = "number" THEN "number"
                    ELSE "text"
                END as value_type'),
                DB::raw('MIN(CAST(pav.value AS DECIMAL)) as min_value'),
                DB::raw('MAX(CAST(pav.value_to AS DECIMAL)) as max_value')
            )
            ->whereNotNull('pav.value')
            ->groupBy('pav.attribute_id', 'pav.value')
            ->having('products_count', '>', 0)
            ->get();
    }

    /**
     * Вставка фильтров батчами для оптимизации производительности
     */
    private function insertFiltersInBatches(\Illuminate\Support\Collection $filters): void
    {
        $now = now();

        foreach ($filters->chunk(1000) as $chunk) {
            DB::table('category_filters_cache')->insert(
                $chunk->map(function ($filter) use ($now) {
                    return [
                        'category_id' => $filter->category_id,
                        'attribute_id' => $filter->attribute_id,
                        'filter_value' => $filter->filter_value,
                        'products_count' => $filter->products_count,
                        'value_type' => $filter->value_type,
                        'min_value' => $filter->min_value,
                        'max_value' => $filter->max_value,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                })->toArray()
            );
        }
    }

    /**
     * Очистка связанных кэшей
     */
    private function clearRelatedCaches(int $categoryId): void
    {
        Cache::forget("category_filters_{$categoryId}");
        Cache::forget(self::CACHE_KEY_PREFIX . "category_{$categoryId}");
        Cache::forget(self::CACHE_KEY_PREFIX . "quick_category_{$categoryId}");
        Cache::forget(self::CACHE_KEY_PREFIX . "manufacturers_category_{$categoryId}");
        Cache::forget(self::CACHE_KEY_PREFIX . "price_range_category_{$categoryId}");

        if (Cache::supportsTags()) {
            Cache::tags(["category_{$categoryId}"])->flush();
        }
    }

    /**
     * Массовое обновление кэша для нескольких категорий
     */
    public function rebuildMultipleCategoriesCache(array $categoryIds): array
    {
        $results = [];

        foreach ($categoryIds as $categoryId) {
            try {
                $this->rebuildCategoryFiltersCache($categoryId);
                $results[$categoryId] = ['success' => true];
            } catch (\Exception $e) {
                $results[$categoryId] = [
                    'success' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * Получить статистику кэша фильтров для категории
     */
    public function getCacheStats(int $categoryId): array
    {
        $stats = DB::table('category_filters_cache')
            ->where('category_id', $categoryId)
            ->selectRaw('
                COUNT(*) as total_filters,
                COUNT(DISTINCT attribute_id) as unique_attributes,
                SUM(products_count) as total_products_count,
                MIN(created_at) as cache_created_at,
                MAX(updated_at) as cache_updated_at
            ')
            ->first();

        return [
            'category_id' => $categoryId,
            'total_filters' => $stats->total_filters ?? 0,
            'unique_attributes' => $stats->unique_attributes ?? 0,
            'total_products_count' => $stats->total_products_count ?? 0,
            'cache_created_at' => $stats->cache_created_at,
            'cache_updated_at' => $stats->cache_updated_at,
            'cache_exists' => ($stats->total_filters ?? 0) > 0,
        ];
    }

    /**
     * Проверить необходимость обновления кэша
     */
    public function shouldRebuildCache(int $categoryId, int $maxAgeMinutes = 60): bool
    {
        $lastUpdate = DB::table('category_filters_cache')
            ->where('category_id', $categoryId)
            ->max('updated_at');

        if (! $lastUpdate) {
            return true; // Кэш не существует
        }

        $lastUpdateTime = \Carbon\Carbon::parse($lastUpdate);

        return $lastUpdateTime->diffInMinutes(now()) > $maxAgeMinutes;
    }

    /**
     * Очистить весь кэш фильтров для категории
     */
    public function clearCategoryCache(int $categoryId): bool
    {
        try {
            DB::table('category_filters_cache')
                ->where('category_id', $categoryId)
                ->delete();

            $this->clearRelatedCaches($categoryId);

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Получить кэшированные фильтры для категории
     */
    public function getCachedFiltersForCategory(int $categoryId): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . "category_{$categoryId}";

        return Cache::remember($cacheKey, self::FILTERS_CACHE_TTL, function() use ($categoryId) {
            return DB::table('category_filters_cache')
                ->where('category_id', $categoryId)
                ->orderBy('attribute_id')
                ->orderByDesc('products_count')
                ->get()
                ->groupBy('attribute_id')
                ->map(function($filterValues) {
                    return [
                        'attribute_id' => $filterValues->first()->attribute_id,
                        'values' => $filterValues->map(function($value) {
                            return [
                                'value' => $value->filter_value,
                                'count' => $value->products_count,
                                'type' => $value->value_type,
                                'min_value' => $value->min_value,
                                'max_value' => $value->max_value,
                            ];
                        })->toArray(),
                        'total_products' => $filterValues->sum('products_count'),
                    ];
                })
                ->toArray();
        });
    }

    /**
     * Получить быстрые фильтры (только основные)
     */
    public function getQuickFiltersForCategory(int $categoryId): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . "quick_category_{$categoryId}";

        return Cache::remember($cacheKey, self::QUICK_FILTERS_TTL, function() use ($categoryId) {
            // Получаем только топ-5 значений для каждого атрибута
            return DB::table('category_filters_cache')
                ->select('attribute_id', 'filter_value', 'products_count', 'value_type')
                ->where('category_id', $categoryId)
                ->whereRaw('(
                    SELECT COUNT(*)
                    FROM category_filters_cache c2
                    WHERE c2.category_id = category_filters_cache.category_id
                    AND c2.attribute_id = category_filters_cache.attribute_id
                    AND c2.products_count >= category_filters_cache.products_count
                ) <= 5')
                ->orderBy('attribute_id')
                ->orderByDesc('products_count')
                ->get()
                ->groupBy('attribute_id')
                ->toArray();
        });
    }

    /**
     * Получить кэшированные фильтры по производителям
     */
    public function getCachedManufacturerFilters(int $categoryId): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . "manufacturers_category_{$categoryId}";

        return Cache::remember($cacheKey, self::FILTERS_CACHE_TTL, function() use ($categoryId) {
            return DB::table('products as p')
                ->join('product_categories as pc', 'p.id', '=', 'pc.product_id')
                ->join('manufacturers as m', 'p.manufacturer_id', '=', 'm.id')
                ->where('pc.category_id', $categoryId)
                ->where('p.status', true)
                ->whereNotNull('p.manufacturer_id')
                ->select('m.id', 'm.name', DB::raw('COUNT(DISTINCT p.id) as products_count'))
                ->groupBy('m.id', 'm.name')
                ->having('products_count', '>', 0)
                ->orderByDesc('products_count')
                ->limit(50)
                ->get()
                ->toArray();
        });
    }

    /**
     * Получить кэшированные диапазоны цен для категории
     */
    public function getCachedPriceRangeForCategory(int $categoryId): array
    {
        $cacheKey = self::CACHE_KEY_PREFIX . "price_range_category_{$categoryId}";

        return Cache::remember($cacheKey, self::FILTERS_CACHE_TTL, function() use ($categoryId) {
            $result = DB::table('products as p')
                ->join('product_categories as pc', 'p.id', '=', 'pc.product_id')
                ->where('pc.category_id', $categoryId)
                ->where('p.status', true)
                ->where('p.price', '>', 0)
                ->selectRaw('MIN(p.price) as min_price, MAX(p.price) as max_price, COUNT(p.id) as products_count')
                ->first();

            return [
                'min' => (float) ($result->min_price ?? 0),
                'max' => (float) ($result->max_price ?? 0),
                'products_count' => (int) ($result->products_count ?? 0),
            ];
        });
    }

    /**
     * Получить комплексные фильтры для категории
     */
    public function getCompleteFiltersForCategory(int $categoryId): array
    {
        return [
            'attributes' => $this->getCachedFiltersForCategory($categoryId),
            'manufacturers' => $this->getCachedManufacturerFilters($categoryId),
            'price_range' => $this->getCachedPriceRangeForCategory($categoryId),
            'category_id' => $categoryId,
            'cached_at' => now()->toISOString(),
        ];
    }

    /**
     * Массовое прогревание кэша фильтров
     */
    public function warmupFiltersCache(array $categoryIds): array
    {
        $results = [];

        foreach ($categoryIds as $categoryId) {
            try {
                // Прогреваем основные фильтры
                $this->getCachedFiltersForCategory($categoryId);

                // Прогреваем быстрые фильтры
                $this->getQuickFiltersForCategory($categoryId);

                // Прогреваем производителей
                $this->getCachedManufacturerFilters($categoryId);

                // Прогреваем диапазон цен
                $this->getCachedPriceRangeForCategory($categoryId);

                $results[$categoryId] = ['success' => true, 'cached_at' => now()];
            } catch (\Exception $e) {
                $results[$categoryId] = [
                    'success' => false,
                    'error' => $e->getMessage(),
                ];

                Log::error("Failed to warm up filters cache for category {$categoryId}", [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        return $results;
    }

    /**
     * Получить статистику кэша по всем категориям
     */
    public function getCacheStatsForAllCategories(): array
    {
        $stats = DB::table('category_filters_cache')
            ->selectRaw('
                COUNT(DISTINCT category_id) as categories_count,
                COUNT(*) as total_filters,
                AVG(products_count) as avg_products_per_filter,
                MIN(created_at) as oldest_cache,
                MAX(updated_at) as newest_cache
            ')
            ->first();

        return [
            'categories_cached' => $stats->categories_count ?? 0,
            'total_filter_values' => $stats->total_filters ?? 0,
            'avg_products_per_filter' => round($stats->avg_products_per_filter ?? 0, 2),
            'oldest_cache' => $stats->oldest_cache,
            'newest_cache' => $stats->newest_cache,
        ];
    }

    /**
     * Очистить весь кэш фильтров
     */
    public function clearAllFiltersCache(): bool
    {
        try {
            // Очищаем таблицу кэша
            DB::table('category_filters_cache')->truncate();

            // Очищаем Laravel кэш
            if (Cache::supportsTags()) {
                Cache::tags(['filters'])->flush();
            } else {
                $this->clearCacheByPrefix(self::CACHE_KEY_PREFIX);
            }

            Log::info('All filters cache cleared successfully');
            return true;
        } catch (\Exception $e) {
            Log::error('Failed to clear all filters cache', [
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Очистка кэша по префиксу
     */
    private function clearCacheByPrefix(string $prefix): void
    {
        try {
            if (config('cache.default') === 'redis') {
                $keys = Cache::getRedis()->keys($prefix . '*');
                if (!empty($keys)) {
                    Cache::getRedis()->del($keys);
                }
            } else {
                // Для других драйверов очищаем известные ключи
                $categories = DB::table('categories')->pluck('id');
                foreach ($categories as $categoryId) {
                    Cache::forget($prefix . "category_{$categoryId}");
                    Cache::forget($prefix . "quick_category_{$categoryId}");
                    Cache::forget($prefix . "manufacturers_category_{$categoryId}");
                    Cache::forget($prefix . "price_range_category_{$categoryId}");
                }
            }
        } catch (\Exception $e) {
            Log::warning('Failed to clear cache by prefix', [
                'prefix' => $prefix,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Получить информацию о состоянии кэша фильтров
     */
    public function getFiltersCacheInfo(): array
    {
        $info = [
            'cache_driver' => config('cache.default'),
            'supports_tags' => Cache::supportsTags(),
            'database_cache_stats' => $this->getCacheStatsForAllCategories(),
            'laravel_cache_keys' => [],
        ];

        // Проверяем наличие ключей в Laravel кэше
        $sampleCategoryIds = [1, 2, 3]; // Пример ID категорий
        foreach ($sampleCategoryIds as $categoryId) {
            $info['laravel_cache_keys']["category_{$categoryId}"] = Cache::has(self::CACHE_KEY_PREFIX . "category_{$categoryId}");
            $info['laravel_cache_keys']["quick_category_{$categoryId}"] = Cache::has(self::CACHE_KEY_PREFIX . "quick_category_{$categoryId}");
        }

        return $info;
    }
}
