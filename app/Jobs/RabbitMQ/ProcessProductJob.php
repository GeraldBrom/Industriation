<?php

namespace App\Jobs\RabbitMQ;

use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\ProductCategory;
use App\Models\Series;
use App\Services\PageCacheService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessProductJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $eventData;

    protected string $eventType;

    protected bool $quiet;

    protected bool $summaryOnly;

    protected PageCacheService $pageCacheService;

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
        $this->pageCacheService = app(PageCacheService::class);
    }

    public function handle(): void
    {
        self::$stats['processed']++;

        try {
            if (! $this->validateEventData()) {
                Log::warning('Invalid product event data', [
                    'event_type' => $this->eventType,
                    'data' => $this->eventData,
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
                        'data' => $this->eventData,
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
                'stats' => self::$stats,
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

            if (! $this->quiet && ! $this->summaryOnly) {
                Log::info('Product created/updated via upsert', [
                    'id' => $productId,
                    'name' => $this->eventData['name'] ?? 'N/A',
                ]);
            }
        } catch (Exception $e) {
            // Фолбэк к стандартному методу если upsert не сработал
            $existingProduct = Product::find($productId);
            if ($existingProduct) {
                if (! $this->quiet) {
                    Log::info('Product already exists, updating instead', ['id' => $productId]);
                }
                $this->handleProductUpdated();
            } else {
                $this->createProductSafely();
            }
        }

        // Очищаем кэш страниц связанных с товарами
        $this->pageCacheService->clearByTags(['products', 'catalog']);
    }

    protected function handleProductUpdated(): void
    {
        $productId = $this->eventData['id'];

        $product = Product::find($productId);
        if (! $product) {
            if (! $this->quiet) {
                Log::info('Product not found, creating new one', ['id' => $productId]);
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

            if (! $this->quiet && ! $this->summaryOnly) {
                Log::info('Product updated', [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku ?? 'N/A',
                ]);
            }
        } catch (Exception $e) {
            self::$stats['failed']++;
            Log::error('Failed to update product', [
                'id' => $productId,
                'error' => $e->getMessage(),
            ]);
        }

        // Очищаем кэш страниц связанных с товарами
        $this->pageCacheService->clearByTags(['products', 'catalog']);
    }

    protected function handleProductDeleted(): void
    {
        $productId = $this->eventData['id'];

        $product = Product::find($productId);
        if (! $product) {
            if (! $this->quiet) {
                Log::info('Product not found for deletion', ['id' => $productId]);
            }

            return;
        }

        try {
            $product->delete();

            if (! $this->quiet && ! $this->summaryOnly) {
                Log::info('Product deleted', [
                    'id' => $productId,
                    'name' => $product->name,
                    'sku' => $product->sku ?? 'N/A',
                ]);
            }
        } catch (Exception $e) {
            self::$stats['failed']++;
            Log::error('Failed to delete product', [
                'id' => $productId,
                'error' => $e->getMessage(),
            ]);
        }

        // Очищаем кэш страниц связанных с товарами
        $this->pageCacheService->clearByTags(['products', 'catalog']);
    }

    /**
     * Безопасное создание продукта с проверками внешних ключей
     */
    protected function createProductSafely(): void
    {
        $productId = $this->eventData['id'];

        try {
            $product = new Product;
            $this->fillProductData($product);

            // Проверяем внешние ключи перед сохранением
            if (! $this->validateForeignKeys($product)) {
                self::$stats['failed']++;

                return;
            }

            $product->save();

            // Обрабатываем связи только если продукт успешно сохранен
            $this->handleProductCategories($product);
            $this->handleProductAttributes($product);

            self::$stats['created']++;

            if (! $this->quiet && ! $this->summaryOnly) {
                Log::info('Product created safely', [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku ?? 'N/A',
                ]);
            }
        } catch (Exception $e) {
            self::$stats['failed']++;
            Log::error('Failed to create product safely', [
                'id' => $productId,
                'error' => $e->getMessage(),
                'data_sample' => [
                    'name' => $this->eventData['name'] ?? 'N/A',
                    'sku' => $this->eventData['sku'] ?? 'N/A',
                    'model' => $this->eventData['model'] ?? 'N/A',
                ],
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
        if (! $this->validateForeignKeysFromData($productData)) {
            throw new Exception('Foreign key validation failed');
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
        if (! Product::find($this->eventData['id'])) {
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

        if (! empty($this->eventData['upc'])) {
            $data['upc'] = $this->eventData['upc'];
        }

        if (! empty($this->eventData['image'])) {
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
        if (! empty($eventData['sku'])) {
            return $eventData['sku'];
        }

        // 2. Используем model как SKU
        if (! empty($eventData['model'])) {
            return $eventData['model'];
        }

        // 3. Используем model_manufacturer
        if (! empty($eventData['model_manufacturer'])) {
            return $eventData['model_manufacturer'];
        }

        // 4. Используем UPC
        if (! empty($eventData['upc'])) {
            return 'UPC-'.$eventData['upc'];
        }

        // 5. Генерируем на основе ID и названия
        $nameSlug = $this->generateSlug($eventData['name'] ?? 'product');

        return 'SKU-'.$eventData['id'].'-'.$nameSlug;
    }

    /**
     * Валидация внешних ключей
     */
    protected function validateForeignKeys(Product $product): bool
    {
        // Проверяем manufacturer_id
        if ($product->manufacturer_id && ! $this->manufacturerExists($product->manufacturer_id)) {
            Log::warning('Skipping product - manufacturer not found', [
                'product_id' => $product->id,
                'manufacturer_id' => $product->manufacturer_id,
            ]);
            self::$stats['skipped_missing_manufacturer']++;
            $product->manufacturer_id = null; // Убираем некорректный ID
        }

        // Проверяем series_id
        if ($product->series_id && ! $this->seriesExists($product->series_id)) {
            Log::warning('Skipping product - series not found', [
                'product_id' => $product->id,
                'series_id' => $product->series_id,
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
        if (isset($data['manufacturer_id']) && ! $this->manufacturerExists($data['manufacturer_id'])) {
            Log::warning('Removing invalid manufacturer_id', [
                'product_id' => $data['id'],
                'manufacturer_id' => $data['manufacturer_id'],
            ]);
            self::$stats['skipped_missing_manufacturer']++;
            unset($data['manufacturer_id']);
        }

        // Проверяем series_id
        if (isset($data['series_id']) && ! $this->seriesExists($data['series_id'])) {
            Log::warning('Removing invalid series_id', [
                'product_id' => $data['id'],
                'series_id' => $data['series_id'],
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
        if (! isset(self::$existingManufacturers[$manufacturerId])) {
            self::$existingManufacturers[$manufacturerId] = Manufacturer::where('id', $manufacturerId)->exists();
        }

        return self::$existingManufacturers[$manufacturerId];
    }

    /**
     * Проверка существования серии с кэшированием
     */
    protected function seriesExists(int $seriesId): bool
    {
        if (! isset(self::$existingSeries[$seriesId])) {
            self::$existingSeries[$seriesId] = Series::where('id', $seriesId)->exists();
        }

        return self::$existingSeries[$seriesId];
    }

    /**
     * Получение валидного ID производителя
     */
    protected function getValidManufacturerId(): ?int
    {
        if (! isset($this->eventData['brand_id'])) {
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
        if (! isset($this->eventData['series_id'])) {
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

        if (! empty($this->eventData['upc'])) {
            $product->upc = $this->eventData['upc'];
        }

        if (! empty($this->eventData['image'])) {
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

        return '/'.ltrim($imageUrl, '/');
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
                'attributes_sample' => array_slice($this->eventData['attributes'] ?? [], 0, 3), // Первые 3 для диагностики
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
    public function createAttributeFromData(array $attributeData): ?ProductAttribute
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

    /**
     * Обработка категорий продукта
     */
    protected function handleProductCategories(Product $product): void
    {
        // Проверяем есть ли категории в данных события
        if (! isset($this->eventData['categories']) || ! is_array($this->eventData['categories']) || empty($this->eventData['categories'])) {
            return;
        }

        try {
            // Удаляем существующие связи при обновлении
            if ($this->eventType === 'updated') {
                ProductCategory::where('product_id', $product->id)->delete();
            }

            $categories = $this->eventData['categories'];

            foreach ($categories as $categoryData) {
                if (! $this->validateCategoryData($categoryData)) {
                    continue;
                }

                // Проверяем существование категории с кэшированием
                if (! $this->categoryExists($categoryData['id'])) {
                    if (! $this->quiet) {
                        Log::warning('Category not found, skipping', [
                            'product_id' => $product->id,
                            'category_id' => $categoryData['id'],
                        ]);
                    }

                    continue;
                }

                // Создаём или обновляем связь продукт-категория
                ProductCategory::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'category_id' => $categoryData['id'],
                    ],
                    [
                        'external_category_id' => $categoryData['external_category_id'] ?? null,
                        'is_primary' => $categoryData['is_primary'] ?? false,
                        'sort_order' => $categoryData['sort_order'] ?? 0,
                    ]
                );
            }

            if (! $this->quiet && ! $this->summaryOnly) {
                Log::info('Product categories processed', [
                    'product_id' => $product->id,
                    'categories_count' => count($categories),
                ]);
            }

        } catch (Exception $e) {
            Log::error('Failed to process product categories', [
                'product_id' => $product->id,
                'error' => $e->getMessage(),
                'categories_sample' => array_slice($this->eventData['categories'] ?? [], 0, 3),
            ]);
        }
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

    /**
     * Проверка существования категории с кэшированием
     */
    protected function categoryExists(int $categoryId): bool
    {
        if (! isset(self::$existingCategories[$categoryId])) {
            self::$existingCategories[$categoryId] = Category::where('id', $categoryId)->exists();
        }

        return self::$existingCategories[$categoryId];
    }

    /**
     * Логирование статистики обработки
     */
    protected function logProcessingStats(): void
    {
        if (! $this->quiet) {
            Log::info('Product processing stats', self::$stats);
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
