<?php

namespace App\Domain\Products\Application\Services;

use App\Models\Product;
use App\Domain\Products\Application\Services\FilterCacheService;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductFilterService
{
    public function __construct(
        private FilterCacheService $filterCacheService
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
     * 
     * @deprecated Используйте FilterCacheService::getCacheStats() для получения статистики кэша
     */
    public function getAvailableFilters(int $categoryId, array $appliedFilters = []): array
    {
        // TODO: Перенести в FilterCacheService когда будет реализована функциональность фильтров
        return [];
    }

    /**
     * Получение популярных значений атрибута
     * 
     * @deprecated Функциональность будет перенесена в FilterCacheService
     */
    public function getPopularAttributeValues(int $categoryId, int $attributeId, int $limit = 20): array
    {
        // TODO: Перенести в FilterCacheService когда будет реализована функциональность фильтров
        return [];
    }

    /**
     * Асинхронное обновление кэша фильтров
     * 
     * @deprecated Используйте FilterCacheService::rebuildCategoryFiltersCache()
     */
    public function rebuildCategoryFilters(int $categoryId): void
    {
        $this->filterCacheService->rebuildCategoryFiltersCache($categoryId);
    }

    /**
     * Массовое обновление кэша для нескольких категорий
     * 
     * @deprecated Используйте FilterCacheService::rebuildMultipleCategoriesCache()
     */
    public function rebuildMultipleCategoryFilters(array $categoryIds): void
    {
        $this->filterCacheService->rebuildMultipleCategoriesCache($categoryIds);
    }

    /**
     * Очистка кэша фильтров для категории
     * 
     * @deprecated Используйте FilterCacheService::clearCategoryCache()
     */
    public function clearCategoryCache(int $categoryId): void
    {
        $this->filterCacheService->clearCategoryCache($categoryId);
    }
}