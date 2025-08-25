<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Infrastructure\Repositories;

use App\Domain\Catalog\Domain\Repositories\FilterRepositoryInterface;
use App\Models\Category;
use App\Models\ProductAttribute;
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
                            'sort_order' => $attribute->sort_order
                        ];
                    })
                ];
            });
    }

    /**
     * Получение фильтров для категории
     */
    public function getForCategory(int $categoryId): Collection
    {
        $category = Category::find($categoryId);
        
        if (!$category) {
            return collect();
        }

        $attributeGroups = $category->getAttributeGroups();
        
        return collect($attributeGroups)
            ->filter(function ($group) {
                return ($group['is_filterable'] ?? false);
            })
            ->map(function ($group, $groupName) {
                return [
                    'group_name' => $groupName,
                    'sort_order' => $group['sort_order'] ?? 0,
                    'attributes' => $group['attributes'] ?? []
                ];
            })
            ->sortBy('sort_order');
    }

    /**
     * Применение фильтров
     */
    public function applyFilters(array $filters, int $page = 1, int $perPage = 20): array
    {
        // Базовая реализация - в реальном проекте нужно интегрировать с ProductFilterService
        return [
            'products' => collect(),
            'pagination' => [
                'current_page' => $page,
                'last_page' => 1,
                'per_page' => $perPage,
                'total' => 0
            ],
            'applied_filters' => $filters,
            'available_filters' => $this->getAllAvailable()
        ];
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

        return $query->select('value_from', 'value_to')
            ->distinct()
            ->get()
            ->map(function ($value) {
                return [
                    'value' => $value->value_from,
                    'value_to' => $value->value_to,
                    'display' => $value->value_to 
                        ? "{$value->value_from} - {$value->value_to}"
                        : $value->value_from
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
            MIN(CAST(value_from AS DECIMAL)) as min_value,
            MAX(CASE WHEN value_to IS NOT NULL THEN CAST(value_to AS DECIMAL) ELSE CAST(value_from AS DECIMAL) END) as max_value
        ')->first();

        return [
            'min' => $values->min_value ?? 0,
            'max' => $values->max_value ?? 100
        ];
    }
}
