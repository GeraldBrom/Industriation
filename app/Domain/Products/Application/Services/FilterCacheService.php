<?php

declare(strict_types=1);

namespace App\Domain\Products\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class FilterCacheService
{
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
                DB::raw($categoryId . ' as category_id'),
                'pav.attribute_id',
                'pav.value_from as filter_value',
                DB::raw('COUNT(*) as products_count'),
                DB::raw('CASE 
                    WHEN pa.is_range = 1 THEN "range"
                    WHEN pa.type = "number" THEN "number"
                    ELSE "text"
                END as value_type'),
                DB::raw('MIN(CAST(pav.value_from AS DECIMAL)) as min_value'),
                DB::raw('MAX(CAST(pav.value_to AS DECIMAL)) as max_value')
            )
            ->whereNotNull('pav.value_from')
            ->groupBy('pav.attribute_id', 'pav.value_from')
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
        Cache::tags(["category_{$categoryId}"])->flush();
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
                    'error' => $e->getMessage()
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

        if (!$lastUpdate) {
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
}