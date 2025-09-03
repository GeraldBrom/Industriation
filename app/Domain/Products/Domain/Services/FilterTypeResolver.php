<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Services;

use App\Domain\Products\Domain\ValueObjects\FilterType;

class FilterTypeResolver
{
    /**
     * Определяет тип фильтра на основе значений и возможности range типа
     * Согласно изначальным требованиям:
     * 1. RANGE - если у ВСЕХ записей заполнены value_from И value_to (canBeRange = true)
     * 2. COLOR - если цветовой атрибут
     * 3. SELECT - все остальные случаи
     */
    public function resolveFilterType(
        array $filterValues, 
        string $attributeName, 
        bool $canBeRange = false
    ): FilterType {
        // Главное правило: range тип только если у ВСЕХ записей заполнены value_from И value_to
        if ($canBeRange) {
            return FilterType::RANGE;
        }
        
        // Проверка на цветовые значения
        if ($this->isColorAttribute($attributeName, $filterValues)) {
            return FilterType::COLOR;
        }
        
        // Все остальные случаи - select
        return FilterType::SELECT;
    }
    

    
    /**
     * Проверяет, является ли атрибут цветовым
     */
    private function isColorAttribute(string $attributeName, array $filterValues): bool
    {
        // Пустой массив значений не может быть цветовым
        if (empty($filterValues)) {
            return false;
        }
        
        $lowerName = mb_strtolower($attributeName);
        
        // Ключевые слова для цветовых атрибутов
        $colorKeywords = ['цвет', 'color', 'расцветка', 'окрас'];
        
        foreach ($colorKeywords as $keyword) {
            if (strpos($lowerName, $keyword) !== false) {
                return true;
            }
        }
        
        // Проверяем значения на наличие цветовых названий
        $colorValues = ['красный', 'синий', 'зеленый', 'желтый', 'черный', 'белый', 'серый'];
        $colorMatches = 0;
        
        foreach (array_slice($filterValues, 0, min(5, count($filterValues))) as $value) {
            $valueName = mb_strtolower($value['name'] ?? '');
            foreach ($colorValues as $colorValue) {
                if (strpos($valueName, $colorValue) !== false) {
                    $colorMatches++;
                    break;
                }
            }
        }
        
        // Если больше половины значений похожи на цвета и минимум 3 совпадения
        return $colorMatches >= 3 && $colorMatches >= (count($filterValues) / 2);
    }
}
