<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Presentation\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FilterResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        // Если это предгенерированный фильтр
        if (isset($this->resource['id']) && isset($this->resource['slug'])) {
            return [
                'id' => $this->resource['id'],
                'name' => $this->resource['name'],
                'slug' => $this->resource['slug'],
                'type' => $this->resource['type'],
                'options' => $this->resource['options'],
                'unit' => $this->resource['unit'],
                'priority' => $this->resource['priority'],
                'attribute_id' => $this->resource['attribute_id'],
                'attribute_name' => $this->resource['attribute_name'],
            ];
        }

        // Старый формат для обратной совместимости
        return [
            'group_name' => $this->resource['group_name'] ?? '',
            'sort_order' => $this->resource['sort_order'] ?? 0,
            'attributes' => collect($this->resource['attributes'] ?? [])->map(function ($attribute, $name) {
                return [
                    'name' => $name,
                    'type' => $attribute['type'] ?? 'text',
                    'label' => $attribute['label'] ?? $name,
                    'unit' => $attribute['unit'] ?? null,
                    'is_required' => $attribute['is_required'] ?? false,
                    'is_filterable' => $attribute['is_filterable'] ?? true,
                    'sort_order' => $attribute['sort_order'] ?? 0,
                    'values' => $this->getAttributeValues($attribute),
                ];
            })->values(),
        ];
    }

    /**
     * Получение возможных значений атрибута
     */
    private function getAttributeValues(array $attribute): array
    {
        $type = $attribute['type'] ?? 'text';

        switch ($type) {
            case 'select':
            case 'multiselect':
                return $attribute['options'] ?? [];

            case 'range':
            case 'number':
                return [
                    'min' => $attribute['min'] ?? 0,
                    'max' => $attribute['max'] ?? 100,
                    'step' => $attribute['step'] ?? 1,
                ];

            case 'boolean':
                return [
                    ['value' => true, 'label' => 'Да'],
                    ['value' => false, 'label' => 'Нет'],
                ];

            default:
                return [];
        }
    }
}
