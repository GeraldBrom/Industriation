<?php

namespace App\Jobs\RabbitMQ\Traits;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use Exception;
use Illuminate\Support\Facades\Log;

/**
 * Трейт для работы с атрибутами продуктов
 */
trait ProductAttributeTrait
{
    /**
     * Обработка атрибутов продукта
     */
    protected function handleProductAttributes(Product $product): void
    {
        // Проверяем есть ли атрибуты в данных события
        if (! isset($this->eventData['attributes']) || ! is_array($this->eventData['attributes']) || empty($this->eventData['attributes'])) {
            return;
        }

        try {
            $attributes = $this->eventData['attributes'];

            // Проверяем, это событие attributes_created или attributes_updated
            if (in_array($this->eventType, ['attributes_created', 'attributes_updated'])) {
                $this->processAttributesEvent($product, $attributes);
            } else {
                // Обычная обработка атрибутов при создании/обновлении продукта
                $this->processProductAttributesStandard($product, $attributes);
            }

            if (! $this->quiet && ! $this->summaryOnly) {
                Log::info('Product attributes processed', [
                    'product_id' => $product->id,
                    'attributes_count' => count($attributes),
                    'event_type' => $this->eventType,
                ]);
            }

        } catch (Exception $e) {
            Log::error('Failed to process product attributes', [
                'product_id' => $product->id,
                'event_type' => $this->eventType,
                'error' => $e->getMessage(),
                'attributes_sample' => array_slice($this->eventData['attributes'] ?? [], 0, 3),
            ]);
        }
    }

    /**
     * Обработка событий создания/обновления атрибутов
     */
    protected function processAttributesEvent(Product $product, array $attributes): void
    {
        foreach ($attributes as $attributeData) {
            if (! $this->validateAttributeData($attributeData)) {
                continue;
            }

            // Создаем или обновляем атрибут
            $attribute = $this->ensureAttributeExists($attributeData);
            if (! $attribute) {
                continue;
            }

            // Сохраняем значение атрибута для продукта если есть
            if (isset($attributeData['value']) && $attributeData['value'] !== null) {
                $this->saveAttributeValue($product, $attribute, $attributeData);
            }
        }
    }

    /**
     * Стандартная обработка атрибутов продукта
     */
    protected function processProductAttributesStandard(Product $product, array $attributes): void
    {
        // Очищаем существующие значения атрибутов для данного продукта
        ProductAttributeValue::where('product_id', $product->id)->delete();

        foreach ($attributes as $attributeData) {
            if (! $this->validateAttributeData($attributeData)) {
                continue;
            }

            // Проверяем существует ли атрибут по id или имени
            $attribute = $this->findExistingAttribute($attributeData);
            if (! $attribute) {
                if (! $this->quiet) {
                    Log::warning('Attribute not found, skipping', [
                        'product_id' => $product->id,
                        'attribute_data' => $attributeData,
                    ]);
                }

                continue;
            }

            // Сохраняем значение атрибута
            $this->saveAttributeValue($product, $attribute, $attributeData);
        }
    }

    /**
     * Находит существующий атрибут по ID или имени
     */
    protected function findExistingAttribute(array $attributeData): ?ProductAttribute
    {
        // Поиск по ID (приоритетный метод)
        if (isset($attributeData['id']) && is_numeric($attributeData['id'])) {
            $attribute = ProductAttribute::find((int) $attributeData['id']);
            if ($attribute) {
                return $attribute;
            }
        }

        // Поиск по имени (резервный метод если нет ID)
        if (isset($attributeData['name']) && ! empty($attributeData['name'])) {
            $attribute = ProductAttribute::where('name', $attributeData['name'])->first();
            if ($attribute) {
                return $attribute;
            }
        }

        return null;
    }

    /**
     * Создает атрибут если его нет или обновляет существующий
     */
    protected function ensureAttributeExists(array $attributeData): ?ProductAttribute
    {
        $attribute = $this->findExistingAttribute($attributeData);

        if ($attribute) {
            // Обновляем существующий атрибут если есть новые данные
            $this->updateAttributeFromData($attribute, $attributeData);

            return $attribute;
        }

        // Создаем новый атрибут
        return $this->createAttributeFromData($attributeData);
    }

    /**
     * Создает новый атрибут из данных CMS Public
     */
    protected function createAttributeFromData(array $attributeData): ?ProductAttribute
    {
        try {
            $data = [
                'name' => $attributeData['name'] ?? 'Unknown Attribute',
                'type' => $this->mapAttributeType($attributeData['type'] ?? 'string'),
                'input_type' => $this->mapInputType($attributeData['input_type'] ?? 'text'),
                'is_required' => (bool) ($attributeData['is_required'] ?? false),
                'is_filterable' => (bool) ($attributeData['is_filterable'] ?? false),
                'is_active' => (bool) ($attributeData['is_active'] ?? true),
                'is_range' => (bool) ($attributeData['is_range'] ?? false),
                'order_index' => (int) ($attributeData['order_index'] ?? 0),
                'priority' => (int) ($attributeData['priority'] ?? 1),
            ];

            // Добавляем ID если есть
            if (isset($attributeData['id']) && is_numeric($attributeData['id'])) {
                $data['id'] = (int) $attributeData['id'];
            }

            // Добавляем группу если есть
            if (isset($attributeData['group_id']) && is_numeric($attributeData['group_id'])) {
                $data['product_attribute_group_id'] = (int) $attributeData['group_id'];
            }

            // Добавляем опции если есть
            if (isset($attributeData['options']) && is_array($attributeData['options'])) {
                $data['options'] = $attributeData['options'];
            }

            return ProductAttribute::create($data);

        } catch (Exception $e) {
            Log::error('Failed to create attribute', [
                'attribute_data' => $attributeData,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Обновляет существующий атрибут
     */
    protected function updateAttributeFromData(ProductAttribute $attribute, array $attributeData): void
    {
        try {
            $updateData = [];

            if (isset($attributeData['name'])) {
                $updateData['name'] = $attributeData['name'];
            }

            if (isset($attributeData['type'])) {
                $updateData['type'] = $this->mapAttributeType($attributeData['type']);
            }

            if (isset($attributeData['input_type'])) {
                $updateData['input_type'] = $this->mapInputType($attributeData['input_type']);
            }

            if (isset($attributeData['is_required'])) {
                $updateData['is_required'] = (bool) $attributeData['is_required'];
            }

            if (isset($attributeData['is_filterable'])) {
                $updateData['is_filterable'] = (bool) $attributeData['is_filterable'];
            }

            if (isset($attributeData['is_active'])) {
                $updateData['is_active'] = (bool) $attributeData['is_active'];
            }

            if (isset($attributeData['is_range'])) {
                $updateData['is_range'] = (bool) $attributeData['is_range'];
            }

            if (isset($attributeData['options']) && is_array($attributeData['options'])) {
                $updateData['options'] = $attributeData['options'];
            }

            if (! empty($updateData)) {
                $attribute->update($updateData);
            }

        } catch (Exception $e) {
            Log::error('Failed to update attribute', [
                'attribute_id' => $attribute->id,
                'attribute_data' => $attributeData,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Сохраняет значение атрибута для продукта
     */
    protected function saveAttributeValue(Product $product, ProductAttribute $attribute, array $attributeData): void
    {
        try {
            // Удаляем существующее значение
            ProductAttributeValue::where('product_id', $product->id)
                ->where('attribute_id', $attribute->id)
                ->delete();

            $value = $attributeData['value'] ?? null;
            if ($value === null || $value === '') {
                return; // Не сохраняем пустые значения
            }

            $valueData = [
                'product_id' => $product->id,
                'attribute_id' => $attribute->id,
            ];

            // Обрабатываем значение в зависимости от типа
            if ($attribute->is_range && is_array($value) && isset($value['from'], $value['to'])) {
                // Диапазон значений
                $valueData['value'] = (string) $value['from'];
                $valueData['value_to'] = (string) $value['to'];
                $valueData['value_from'] = (string) $value['from'];
            } elseif (is_array($value)) {
                // Множественные значения - сохраняем как JSON строку
                $valueData['value'] = json_encode($value);
                $valueData['value_from'] = json_encode($value);
            } else {
                // Одиночное значение
                $valueData['value'] = (string) $value;
                $valueData['value_from'] = (string) $value;
            }

            // При импорте продукта сбрасываем unit в null для всех значений
            // value_to сбрасываем в null только для не-диапазонных значений
            $valueData['unit'] = null;
            if (!$attribute->is_range) {
                $valueData['value_to'] = null;
            }

            ProductAttributeValue::create($valueData);

        } catch (Exception $e) {
            Log::error('Failed to save attribute value', [
                'product_id' => $product->id,
                'attribute_id' => $attribute->id,
                'value' => $attributeData['value'] ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Маппинг типов атрибутов из CMS Public в локальные
     */
    protected function mapAttributeType(string $type): string
    {
        $typeMap = [
            'text' => ProductAttribute::TYPE_STRING,
            'string' => ProductAttribute::TYPE_STRING,
            'number' => ProductAttribute::TYPE_NUMBER,
            'numeric' => ProductAttribute::TYPE_NUMBER,
            'boolean' => ProductAttribute::TYPE_BOOLEAN,
            'select' => ProductAttribute::TYPE_SELECT,
            'multiselect' => ProductAttribute::TYPE_MULTISELECT,
            'dropdown' => ProductAttribute::TYPE_SELECT,
            'checkbox' => ProductAttribute::TYPE_BOOLEAN,
            'radio' => ProductAttribute::TYPE_SELECT,
        ];

        return $typeMap[$type] ?? ProductAttribute::TYPE_STRING;
    }

    /**
     * Маппинг типов полей ввода
     */
    protected function mapInputType(string $inputType): string
    {
        $inputMap = [
            'text' => ProductAttribute::INPUT_TEXT,
            'number' => ProductAttribute::INPUT_NUMBER,
            'select' => ProductAttribute::INPUT_SELECT,
            'dropdown' => ProductAttribute::INPUT_SELECT,
            'checkbox' => ProductAttribute::INPUT_CHECKBOX,
            'radio' => ProductAttribute::INPUT_RADIO,
            'textarea' => ProductAttribute::INPUT_TEXTAREA,
            'file' => ProductAttribute::INPUT_FILE,
            'date' => ProductAttribute::INPUT_DATE,
            'range' => ProductAttribute::INPUT_RANGE,
        ];

        return $inputMap[$inputType] ?? ProductAttribute::INPUT_TEXT;
    }
}
