<?php

namespace App\Domain\Products\Application\Services;

// use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Jobs\UpdateCategoryFiltersJob;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductFilterService
{
    public function __construct(
        // private ProductRepositoryInterface $productRepository
    ) {}

    /**
     * Фильтрация товаров по категории и атрибутам
     * Аналог WooCommerce WC_Product_Query, но оптимизированный
     */
    public function filterProducts(int $categoryId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Product::whereHas('categories', function ($q) use ($categoryId) {
                $q->where('categories.id', $categoryId);
            })
            ->where('status', true);

        // Применяем фильтры через таблицу атрибутов
        foreach ($filters as $attributeName => $value) {
            $query->whereHas('attributeValues', function ($q) use ($attributeName, $value) {
                $q->whereHas('attribute', function ($attrQuery) use ($attributeName) {
                    $attrQuery->where('name', $attributeName);
                });

                if (is_array($value)) {
                    // Диапазон значений
                    if (isset($value['min']) && isset($value['max'])) {
                        $q->where(function ($subQ) use ($value) {
                            // Для диапазонов проверяем пересечение с указанным диапазоном
                            $subQ->where(function ($rangeQ) use ($value) {
                                $rangeQ->whereNotNull('value_to')
                                    ->whereRaw('CAST(value_from AS DECIMAL) <= ?', [$value['max']])
                                    ->whereRaw('CAST(value_to AS DECIMAL) >= ?', [$value['min']]);
                            })
                            // Или для одиночных значений проверяем попадание в диапазон
                            ->orWhere(function ($singleQ) use ($value) {
                                $singleQ->whereNull('value_to')
                                    ->whereRaw('CAST(value_from AS DECIMAL) BETWEEN ? AND ?', [$value['min'], $value['max']]);
                            });
                        });
                    } else {
                        // Множественный выбор
                        $q->whereIn('value_from', $value);
                    }
                } else {
                    // Точное значение
                    $q->where('value_from', $value);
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
                $query = DB::table('product_attribute_values as pav')
                    ->join('product_attributes as pa', 'pav.attribute_id', '=', 'pa.id')
                    ->whereIn('pav.product_id', $productIds)
                    ->where('pa.is_filterable', true)
                    ->select(
                        'pav.attribute_id',
                        'pa.name as attribute_name',
                        'pa.display_name',
                        'pa.type as attribute_type',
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
                    ->groupBy('pav.attribute_id', 'pa.name', 'pa.display_name', 'pa.type', 'pav.value_from');
            }

            $results = $query->orderBy('pa.priority', 'desc')
                ->orderBy('products_count', 'desc')
                ->get()
                ->groupBy('attribute_name');
                
            return $results->map(function ($group) {
                return $group->toArray();
            })->toArray();
        });
    }

    /**
     * Получение ID товаров после применения фильтров
     */
    private function getFilteredProductIds(int $categoryId, array $filters): \Illuminate\Support\Collection
    {
        $query = Product::whereHas('categories', function ($q) use ($categoryId) {
                $q->where('categories.id', $categoryId);
            })->where('status', true);

        foreach ($filters as $attributeName => $value) {
            $query->whereHas('attributeValues.attribute', function ($q) use ($attributeName, $value) {
                $q->where('name', $attributeName);
                if (is_array($value)) {
                    $q->whereIn('value_from', $value);
                } else {
                    $q->where('value_from', $value);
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