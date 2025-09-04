<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Services;

use Illuminate\Support\Facades\DB;

class FilterCleanupService
{
    public function __construct(
        private readonly FilterConfigurationService $configService
    ) {}

    /**
     * Удаляет существующие фильтры категории, сохраняя фильтры из исключенных групп атрибутов
     */
    public function deleteFiltersExceptExcludedGroups(int $categoryId): int
    {
        // Получаем все фильтры для анализа
        $filtersToAnalyze = DB::table('product_attribute_filters as paf')
            ->leftJoin('product_attributes as pa', 'paf.attribute_id', '=', 'pa.id')
            ->leftJoin('product_attribute_groups as pag', 'pa.group_id', '=', 'pag.id')
            ->where('paf.category_id', $categoryId)
            ->select('paf.id', 'pag.name as group_name', 'pa.group_id', 'pa.name as attribute_name')
            ->get();

        $idsToDelete = [];
        $preservedCount = 0;
        
        foreach ($filtersToAnalyze as $filter) {
            // Специальное исключение: групповой фильтр из группы "Шапка" всегда сохраняется
            $isGroupFromShapka = ($filter->attribute_name === 'Группа' && $filter->group_name === 'Шапка');
            
            // Проверяем, не исключена ли группа атрибутов
            $isExcluded = $isGroupFromShapka || 
                ($filter->group_name && 
                 $this->configService->isAttributeGroupExcluded($filter->group_name, $filter->group_id));
            
            if ($isExcluded) {
                $preservedCount++;
            } else {
                $idsToDelete[] = $filter->id;
            }
        }

        // Удаляем только фильтры, которые не из исключенных групп
        $deletedCount = 0;
        if (!empty($idsToDelete)) {
            $deletedCount = DB::table('product_attribute_filters')
                ->whereIn('id', $idsToDelete)
                ->delete();
        }

        return $deletedCount;
    }

    /**
     * Получает количество фильтров, которые будут сохранены при очистке
     */
    public function getPreservedFiltersCount(int $categoryId): int
    {
        return DB::table('product_attribute_filters as paf')
            ->leftJoin('product_attributes as pa', 'paf.attribute_id', '=', 'pa.id')
            ->leftJoin('product_attribute_groups as pag', 'pa.group_id', '=', 'pag.id')
            ->where('paf.category_id', $categoryId)
            ->select('paf.id', 'pag.name as group_name', 'pa.group_id', 'pa.name as attribute_name')
            ->get()
            ->filter(function ($filter) {
                // Специальное исключение: групповой фильтр из группы "Шапка"
                $isGroupFromShapka = ($filter->attribute_name === 'Группа' && $filter->group_name === 'Шапка');
                
                return $isGroupFromShapka || 
                    ($filter->group_name && 
                     $this->configService->isAttributeGroupExcluded($filter->group_name, $filter->group_id));
            })
            ->count();
    }

    /**
     * Проверяет, есть ли в категории фильтры из исключенных групп
     */
    public function hasExcludedGroupFilters(int $categoryId): bool
    {
        return $this->getPreservedFiltersCount($categoryId) > 0;
    }
}