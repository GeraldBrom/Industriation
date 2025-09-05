<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Services;

use App\Models\ProductAttributeFilter;
use App\Models\ProductAttributeGroup;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Сервис для работы с группировкой фильтров по группам атрибутов
 */
class FilterGroupingService
{
    /**
     * Получает фильтры, сгруппированные по группам атрибутов для категории
     */
    public function getGroupedFiltersForCategory(int $categoryId): array
    {
        // Получаем все активные фильтры для категории с информацией о группах
        $filters = DB::table('product_attribute_filters as paf')
            ->leftJoin('product_attribute_groups as pag', 'paf.attribute_group_id', '=', 'pag.id')
            ->where('paf.category_id', $categoryId)
            ->where('paf.is_active', true)
            ->select(
                'paf.*',
                'pag.id as group_id',
                'pag.name as group_name',
                'pag.order_index as group_order'
            )
            ->orderBy('pag.order_index', 'asc')
            ->orderBy('paf.priority', 'desc')
            ->orderBy('paf.name', 'asc')
            ->get();

        return $this->groupFiltersByAttributeGroup($filters);
    }

    /**
     * Получает все группы атрибутов с количеством фильтров для категории
     */
    public function getGroupStatisticsForCategory(int $categoryId): Collection
    {
        return DB::table('product_attribute_groups as pag')
            ->leftJoin('product_attribute_filters as paf', function ($join) use ($categoryId) {
                $join->on('pag.id', '=', 'paf.attribute_group_id')
                     ->where('paf.category_id', '=', $categoryId)
                     ->where('paf.is_active', '=', true);
            })
            ->select(
                'pag.*',
                DB::raw('COUNT(paf.id) as filters_count')
            )
            ->groupBy('pag.id', 'pag.name', 'pag.description', 'pag.order_index', 'pag.is_active', 'pag.created_at', 'pag.updated_at', 'pag.deleted_at')
            ->having('filters_count', '>', 0)
            ->orderBy('pag.order_index', 'asc')
            ->get();
    }

    /**
     * Обновляет группировку фильтров на основе их атрибутов
     */
    public function updateFilterGrouping(int $categoryId): int
    {
        $updated = 0;

        // Получаем все фильтры категории, у которых не указана группа
        $filtersWithoutGroup = ProductAttributeFilter::where('category_id', $categoryId)
            ->whereNull('attribute_group_id')
            ->with('attribute.group')
            ->get();

        foreach ($filtersWithoutGroup as $filter) {
            if ($filter->attribute && $filter->attribute->group) {
                $filter->update(['attribute_group_id' => $filter->attribute->group->id]);
                $updated++;
            }
        }

        return $updated;
    }

    /**
     * Создает группу атрибутов если не существует
     */
    public function createGroupIfNotExists(string $groupName, int $categoryId): ProductAttributeGroup
    {
        return ProductAttributeGroup::firstOrCreate(
            [
                'name' => $groupName,
                'category_id' => $categoryId
            ],
            [
                'description' => "Автоматически созданная группа для фильтров",
                'order_index' => 999,
                'is_active' => true
            ]
        );
    }

    /**
     * Перемещает фильтр в другую группу
     */
    public function moveFilterToGroup(int $filterId, ?int $groupId): bool
    {
        try {
            $filter = ProductAttributeFilter::findOrFail($filterId);
            $filter->update(['attribute_group_id' => $groupId]);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Группирует фильтры по группам атрибутов
     */
    private function groupFiltersByAttributeGroup(Collection $filters): array
    {
        $grouped = [
            'grouped' => [],
            'ungrouped' => []
        ];

        foreach ($filters as $filter) {
            if ($filter->group_id) {
                $groupKey = $filter->group_id;
                
                if (!isset($grouped['grouped'][$groupKey])) {
                    $grouped['grouped'][$groupKey] = [
                        'group' => [
                            'id' => $filter->group_id,
                            'name' => $filter->group_name,
                            'order_index' => $filter->group_order
                        ],
                        'filters' => []
                    ];
                }
                
                $grouped['grouped'][$groupKey]['filters'][] = $filter;
            } else {
                $grouped['ungrouped'][] = $filter;
            }
        }

        // Сортируем группы по order_index
        uasort($grouped['grouped'], function ($a, $b) {
            return ($a['group']['order_index'] ?? 999) <=> ($b['group']['order_index'] ?? 999);
        });

        return $grouped;
    }

    /**
     * Получает приоритет группировки для фильтра
     */
    public function getFilterGroupPriority(int $filterId): ?int
    {
        $filter = ProductAttributeFilter::with('attributeGroup')->find($filterId);
        
        return $filter?->attributeGroup?->order_index;
    }

    /**
     * Синхронизирует группировку фильтров с группами атрибутов
     */
    public function syncFiltersWithAttributeGroups(): array
    {
        $stats = [
            'updated' => 0,
            'created_groups' => 0,
            'errors' => 0
        ];

        try {
            // Обновляем фильтры без группы на основе их атрибутов
            $filtersToUpdate = DB::table('product_attribute_filters as paf')
                ->join('product_attributes as pa', 'paf.attribute_id', '=', 'pa.id')
                ->whereNull('paf.attribute_group_id')
                ->whereNotNull('pa.group_id')
                ->select('paf.id', 'pa.group_id')
                ->get();

            foreach ($filtersToUpdate as $filterData) {
                ProductAttributeFilter::where('id', $filterData->id)
                    ->update(['attribute_group_id' => $filterData->group_id]);
                $stats['updated']++;
            }

        } catch (\Exception $e) {
            $stats['errors']++;
        }

        return $stats;
    }
}
