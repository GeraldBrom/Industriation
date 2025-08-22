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
use App\Models\ProductAttributeValue;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeGroup;
use App\Models\Category;
use App\Models\ProductCategory;
use App\Models\Series;
use App\Models\Manufacturer;

use App\Jobs\RabbitMQ\Traits\ProductValidationTrait;
use App\Jobs\RabbitMQ\Traits\ProductDataTrait;
use App\Jobs\RabbitMQ\Traits\ProductCategoryTrait;
use App\Jobs\RabbitMQ\Traits\ProductAttributeTrait;

use Exception;

/**
 * Рефакторенная версия ProcessProductJob с использованием трейтов
 * 
 * Разделен на логические части:
 * - ProductValidationTrait: валидация всех типов данных
 * - ProductDataTrait: работа с основными данными продукта
 * - ProductCategoryTrait: обработка категорий
 * - ProductAttributeTrait: обработка атрибутов
 */
class ProcessProductJobRefactored implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    use ProductValidationTrait, ProductDataTrait, ProductCategoryTrait, ProductAttributeTrait;

    protected array $eventData;
    protected string $eventType;
    protected bool $quiet;
    protected bool $summaryOnly;
    
    // Кэш для проверки существования внешних ключей
    protected static array $existingSeries = [];
    protected static array $existingManufacturers = [];
    protected static array $existingCategories = [];
    
    // Статистика обработки
    protected static array $stats = [
        'processed' => 0,
        'created' => 0,
        'updated' => 0,
        'failed' => 0,
        'skipped_missing_series' => 0,
        'skipped_missing_manufacturer' => 0,
    ];

    public function __construct(array $eventData, string $eventType, bool $quiet = false, bool $summaryOnly = false)
    {
        $this->eventData = $eventData;
        $this->eventType = $eventType;
        $this->quiet = $quiet;
        $this->summaryOnly = $summaryOnly;
    }

    /**
     * Основной обработчик события
     */
    public function handle(): void
    {
        self::$stats['processed']++;
        
        try {
            if (!$this->validateEventData()) {
                Log::warning('Invalid product event data', [
                    'event_type' => $this->eventType,
                    'data' => $this->eventData
                ]);
                self::$stats['failed']++;
                return;
            }

            switch ($this->eventType) {
                case 'created':
                    $this->handleProductCreated();
                    break;
                case 'updated':
                    $this->handleProductUpdated();
                    break;
                case 'deleted':
                    $this->handleProductDeleted();
                    break;
                default:
                    Log::warning('Unknown product event type', [
                        'event_type' => $this->eventType,
                        'data' => $this->eventData
                    ]);
                    self::$stats['failed']++;
            }

            // Логируем статистику каждые 1000 обработанных товаров
            if (self::$stats['processed'] % 1000 === 0) {
                $this->logProcessingStats();
            }

        } catch (Exception $e) {
            self::$stats['failed']++;
            
            Log::error('Product job processing error', [
                'event_type' => $this->eventType,
                'event_data' => $this->eventData,
                'error' => $e->getMessage(),
                'stats' => self::$stats
            ]);
            
            // Не пробрасываем исключение - позволяем обработке продолжаться
        }
    }

    /**
     * Обработка создания продукта
     */
    protected function handleProductCreated(): void
    {
        $productId = $this->eventData['id'];
        
        // Используем upsert для идемпотентности
        try {
            $this->upsertProduct();
            self::$stats['created']++;
            
            if (!$this->quiet && !$this->summaryOnly) {
                Log::info("Product created/updated via upsert", [
                    'id' => $productId,
                    'name' => $this->eventData['name'] ?? 'N/A'
                ]);
            }
        } catch (Exception $e) {
            // Фолбэк к стандартному методу если upsert не сработал
            $existingProduct = Product::find($productId);
            if ($existingProduct) {
                if (!$this->quiet) {
                    Log::info("Product already exists, updating instead", ['id' => $productId]);
                }
                $this->handleProductUpdated();
            } else {
                $this->createProductSafely();
            }
        }
    }

    /**
     * Обработка обновления продукта
     */
    protected function handleProductUpdated(): void
    {
        $productId = $this->eventData['id'];
        
        $product = Product::find($productId);
        if (!$product) {
            if (!$this->quiet) {
                Log::info("Product not found, creating new one", ['id' => $productId]);
            }
            $this->createProductSafely();
            return;
        }

        try {
            $this->fillProductData($product);
            $product->save();
            
            // Обрабатываем связи только если продукт успешно сохранен
            $this->handleProductCategories($product);
            $this->handleProductAttributes($product);
            
            self::$stats['updated']++;

            if (!$this->quiet && !$this->summaryOnly) {
                Log::info("Product updated", [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku ?? 'N/A'
                ]);
            }
        } catch (Exception $e) {
            self::$stats['failed']++;
            Log::error("Failed to update product", [
                'id' => $productId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Обработка удаления продукта
     */
    protected function handleProductDeleted(): void
    {
        $productId = $this->eventData['id'];
        
        $product = Product::find($productId);
        if (!$product) {
            if (!$this->quiet) {
                Log::info("Product not found for deletion", ['id' => $productId]);
            }
            return;
        }

        try {
            $product->delete();

            if (!$this->quiet && !$this->summaryOnly) {
                Log::info("Product deleted", [
                    'id' => $productId,
                    'name' => $product->name,
                    'sku' => $product->sku ?? 'N/A'
                ]);
            }
        } catch (Exception $e) {
            self::$stats['failed']++;
            Log::error("Failed to delete product", [
                'id' => $productId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Безопасное создание продукта с проверками внешних ключей
     */
    protected function createProductSafely(): void
    {
        $productId = $this->eventData['id'];
        
        try {
            $product = new Product();
            $this->fillProductData($product);
            
            // Проверяем внешние ключи перед сохранением
            if (!$this->validateForeignKeys($product)) {
                self::$stats['failed']++;
                return;
            }
            
            $product->save();

            // Обрабатываем связи только если продукт успешно сохранен
            $this->handleProductCategories($product);
            $this->handleProductAttributes($product);
            
            self::$stats['created']++;

            if (!$this->quiet && !$this->summaryOnly) {
                Log::info("Product created safely", [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku ?? 'N/A'
                ]);
            }
        } catch (Exception $e) {
            self::$stats['failed']++;
            Log::error("Failed to create product safely", [
                'id' => $productId,
                'error' => $e->getMessage(),
                'data_sample' => [
                    'name' => $this->eventData['name'] ?? 'N/A',
                    'sku' => $this->eventData['sku'] ?? 'N/A',
                    'model' => $this->eventData['model'] ?? 'N/A'
                ]
            ]);
        }
    }

    /**
     * Upsert для идемпотентности операций
     */
    protected function upsertProduct(): void
    {
        $productId = $this->eventData['id'];
        
        // Подготавливаем данные для upsert
        $productData = $this->prepareProductData();
        
        // Проверяем внешние ключи
        if (!$this->validateForeignKeysFromData($productData)) {
            throw new Exception("Foreign key validation failed");
        }
        
        // Используем INSERT ... ON DUPLICATE KEY UPDATE
        DB::table('products')->updateOrInsert(
            ['id' => $productId],
            $productData
        );
        
        // Получаем продукт для обработки связей
        $product = Product::find($productId);
        if ($product) {
            $this->handleProductCategories($product);
            $this->handleProductAttributes($product);
        }
    }

    /**
     * Валидация внешних ключей
     */
    protected function validateForeignKeys(Product $product): bool
    {
        // Проверяем manufacturer_id
        if ($product->manufacturer_id && !$this->manufacturerExists($product->manufacturer_id)) {
            Log::warning("Skipping product - manufacturer not found", [
                'product_id' => $product->id,
                'manufacturer_id' => $product->manufacturer_id
            ]);
            self::$stats['skipped_missing_manufacturer']++;
            $product->manufacturer_id = null; // Убираем некорректный ID
        }
        
        // Проверяем series_id
        if ($product->series_id && !$this->seriesExists($product->series_id)) {
            Log::warning("Skipping product - series not found", [
                'product_id' => $product->id,
                'series_id' => $product->series_id
            ]);
            self::$stats['skipped_missing_series']++;
            $product->series_id = null; // Убираем некорректный ID
        }
        
        return true; // Продолжаем создание даже с null внешними ключами
    }

    /**
     * Валидация внешних ключей для массива данных
     */
    protected function validateForeignKeysFromData(array &$data): bool
    {
        // Проверяем manufacturer_id
        if (isset($data['manufacturer_id']) && !$this->manufacturerExists($data['manufacturer_id'])) {
            Log::warning("Removing invalid manufacturer_id", [
                'product_id' => $data['id'],
                'manufacturer_id' => $data['manufacturer_id']
            ]);
            self::$stats['skipped_missing_manufacturer']++;
            unset($data['manufacturer_id']);
        }
        
        // Проверяем series_id
        if (isset($data['series_id']) && !$this->seriesExists($data['series_id'])) {
            Log::warning("Removing invalid series_id", [
                'product_id' => $data['id'],
                'series_id' => $data['series_id']
            ]);
            self::$stats['skipped_missing_series']++;
            unset($data['series_id']);
        }
        
        return true;
    }

    /**
     * Логирование статистики обработки
     */
    protected function logProcessingStats(): void
    {
        if (!$this->quiet) {
            Log::info("Product processing stats", self::$stats);
        }
    }

    /**
     * Получить статистику обработки
     */
    public static function getStats(): array
    {
        return self::$stats;
    }

    /**
     * Сброс статистики
     */
    public static function resetStats(): void
    {
        self::$stats = [
            'processed' => 0,
            'created' => 0,
            'updated' => 0,
            'failed' => 0,
            'skipped_missing_series' => 0,
            'skipped_missing_manufacturer' => 0,
        ];
        
        self::$existingSeries = [];
        self::$existingManufacturers = [];
        self::$existingCategories = [];
    }
}