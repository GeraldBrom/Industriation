<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Services;

use App\Domain\Products\Domain\ValueObjects\FilterType;

class FilterTypeResolver
{
    /**
     * Определяет тип фильтра на основе значений и возможности range типа
     */
    public function resolveFilterType(
        array $filterValues, 
        string $attributeName, 
        bool $canBeRange = false
    ): FilterType {
        $valueCount = count($filterValues);
        
        // Главное правило: range тип только если у ВСЕХ записей заполнены value_from И value_to
        if ($canBeRange) {
            // Дополнительная проверка на числовые значения для range
            $numericCount = $this->countNumericValues($filterValues);
            $isNumeric = ($numericCount / min(10, $valueCount)) >= 0.8;
            
            // Range тип только для числовых значений при условии что canBeRange = true
            if ($isNumeric) {
                return FilterType::RANGE;
            }
        }
        
        // Проверка на цветовые значения
        if ($this->isColorAttribute($attributeName, $filterValues)) {
            return FilterType::COLOR;
        }
        
        // Если много значений - делаем checkbox, если мало - select
        if ($valueCount > 10) {
            return FilterType::CHECKBOX;
        }
        
        // Все остальные случаи - select
        return FilterType::SELECT;
    }
    
    /**
     * Считает количество числовых значений
     */
    private function countNumericValues(array $filterValues): int
    {
        $numericCount = 0;
        $checkLimit = min(10, count($filterValues));
        
        for ($i = 0; $i < $checkLimit; $i++) {
            if (isset($filterValues[$i]['name']) && is_numeric($filterValues[$i]['name'])) {
                $numericCount++;
            }
        }
        
        return $numericCount;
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
