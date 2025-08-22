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
use App\Models\Category;
use App\Models\ProductCategory;
use App\Models\Series;
use App\Models\Manufacturer;
use Exception;

class ProcessProductJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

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

    protected function validateEventData(): bool
    {
        return isset($this->eventData['id']) && 
               isset($this->eventData['name']) &&
               is_numeric($this->eventData['id']);
    }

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
     * Подготовка данных продукта для базы
     */
    protected function prepareProductData(): array
    {
        // Обязательная генерация SKU
        $sku = $this->generateSafeSku($this->eventData);
        
        $data = [
            'id' => (int) $this->eventData['id'],
            'name' => $this->eventData['name'],
            'sku' => $sku,
            'sku_org' => $sku,
            'price' => $this->getPrice(),
            'status' => $this->getStatus(),
            'is_active' => $this->getStatus(),
            'quantity' => $this->getQuantity(),
            'vat_rate' => $this->getVatRate(),
            'is_featured' => false,
            'views_count' => 0,
            'sales_count' => 0,
            'sort_order' => 0,
            'updated_at' => now(),
        ];
        
        // Добавляем created_at только для новых записей
        if (!Product::find($this->eventData['id'])) {
            $data['created_at'] = isset($this->eventData['created_at']) 
                ? $this->eventData['created_at'] 
                : now();
        }
        
        // Добавляем внешние ключи только если они существуют
        if ($manufacturerId = $this->getValidManufacturerId()) {
            $data['manufacturer_id'] = $manufacturerId;
        }
        
        if ($seriesId = $this->getValidSeriesId()) {
            $data['series_id'] = $seriesId;
        }
        
        // Дополнительные поля
        if (isset($this->eventData['ind_product_id'])) {
            $data['ind_product_id'] = $this->eventData['ind_product_id'];
        }
        
        if (!empty($this->eventData['upc'])) {
            $data['upc'] = $this->eventData['upc'];
        }
        
        if (!empty($this->eventData['image'])) {
            $data['main_image'] = $this->processImageUrl($this->eventData['image']);
        }
        
        return $data;
    }

    /**
     * Безопасная генерация SKU
     */
    protected function generateSafeSku(array $eventData): string
    {
        // 1. Используем существующий SKU если есть
        if (!empty($eventData['sku'])) {
            return $eventData['sku'];
        }
        
        // 2. Используем model как SKU
        if (!empty($eventData['model'])) {
            return $eventData['model'];
        }
        
        // 3. Используем model_manufacturer
        if (!empty($eventData['model_manufacturer'])) {
            return $eventData['model_manufacturer'];
        }
        
        // 4. Используем UPC
        if (!empty($eventData['upc'])) {
            return 'UPC-' . $eventData['upc'];
        }
        
        // 5. Генерируем на основе ID и названия
        $nameSlug = $this->generateSlug($eventData['name'] ?? 'product');
        return 'SKU-' . $eventData['id'] . '-' . $nameSlug;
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
     * Проверка существования производителя с кэшированием
     */
    protected function manufacturerExists(int $manufacturerId): bool
    {
        if (!isset(self::$existingManufacturers[$manufacturerId])) {
            self::$existingManufacturers[$manufacturerId] = Manufacturer::where('id', $manufacturerId)->exists();
        }
        
        return self::$existingManufacturers[$manufacturerId];
    }

    /**
     * Проверка существования серии с кэшированием
     */
    protected function seriesExists(int $seriesId): bool
    {
        if (!isset(self::$existingSeries[$seriesId])) {
            self::$existingSeries[$seriesId] = Series::where('id', $seriesId)->exists();
        }
        
        return self::$existingSeries[$seriesId];
    }

    /**
     * Получение валидного ID производителя
     */
    protected function getValidManufacturerId(): ?int
    {
        if (!isset($this->eventData['brand_id'])) {
            return null;
        }
        
        $manufacturerId = (int) $this->eventData['brand_id'];
        return $this->manufacturerExists($manufacturerId) ? $manufacturerId : null;
    }

    /**
     * Получение валидного ID серии
     */
    protected function getValidSeriesId(): ?int
    {
        if (!isset($this->eventData['series_id'])) {
            return null;
        }
        
        $seriesId = (int) $this->eventData['series_id'];
        return $this->seriesExists($seriesId) ? $seriesId : null;
    }

    protected function fillProductData(Product $product): void
    {
        // Основные поля
        $product->id = (int) $this->eventData['id'];
        $product->name = $this->eventData['name'];
        
        // Безопасная генерация SKU
        $sku = $this->generateSafeSku($this->eventData);
        $product->sku = $sku;
        $product->sku_org = $sku;
        
        // Цена
        $product->price = $this->getPrice();
        
        // Статус
        $product->status = $this->getStatus();
        $product->is_active = $this->getStatus();
        
        // Количество
        $product->quantity = $this->getQuantity();
        
        // НДС
        $product->vat_rate = $this->getVatRate();
        
        // Внешние ключи (с проверкой)
        $product->manufacturer_id = $this->getValidManufacturerId();
        $product->series_id = $this->getValidSeriesId();
        
        // Дополнительные поля
        if (isset($this->eventData['ind_product_id'])) {
            $product->ind_product_id = $this->eventData['ind_product_id'];
        }
        
        if (!empty($this->eventData['upc'])) {
            $product->upc = $this->eventData['upc'];
        }
        
        if (!empty($this->eventData['image'])) {
            $product->main_image = $this->processImageUrl($this->eventData['image']);
        }
        
        // Значения по умолчанию
        $product->is_featured = false;
        $product->views_count = 0;
        $product->sales_count = 0;
        $product->sort_order = 0;
        
        // Даты
        if (isset($this->eventData['created_at'])) {
            $product->created_at = $this->eventData['created_at'];
        }
        
        if (isset($this->eventData['updated_at'])) {
            $product->updated_at = $this->eventData['updated_at'];
        }
    }

    protected function getPrice(): float
    {
        if (isset($this->eventData['price'])) {
            return (float) $this->eventData['price'];
        }
        
        if (isset($this->eventData['benchmark_price'])) {
            return (float) $this->eventData['benchmark_price'];
        }
        
        return 0.0;
    }

    protected function getStatus(): bool
    {
        return isset($this->eventData['status']) ? (bool) $this->eventData['status'] : true;
    }

    protected function getQuantity(): int
    {
        return isset($this->eventData['quantity_class']) ? (int) $this->eventData['quantity_class'] : 0;
    }

    protected function getVatRate(): float
    {
        return isset($this->eventData['vat_rate']) ? (float) $this->eventData['vat_rate'] : 0.20;
    }
    
    /**
     * Обработка URL изображения для S3
     */
    private function processImageUrl(?string $imageUrl): ?string
    {
        if (empty($imageUrl)) {
            return null;
        }
        
        // Если это уже полный S3 URL, возвращаем как есть
        if (strpos($imageUrl, 'https://') === 0 || strpos($imageUrl, 'http://') === 0) {
            return $imageUrl;
        }
        
        return '/' . ltrim($imageUrl, '/');
    }
    

    
    /**
     * Генерация slug из названия
     */
    private function generateSlug(string $name, int $maxLength = 20): string
    {
        // Убираем специальные символы и оставляем только буквы, цифры и дефисы
        $slug = preg_replace('/[^a-zA-Z0-9а-яёА-ЯЁ\s-]/u', '', $name);
        $slug = preg_replace('/\s+/', '-', trim($slug));
        $slug = strtoupper($slug);
        
        // Ограничиваем длину
        if (strlen($slug) > $maxLength) {
            $slug = substr($slug, 0, $maxLength);
        }
        
        return $slug ?: 'PRODUCT';
    }

    /**
     * Обработка атрибутов продукта (упрощенная версия)
     */
    protected function handleProductAttributes(Product $product): void
    {
        // Пока пропускаем обработку атрибутов для стабильности
        // Можно добавить позже после решения основных проблем
    }

    /**
     * Обработка категорий продукта (упрощенная версия)
     */
    protected function handleProductCategories(Product $product): void
    {
        // Пока пропускаем обработку категорий для стабильности
        // Можно добавить позже после решения основных проблем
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