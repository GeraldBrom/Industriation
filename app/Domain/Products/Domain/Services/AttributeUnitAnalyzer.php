<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Services;

use App\Domain\Products\Domain\ValueObjects\FilterUnit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class AttributeUnitAnalyzer
{
    /**
     * Анализирует единицы измерения для атрибута в указанных категориях
     */
    public function analyzeUnits(int $attributeId, Collection $categoryIds): UnitAnalysisResult
    {
        $unitQuery = "
            SELECT 
                pav.unit,
                COUNT(*) as count
            FROM product_attribute_values pav
            JOIN product_categories pc ON pav.product_id = pc.product_id
            WHERE pc.category_id IN (" . implode(',', $categoryIds->toArray()) . ")
              AND pav.attribute_id = ?
            GROUP BY pav.unit
        ";
        
        $units = collect(DB::select($unitQuery, [$attributeId]));
        
        $totalRecords = $units->sum('count');
        $nonNullUnits = $units->filter(fn($unit) => $unit->unit !== null && $unit->unit !== '');
        
        // Если у всех записей одинаковая единица измерения (не null)
        if ($nonNullUnits->count() === 1 && $nonNullUnits->first()->count === $totalRecords) {
            return new UnitAnalysisResult(
                hasConsistentUnit: true,
                commonUnit: FilterUnit::fromString($nonNullUnits->first()->unit),
                totalRecords: $totalRecords
            );
        }
        
        // Если единицы разные или не у всех есть
        return new UnitAnalysisResult(
            hasConsistentUnit: false,
            commonUnit: FilterUnit::empty(),
            totalRecords: $totalRecords
        );
    }
    
    /**
     * Проверяет возможность использования range типа
     * Range возможен только если у ВСЕХ записей заполнены value_from И value_to
     */
    public function canBeRangeType(int $attributeId, Collection $categoryIds): bool
    {
        $rangeCheckQuery = "
            SELECT 
                COUNT(*) as total_count,
                COUNT(CASE WHEN pav.value_from IS NOT NULL AND pav.value_from != '' 
                          AND pav.value_to IS NOT NULL AND pav.value_to != '' 
                          THEN 1 END) as range_count
            FROM product_attribute_values pav
            JOIN product_categories pc ON pav.product_id = pc.product_id
            WHERE pc.category_id IN (" . implode(',', $categoryIds->toArray()) . ")
              AND pav.attribute_id = ?
        ";
        
        $result = DB::selectOne($rangeCheckQuery, [$attributeId]);
        
        // Range возможен только если у всех записей заполнены value_from И value_to
        return $result->total_count > 0 && $result->total_count === $result->range_count;
    }
}

final class UnitAnalysisResult
{
    public function __construct(
        public readonly bool $hasConsistentUnit,
        public readonly FilterUnit $commonUnit,
        public readonly int $totalRecords
    ) {}
}
