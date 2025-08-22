<?php

namespace App\Jobs\RabbitMQ;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use Exception;

class ProcessProductsBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $products;
    protected string $eventType;
    protected bool $quiet;
    protected bool $summaryOnly;

    public function __construct(array $products, string $eventType, bool $quiet = false, bool $summaryOnly = false)
    {
        $this->products = $products;
        $this->eventType = $eventType;
        $this->quiet = $quiet;
        $this->summaryOnly = $summaryOnly;
    }

    public function handle(): void
    {
        $processed = 0;
        $errors = 0;
        $attributesProcessed = 0;

        try {
            // Проверяем, есть ли атрибуты в батче для оптимизации
            $hasAttributes = $this->detectAttributesInBatch();
            
            if ($hasAttributes && in_array($this->eventType, ['attributes_created', 'attributes_updated', 'created', 'updated'])) {
                // Используем оптимизированную обработку атрибутов
                $result = $this->handleBatchWithAttributes();
                $processed = $result['processed'];
                $errors = $result['errors'];
                $attributesProcessed = $result['attributes'];
            } else {
                // Обычная обработка без атрибутов
                foreach ($this->products as $productData) {
                    try {
                        $productJob = new ProcessProductJob($productData, $this->eventType, $this->quiet, $this->summaryOnly);
                        $productJob->handle();
                        $processed++;
                    } catch (Exception $e) {
                        $errors++;
                        Log::error('Batch product processing error', [
                            'product_data' => $productData,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }

            if (!$this->quiet) {
                Log::info('Products batch processed', [
                    'total' => count($this->products),
                    'processed' => $processed,
                    'errors' => $errors,
                    'attributes_processed' => $attributesProcessed,
                    'event_type' => $this->eventType,
                    'optimization_used' => $hasAttributes
                ]);
            }

        } catch (Exception $e) {
            Log::error('Products batch job error', [
                'total_products' => count($this->products),
                'processed' => $processed,
                'errors' => $errors,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Проверяет наличие атрибутов в батче для оптимизации
     */
    protected function detectAttributesInBatch(): bool
    {
        foreach ($this->products as $productData) {
            if (isset($productData['attributes']) && is_array($productData['attributes']) && !empty($productData['attributes'])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Оптимизированная обработка батча с атрибутами
     */
    protected function handleBatchWithAttributes(): array
    {
        $processed = 0;
        $errors = 0;
        $attributesProcessed = 0;

        // Собираем уникальные атрибуты из батча для предварительного кэширования
        $uniqueAttributes = $this->collectUniqueAttributes();
        
        // Предварительно загружаем существующие атрибуты
        $existingAttributes = $this->preloadExistingAttributes($uniqueAttributes);
        
        // Обрабатываем продукты в транзакции для лучшей производительности
        DB::transaction(function () use (&$processed, &$errors, &$attributesProcessed, $existingAttributes) {
            foreach ($this->products as $productData) {
                try {
                    $result = $this->processProductWithOptimizedAttributes($productData, $existingAttributes);
                    if ($result) {
                        $processed++;
                        $attributesProcessed += $result['attributes_count'] ?? 0;
                    }
                } catch (Exception $e) {
                    $errors++;
                    Log::error('Optimized batch product processing error', [
                        'product_id' => $productData['id'] ?? 'unknown',
                        'error' => $e->getMessage()
                    ]);
                }
            }
        });

        return [
            'processed' => $processed,
            'errors' => $errors,
            'attributes' => $attributesProcessed
        ];
    }

    /**
     * Собирает уникальные атрибуты из всех продуктов батча
     */
    protected function collectUniqueAttributes(): array
    {
        $uniqueAttributes = [];
        
        foreach ($this->products as $productData) {
            if (isset($productData['attributes']) && is_array($productData['attributes'])) {
                foreach ($productData['attributes'] as $attributeData) {
                    $key = null;
                    
                    if (isset($attributeData['id'])) {
                        $key = 'id_' . $attributeData['id'];
                    } elseif (isset($attributeData['code'])) {
                        $key = 'code_' . $attributeData['code'];
                    } elseif (isset($attributeData['name'])) {
                        $key = 'name_' . $attributeData['name'];
                    }
                    
                    if ($key && !isset($uniqueAttributes[$key])) {
                        $uniqueAttributes[$key] = $attributeData;
                    }
                }
            }
        }
        
        return $uniqueAttributes;
    }

    /**
     * Предварительно загружает существующие атрибуты для оптимизации
     */
    protected function preloadExistingAttributes(array $uniqueAttributes): array
    {
        $existingAttributes = [];
        
        // Группируем атрибуты по типу идентификатора
        $ids = [];
        $codes = [];
        $names = [];
        
        foreach ($uniqueAttributes as $key => $attributeData) {
            if (isset($attributeData['id'])) {
                $ids[] = $attributeData['id'];
            }
            if (isset($attributeData['code'])) {
                $codes[] = $attributeData['code'];
            }
            if (isset($attributeData['name'])) {
                $names[] = $attributeData['name'];
            }
        }
        
        // Загружаем атрибуты одним запросом
        $attributes = ProductAttribute::query()
            ->when(!empty($ids), function ($query) use ($ids) {
                $query->whereIn('id', $ids);
            })
            ->when(!empty($codes), function ($query) use ($codes) {
                $query->orWhereIn('code', $codes);
            })
            ->when(!empty($names), function ($query) use ($names) {
                $query->orWhereIn('name', $names);
            })
            ->get();
        
        // Индексируем загруженные атрибуты
        foreach ($attributes as $attribute) {
            if ($attribute->id) {
                $existingAttributes['id_' . $attribute->id] = $attribute;
            }
            if ($attribute->code) {
                $existingAttributes['code_' . $attribute->code] = $attribute;
            }
            if ($attribute->name) {
                $existingAttributes['name_' . $attribute->name] = $attribute;
            }
        }
        
        return $existingAttributes;
    }

    /**
     * Обрабатывает отдельный продукт с оптимизированной обработкой атрибутов
     */
    protected function processProductWithOptimizedAttributes(array $productData, array &$existingAttributes): ?array
    {
        // Создаем/обновляем продукт обычным способом
        $productJob = new ProcessProductJob($productData, $this->eventType, $this->quiet, $this->summaryOnly);
        $productJob->handle();
        
        $attributesCount = 0;
        
        // Если есть атрибуты, обрабатываем их оптимизированно
        if (isset($productData['attributes']) && is_array($productData['attributes']) && !empty($productData['attributes'])) {
            $product = Product::find($productData['id']);
            if ($product) {
                $attributesCount = $this->processProductAttributesOptimized($product, $productData['attributes'], $existingAttributes);
            }
        }
        
        return ['attributes_count' => $attributesCount];
    }

    /**
     * Оптимизированная обработка атрибутов продукта
     */
    protected function processProductAttributesOptimized(Product $product, array $attributes, array &$existingAttributes): int
    {
        $processedCount = 0;
        $attributeValues = [];
        
        // Очищаем существующие значения атрибутов
        ProductAttributeValue::where('product_id', $product->id)->delete();
        
        foreach ($attributes as $attributeData) {
            try {
                // Находим атрибут в кэше
                $attribute = $this->findAttributeInCache($attributeData, $existingAttributes);
                
                if (!$attribute && in_array($this->eventType, ['attributes_created', 'attributes_updated'])) {
                    // Создаем новый атрибут если это событие создания атрибутов
                    $attribute = $this->createAttributeFromBatchData($attributeData);
                    if ($attribute) {
                        // Добавляем в кэш
                        $this->addAttributeToCache($attribute, $existingAttributes);
                    }
                }
                
                if ($attribute && isset($attributeData['value']) && $attributeData['value'] !== null && $attributeData['value'] !== '') {
                    // Подготавливаем данные для массовой вставки
                    $valueData = $this->prepareAttributeValueData($product, $attribute, $attributeData);
                    if ($valueData) {
                        $attributeValues[] = $valueData;
                        $processedCount++;
                    }
                }
                
            } catch (Exception $e) {
                Log::error('Failed to process attribute in batch', [
                    'product_id' => $product->id,
                    'attribute_data' => $attributeData,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        // Массовая вставка значений атрибутов
        if (!empty($attributeValues)) {
            ProductAttributeValue::insert($attributeValues);
        }
        
        return $processedCount;
    }

    /**
     * Находит атрибут в кэше
     */
    protected function findAttributeInCache(array $attributeData, array $existingAttributes): ?ProductAttribute
    {
        if (isset($attributeData['id'])) {
            return $existingAttributes['id_' . $attributeData['id']] ?? null;
        }
        
        if (isset($attributeData['code'])) {
            return $existingAttributes['code_' . $attributeData['code']] ?? null;
        }
        
        if (isset($attributeData['name'])) {
            return $existingAttributes['name_' . $attributeData['name']] ?? null;
        }
        
        return null;
    }

    /**
     * Создает новый атрибут из данных батча
     */
    protected function createAttributeFromBatchData(array $attributeData): ?ProductAttribute
    {
        // Используем ProcessProductJob для создания атрибута для консистентности
        $tempJob = new ProcessProductJob([], 'attributes_created', $this->quiet, $this->summaryOnly);
        return $tempJob->createAttributeFromData($attributeData);
    }

    /**
     * Добавляет атрибут в кэш
     */
    protected function addAttributeToCache(ProductAttribute $attribute, array &$existingAttributes): void
    {
        if ($attribute->id) {
            $existingAttributes['id_' . $attribute->id] = $attribute;
        }
        if ($attribute->code) {
            $existingAttributes['code_' . $attribute->code] = $attribute;
        }
        if ($attribute->name) {
            $existingAttributes['name_' . $attribute->name] = $attribute;
        }
    }

    /**
     * Подготавливает данные значения атрибута для массовой вставки
     */
    protected function prepareAttributeValueData(Product $product, ProductAttribute $attribute, array $attributeData): ?array
    {
        $value = $attributeData['value'];
        
        $valueData = [
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        
        // Обрабатываем значение в зависимости от типа
        if ($attribute->is_range && is_array($value) && isset($value['from'], $value['to'])) {
            $valueData['value_from'] = (string) $value['from'];
            $valueData['value_to'] = (string) $value['to'];
        } elseif (is_array($value)) {
            $valueData['value_from'] = json_encode($value);
        } else {
            $valueData['value_from'] = (string) $value;
        }
        
        return $valueData;
    }
}