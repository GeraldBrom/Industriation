<?php

namespace App\Jobs\RabbitMQ\Traits;

use Illuminate\Support\Facades\Log;

/**
 * Трейт для валидации данных продуктов
 */
trait ProductValidationTrait
{
    /**
     * Валидация основных данных события
     */
    protected function validateEventData(): bool
    {
        return isset($this->eventData['id']) &&
               isset($this->eventData['name']) &&
               is_numeric($this->eventData['id']);
    }

    /**
     * Валидация данных атрибута
     */
    protected function validateAttributeData(array $attributeData): bool
    {
        // Должно быть хотя бы одно из: id, name (code опционален)
        if (! isset($attributeData['id']) && ! isset($attributeData['name'])) {
            Log::warning('Invalid attribute data - missing identifier (id or name required)', [
                'attribute_data' => $attributeData,
            ]);

            return false;
        }

        // Расширенная валидация для повышения качества данных
        $errors = [];

        // Валидация ID
        if (isset($attributeData['id']) && ! is_numeric($attributeData['id'])) {
            $errors[] = 'Invalid attribute ID - must be numeric';
        }

        // Валидация имени атрибута
        if (isset($attributeData['name']) && (! is_string($attributeData['name']) || empty(trim($attributeData['name'])))) {
            $errors[] = 'Invalid attribute name - must be non-empty string';
        }

        // Валидация типа атрибута
        if (isset($attributeData['type'])) {
            $validTypes = ['text', 'string', 'number', 'numeric', 'boolean', 'select', 'multiselect', 'dropdown', 'checkbox', 'radio'];
            if (! in_array($attributeData['type'], $validTypes)) {
                $errors[] = "Invalid attribute type '{$attributeData['type']}'";
            }
        }

        // Валидация булевых полей
        $booleanFields = ['is_required', 'is_filterable', 'is_active', 'is_range'];
        foreach ($booleanFields as $field) {
            if (isset($attributeData[$field]) && ! is_bool($attributeData[$field]) && ! in_array($attributeData[$field], [0, 1, '0', '1', true, false])) {
                $errors[] = "Invalid {$field} - must be boolean";
            }
        }

        // Валидация значения атрибута если есть
        if (isset($attributeData['value'])) {
            $valueErrors = $this->validateAttributeValueData($attributeData['value'], $attributeData);
            $errors = array_merge($errors, $valueErrors);
        }

        if (! empty($errors)) {
            Log::warning('Attribute data validation failed', [
                'attribute_data' => $attributeData,
                'errors' => $errors,
            ]);

            return false;
        }

        return true;
    }

    /**
     * Валидация значения атрибута
     */
    protected function validateAttributeValueData($value, array $attributeData): array
    {
        $errors = [];

        if ($value === null || $value === '') {
            return []; // Пустые значения допустимы
        }

        $type = $attributeData['type'] ?? 'string';
        $isRange = $attributeData['is_range'] ?? false;

        // Валидация диапазонных значений
        if ($isRange) {
            if (! is_array($value) || ! isset($value['from']) || ! isset($value['to'])) {
                $errors[] = 'Range attribute value must be array with from/to keys';
            } elseif (($type === 'number' || $type === 'numeric') &&
                     (! is_numeric($value['from']) || ! is_numeric($value['to']))) {
                $errors[] = 'Numeric range values must be numbers';
            }

            return $errors;
        }

        // Валидация по типам
        switch ($type) {
            case 'number':
            case 'numeric':
                if (! is_numeric($value)) {
                    $errors[] = 'Numeric attribute value must be a number, got: '.gettype($value);
                }
                break;

            case 'boolean':
                if (! is_bool($value) && ! in_array($value, [0, 1, '0', '1', true, false, 'true', 'false'])) {
                    $errors[] = 'Boolean attribute value must be boolean, got: '.gettype($value);
                }
                break;

            case 'multiselect':
                if (! is_array($value)) {
                    $errors[] = 'Multiselect attribute value must be array';
                }
                break;

            default:
                if (! is_string($value) && ! is_numeric($value)) {
                    $errors[] = 'Attribute value must be string or numeric, got: '.gettype($value);
                }
                break;
        }

        return $errors;
    }

    /**
     * Валидация данных категории
     */
    protected function validateCategoryData(array $categoryData): bool
    {
        // Обязательно должен быть ID
        if (! isset($categoryData['id']) || ! is_numeric($categoryData['id'])) {
            Log::warning('Invalid category data - missing or invalid ID', [
                'category_data' => $categoryData,
            ]);

            return false;
        }

        // Валидация булевых полей
        if (isset($categoryData['is_primary']) && ! is_bool($categoryData['is_primary']) && ! in_array($categoryData['is_primary'], [0, 1, '0', '1', true, false])) {
            Log::warning('Invalid category is_primary - must be boolean', [
                'category_data' => $categoryData,
            ]);

            return false;
        }

        // Валидация числовых полей
        if (isset($categoryData['sort_order']) && ! is_numeric($categoryData['sort_order'])) {
            Log::warning('Invalid category sort_order - must be numeric', [
                'category_data' => $categoryData,
            ]);

            return false;
        }

        return true;
    }
}
