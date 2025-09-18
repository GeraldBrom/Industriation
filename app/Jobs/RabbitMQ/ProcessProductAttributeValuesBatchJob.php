<?php

namespace App\Jobs\RabbitMQ;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Services\PageCacheService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job для обработки батча значений атрибутов продуктов из CMS Public
 */
class ProcessProductAttributeValuesBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 минут
    public $tries = 3;

    protected array $productsData;
    protected string $eventType;
    protected bool $quiet;
    protected PageCacheService $pageCacheService;

    public function __construct(array $productsData, string $eventType = 'updated', bool $quiet = false)
    {
        $this->productsData = $productsData;
        $this->eventType = $eventType;
        $this->quiet = $quiet;
        $this->pageCacheService = app(PageCacheService::class);
    }

    public function handle(): void
    {
        $processed = 0;
        $updated = 0;
        $errors = 0;
        $totalAttributes = 0;

        try {
            if (!$this->quiet) {
                Log::info('Обработка батча значений атрибутов продуктов', [
                    'products_count' => count($this->productsData),
                    'event_type' => $this->eventType,
                ]);
            }

            foreach ($this->productsData as $productData) {
                try {
                    if (!isset($productData['product_id']) || !isset($productData['attributes'])) {
                        continue;
                    }

                    $result = $this->processProductAttributes(
                        $productData['product_id'],
                        $productData['attributes']
                    );

                    $processed++;
                    $updated += $result['updated'];
                    $totalAttributes += $result['total'];

                } catch (Exception $e) {
                    $errors++;
                    Log::error('Ошибка обработки значений атрибутов продукта', [
                        'product_id' => $productData['product_id'] ?? 'unknown',
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if (!$this->quiet) {
                Log::info('Батч значений атрибутов продуктов обработан', [
                    'products_processed' => $processed,
                    'attributes_updated' => $updated,
                    'total_attributes' => $totalAttributes,
                    'errors' => $errors,
                    'event_type' => $this->eventType,
                ]);
            }

            // Очищаем кэш страниц после обновления атрибутов товаров
            $this->pageCacheService->clearByTags(['products', 'catalog', 'filters']);

        } catch (Exception $e) {
            Log::error('Ошибка обработки батча значений атрибутов продуктов', [
                'products_count' => count($this->productsData),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Обработка атрибутов для одного продукта
     */
    private function processProductAttributes(int $productId, array $attributes): array
    {
        $updated = 0;
        $total = count($attributes);

        // Проверяем существование продукта
        $product = Product::find($productId);
        if (!$product) {
            if (!$this->quiet) {
                Log::warning('Продукт не найден для обновления атрибутов', [
                    'product_id' => $productId
                ]);
            }
            return ['updated' => 0, 'total' => $total];
        }

        foreach ($attributes as $attributeData) {
            try {
                if ($this->processAttributeValue($product, $attributeData)) {
                    $updated++;
                }
            } catch (Exception $e) {
                Log::error('Ошибка обработки значения атрибута', [
                    'product_id' => $productId,
                    'attribute_data' => $attributeData,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return ['updated' => $updated, 'total' => $total];
    }

    /**
     * Обработка одного значения атрибута
     */
    private function processAttributeValue(Product $product, array $attributeData): bool
    {
        if (!isset($attributeData['attribute_id'])) {
            return false;
        }

        // Проверяем существование атрибута
        $attribute = ProductAttribute::find($attributeData['attribute_id']);
        if (!$attribute) {
            if (!$this->quiet) {
                Log::warning('Атрибут не найден', [
                    'attribute_id' => $attributeData['attribute_id'],
                    'product_id' => $product->id
                ]);
            }
            return false;
        }

        // Ищем существующее значение атрибута для этого продукта
        $existingValue = ProductAttributeValue::where('product_id', $product->id)
            ->where('attribute_id', $attribute->id)
            ->first();

        // Подготавливаем данные для сохранения
        // Основное значение берем из value_from (как основной источник данных)
        $mainValue = $attributeData['value_from'] ?? $attributeData['value'] ?? null;
        
        $valueData = [
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
            'value' => $mainValue, // Основное поле для отображения
            'value_from' => $attributeData['value_from'] ?? $mainValue,
            'value_to' => $attributeData['value_to'] ?? null,
            'value_from_id' => $attributeData['value_from_id'] ?? null,
            'value_to_id' => $attributeData['value_to_id'] ?? null,
            'unit' => $attributeData['unit'] ?? null, // Сохраняем единицы измерения
            'updated_at' => now(),
        ];

        // Не сохраняем пустые значения
        if (empty($mainValue)) {
            return false;
        }

        if ($existingValue) {
            // Обновляем существующее значение
            $existingValue->update($valueData);
            
            if (!$this->quiet) {
                Log::info('Значение атрибута обновлено', [
                    'product_id' => $product->id,
                    'attribute_id' => $attribute->id,
                    'value' => $mainValue,
                    'unit' => $valueData['unit'],
                ]);
            }
        } else {
            // Создаем новое значение
            $valueData['created_at'] = now();
            ProductAttributeValue::create($valueData);
            
            if (!$this->quiet) {
                Log::info('Значение атрибута создано', [
                    'product_id' => $product->id,
                    'attribute_id' => $attribute->id,
                    'value' => $mainValue,
                    'unit' => $valueData['unit'],
                ]);
            }
        }

        return true;
    }

    /**
     * Обработка неудачного выполнения задачи
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('ProcessProductAttributeValuesBatchJob failed', [
            'products_count' => count($this->productsData),
            'event_type' => $this->eventType,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}
