<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Infrastructure\Repositories;

use App\Domain\Catalog\Domain\Repositories\FilterRepositoryInterface;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeFilter;
use App\Models\ProductAttributeValue;
use Illuminate\Support\Collection;

class EloquentFilterRepository implements FilterRepositoryInterface
{
    /**
     * Получение всех доступных фильтров
     */
    public function getAllAvailable(): Collection
    {
        return ProductAttribute::where('is_filterable', true)
            ->with(['group'])
            ->get()
            ->groupBy('group.name')
            ->map(function ($attributes, $groupName) {
                return [
                    'group_name' => $groupName,
                    'attributes' => $attributes->map(function ($attribute) {
                        return [
                            'name' => $attribute->name,
                            'type' => $attribute->type,
                            'unit' => $attribute->unit,
                            'is_required' => $attribute->is_required,
                            'sort_order' => $attribute->sort_order,
                        ];
                    }),
                ];
            });
    }

    /**
     * Получение предгенерированных фильтров для категории
     */
    public function getForCategory(int $categoryId): Collection
    {
        return ProductAttributeFilter::where('category_id', $categoryId)
            ->active()
            ->ordered()
            ->with(['attribute', 'category'])
            ->get()
            ->map(function ($filter) {
                return [
                    'id' => $filter->id,
                    'name' => $filter->name,
                    'slug' => $filter->slug,
                    'type' => $filter->type,
                    'options' => $filter->options,
                    'unit' => $filter->unit,
                    'priority' => $filter->priority,
                    'attribute_id' => $filter->attribute_id,
                    'attribute_name' => $filter->attribute->name ?? null,
                ];
            });
    }

    /**
     * Применение предгенерированных фильтров к каталогу
     */
    public function applyFilters(array $filters, int $categoryId, int $page = 1, int $perPage = 20): array
    {
        // Начинаем с базового запроса товаров в категории
        $query = Product::with(['images', 'descriptions', 'categories'])
            ->whereHas('categories', function ($q) use ($categoryId) {
                $q->where('categories.id', $categoryId);
            });

        // Применяем каждый фильтр
        foreach ($filters as $filterSlug => $filterValue) {
            // Находим предгенерированный фильтр
            $filter = ProductAttributeFilter::where('category_id', $categoryId)
                ->where('slug', $filterSlug)
                ->active()
                ->first();

            if (!$filter) {
                continue;
            }

            // Применяем фильтр в зависимости от типа
            $this->applyFilterToQuery($query, $filter, $filterValue);
        }

        // Пагинация
        $total = $query->count();
        $products = $query->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        return [
            'products' => $products,
            'pagination' => [
                'current_page' => $page,
                'last_page' => (int) ceil($total / $perPage),
                'per_page' => $perPage,
                'total' => $total,
            ],
            'applied_filters' => $filters,
            'category_id' => $categoryId,
        ];
    }

    /**
     * Применение конкретного фильтра к запросу
     */
    private function applyFilterToQuery($query, ProductAttributeFilter $filter, $filterValue): void
    {
        switch ($filter->type) {
            case 'select':
                if (is_array($filterValue)) {
                    $query->whereHas('attributeValues', function ($q) use ($filter, $filterValue) {
                        $q->where('attribute_id', $filter->attribute_id)
                            ->whereIn('value', $filterValue);
                    });
                } else {
                    $query->whereHas('attributeValues', function ($q) use ($filter, $filterValue) {
                        $q->where('attribute_id', $filter->attribute_id)
                            ->where('value', $filterValue);
                    });
                }
                break;

            case 'range':
                if (isset($filterValue['min']) || isset($filterValue['max'])) {
                    $query->whereHas('attributeValues', function ($q) use ($filter, $filterValue) {
                        $q->where('attribute_id', $filter->attribute_id);
                        
                        if (isset($filterValue['min'])) {
                            $q->where('value', '>=', $filterValue['min']);
                        }
                        
                        if (isset($filterValue['max'])) {
                            $q->where('value', '<=', $filterValue['max']);
                        }
                    });
                }
                break;

            case 'group':
                if (is_array($filterValue)) {
                    $query->whereHas('attributeValues', function ($q) use ($filter, $filterValue) {
                        $q->where('attribute_id', $filter->attribute_id)
                            ->whereIn('value', $filterValue);
                    });
                }
                break;
        }
    }

    /**
     * Получение значений фильтра
     */
    public function getFilterValues(string $filterName, ?int $categoryId = null): Collection
    {
        $query = ProductAttributeValue::whereHas('attribute', function ($q) use ($filterName) {
            $q->where('name', $filterName);
        });

        if ($categoryId) {
            $query->whereHas('product.categories', function ($q) use ($categoryId) {
                $q->where('categories.id', $categoryId);
            });
        }

        return $query->select('value', 'value_to')
            ->distinct()
            ->get()
            ->map(function ($value) {
                return [
                    'value' => $value->value,
                    'value_to' => $value->value_to,
                    'display' => $value->value_to
                        ? "{$value->value} - {$value->value_to}"
                        : $value->value,
                ];
            });
    }

    /**
     * Получение диапазона значений для числового фильтра
     */
    public function getNumericRange(string $filterName, ?int $categoryId = null): array
    {
        $query = ProductAttributeValue::whereHas('attribute', function ($q) use ($filterName) {
            $q->where('name', $filterName)
                ->where('type', 'number');
        });

        if ($categoryId) {
            $query->whereHas('product.categories', function ($q) use ($categoryId) {
                $q->where('categories.id', $categoryId);
            });
        }

        $values = $query->selectRaw('
            MIN(CAST(value AS DECIMAL)) as min_value,
            MAX(CASE WHEN value_to IS NOT NULL THEN CAST(value_to AS DECIMAL) ELSE CAST(value AS DECIMAL) END) as max_value
        ')->first();

        return [
            'min' => $values->min_value ?? 0,
            'max' => $values->max_value ?? 100,
        ];
    }
}
