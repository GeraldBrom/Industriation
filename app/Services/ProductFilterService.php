<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Jobs\UpdateCategoryFiltersJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductFilterService
{
    /**
     * Фильтрация товаров по категории и атрибутам
     * Аналог WooCommerce WC_Product_Query, но оптимизированный
     */
    public function filterProducts(int $categoryId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Product::where('category_id', $categoryId)
            ->where('status', true);

        // Применяем фильтры через оптимизированную таблицу
        foreach ($filters as $attributeName => $value) {
            $query->whereHas('attributeValuesOptimized', function ($q) use ($attributeName, $value) {
                $q->whereHas('attribute', function ($attrQuery) use ($attributeName) {
                    $attrQuery->where('name', $attributeName);
                });

                if (is_array($value)) {
                    // Диапазон значений
                    if (isset($value['min']) && isset($value['max'])) {
                        $q->where(function ($subQ) use ($value) {
                            $subQ->whereBetween('meta_value_num', [$value['min'], $value['max']])
                                ->orWhere(function ($rangeQ) use ($value) {
                                    $rangeQ->where('range_from', '>=', $value['min'])
                                        ->where('range_to', '<=', $value['max']);
                                });
                        });
                    } else {
                        // Множественный выбор
                        $q->whereIn('meta_value', $value);
                    }
                } else {
                    // Точное значение
                    $q->where('meta_value', $value);
                }
            });
        }

        return $query->with(['manufacturer', 'series'])
            ->paginate($perPage);
    }

    /**
     * Получение доступных фильтров для категории из кэша
     * Аналог WooCommerce layered navigation
     */
    public function getAvailableFilters(int $categoryId, array $appliedFilters = []): array
    {
        $cacheKey = "category_filters_{$categoryId}_" . md5(serialize($appliedFilters));

        return Cache::remember($cacheKey, 1800, function () use ($categoryId, $appliedFilters) {
            $query = DB::table('category_filters_cache as cfc')
                ->join('product_attributes as pa', 'cfc.attribute_id', '=', 'pa.id')
                ->where('cfc.category_id', $categoryId)
                ->where('cfc.products_count', '>', 0)
                ->select(
                    'cfc.attribute_id',
                    'pa.name as attribute_name',
                    'pa.display_name',
                    'pa.type as attribute_type',
                    'cfc.filter_value',
                    'cfc.products_count',
                    'cfc.value_type',
                    'cfc.min_value',
                    'cfc.max_value'
                );

            // Если есть примененные фильтры, пересчитываем количество товаров
            if (!empty($appliedFilters)) {
                $productIds = $this->getFilteredProductIds($categoryId, $appliedFilters);
                if ($productIds->isEmpty()) {
                    return [];
                }

                // Пересчитываем фильтры для оставшихся товаров
                $query = DB::table('product_attribute_values_optimized as pavo')
                    ->join('product_attributes as pa', 'pavo.attribute_id', '=', 'pa.id')
                    ->whereIn('pavo.product_id', $productIds)
                    ->where('pa.is_filterable', true)
                    ->select(
                        'pavo.attribute_id',
                        'pa.name as attribute_name',
                        'pa.display_name',
                        'pa.type as attribute_type',
                        'pavo.meta_value as filter_value',
                        DB::raw('COUNT(*) as products_count'),
                        DB::raw('CASE 
                            WHEN pavo.meta_value_num IS NOT NULL THEN "number"
                            WHEN pavo.range_from IS NOT NULL OR pavo.range_to IS NOT NULL THEN "range"
                            ELSE "text"
                        END as value_type'),
                        DB::raw('MIN(pavo.meta_value_num) as min_value'),
                        DB::raw('MAX(pavo.meta_value_num) as max_value')
                    )
                    ->groupBy('pavo.attribute_id', 'pa.name', 'pa.display_name', 'pa.type', 'pavo.meta_value');
            }

            return $query->orderBy('pa.priority', 'desc')
                ->orderBy('cfc.products_count', 'desc')
                ->get()
                ->groupBy('attribute_name');
        });
    }

    /**
     * Получение ID товаров после применения фильтров
     */
    private function getFilteredProductIds(int $categoryId, array $filters): \Illuminate\Support\Collection
    {
        $query = Product::where('category_id', $categoryId)->where('status', true);

        foreach ($filters as $attributeName => $value) {
            $query->whereHas('attributeValuesOptimized.attribute', function ($q) use ($attributeName, $value) {
                $q->where('name', $attributeName);
                if (is_array($value)) {
                    $q->whereIn('meta_value', $value);
                } else {
                    $q->where('meta_value', $value);
                }
            });
        }

        return $query->pluck('id');
    }

    /**
     * Получение популярных значений атрибута
     */
    public function getPopularAttributeValues(int $categoryId, int $attributeId, int $limit = 20): array
    {
        return DB::table('category_filters_cache')
            ->where('category_id', $categoryId)
            ->where('attribute_id', $attributeId)
            ->orderBy('products_count', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Асинхронное обновление кэша фильтров
     */
    public function rebuildCategoryFilters(int $categoryId): void
    {
        UpdateCategoryFiltersJob::dispatch($categoryId);
    }

    /**
     * Массовое обновление кэша для нескольких категорий
     */
    public function rebuildMultipleCategoryFilters(array $categoryIds): void
    {
        foreach ($categoryIds as $categoryId) {
            UpdateCategoryFiltersJob::dispatch($categoryId);
        }
    }

    /**
     * Очистка кэша фильтров для категории
     */
    public function clearCategoryCache(int $categoryId): void
    {
        Cache::forget("category_filters_{$categoryId}");
        Cache::tags(["category_{$categoryId}"])->flush();
        
        DB::table('category_filters_cache')
            ->where('category_id', $categoryId)
            ->delete();
    }
}
