<?php

namespace App\Jobs\RabbitMQ;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\Category;
use App\Models\ProductCategory;
use Exception;

class ProcessProductJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $eventData;
    protected string $eventType;
    protected bool $quiet;
    protected bool $summaryOnly;

    public function __construct(array $eventData, string $eventType, bool $quiet = false, bool $summaryOnly = false)
    {
        $this->eventData = $eventData;
        $this->eventType = $eventType;
        $this->quiet = $quiet;
        $this->summaryOnly = $summaryOnly;
    }

    public function handle(): void
    {
        try {
            if (!$this->validateEventData()) {
                Log::warning('Invalid product event data', [
                    'event_type' => $this->eventType,
                    'data' => $this->eventData
                ]);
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
            }

        } catch (Exception $e) {
            Log::error('Product job processing error', [
                'event_type' => $this->eventType,
                'event_data' => $this->eventData,
                'error' => $e->getMessage()
            ]);
            throw $e;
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
        
        $existingProduct = Product::find($productId);
        if ($existingProduct) {
            if (!$this->quiet) {
                Log::info("Product already exists, updating instead", ['id' => $productId]);
            }
            $this->handleProductUpdated();
            return;
        }

        $product = new Product();
        $this->fillProductData($product);
        $product->save();

        // Обрабатываем категории товара
        $this->handleProductCategories($product);

        // Обрабатываем значения атрибутов
        $this->handleProductAttributes($product);

        if (!$this->quiet && !$this->summaryOnly) {
            Log::info("Product created", [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku ?? 'N/A'
            ]);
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
            $this->handleProductCreated();
            return;
        }

        $this->fillProductData($product);
        $product->save();

        // Обрабатываем категории товара
        $this->handleProductCategories($product);

        // Обрабатываем значения атрибутов
        $this->handleProductAttributes($product);

        if (!$this->quiet && !$this->summaryOnly) {
            Log::info("Product updated", [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku ?? 'N/A'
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

        $product->delete();

        if (!$this->quiet && !$this->summaryOnly) {
            Log::info("Product deleted", [
                'id' => $productId,
                'name' => $product->name,
                'sku' => $product->sku ?? 'N/A'
            ]);
        }
    }

    protected function fillProductData(Product $product): void
    {
        // Основные обязательные поля
        $product->id = (int) $this->eventData['id'];
        $product->name = $this->eventData['name'];
        
        // Импортируем ind_product_id если есть
        if (isset($this->eventData['ind_product_id'])) {
            $product->ind_product_id = $this->eventData['ind_product_id'];
        }
        
        // SKU и UPC - обязательная обработка для SKU
        // Если sku пустой, используем model как sku
        if (!empty($this->eventData['sku'])) {
            $product->sku = $this->eventData['sku'];
            $product->sku_org = $this->eventData['sku'];
        } elseif (!empty($this->eventData['model'])) {
            // model становится sku, если sku пустой
            $product->sku = $this->eventData['model'];
            $product->sku_org = $this->eventData['model'];
        } else {
            // Генерируем SKU если ни sku, ни model нет
            $product->sku = $this->generateSku($this->eventData);
            $product->sku_org = $product->sku;
        }
        
        if (isset($this->eventData['upc']) && !empty($this->eventData['upc'])) {
            $product->upc = $this->eventData['upc'];
        }
        
        // Цена (маппим разные типы цен)
        if (isset($this->eventData['price'])) {
            $product->price = (float) $this->eventData['price'];
        }
        
        if (isset($this->eventData['benchmark_price'])) {
            $product->price = (float) $this->eventData['benchmark_price'];
        }
        
        // Категории обрабатываем отдельно после сохранения товара
        
        if (isset($this->eventData['brand_id'])) {
            $product->manufacturer_id = (int) $this->eventData['brand_id'];
        }
        
        if (isset($this->eventData['series_id'])) {
            $product->series_id = (int) $this->eventData['series_id'];
        }
        
        // Статус и активность
        if (isset($this->eventData['status'])) {
            $product->status = (bool) $this->eventData['status'];
            $product->is_active = (bool) $this->eventData['status']; // дублируем в is_active
        }
        
        // Количество (из quantity_class)
        if (isset($this->eventData['quantity_class'])) {
            $product->quantity = (int) $this->eventData['quantity_class'];
        }
        
        // Изображение - особая обработка для S3
        if (isset($this->eventData['image']) && !empty($this->eventData['image'])) {
            $product->main_image = $this->processImageUrl($this->eventData['image']);
        }
        
        // НДС (если есть)
        if (isset($this->eventData['vat_rate'])) {
            $product->vat_rate = (float) $this->eventData['vat_rate'];
        } else {
            $product->vat_rate = 0.20; // по умолчанию 20%
        }
        
        // Дополнительные поля
        $product->is_featured = false; // по умолчанию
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
     * Генерация SKU если его нет в данных
     */
    private function generateSku(array $eventData): string
    {
        // Приоритет генерации SKU:
        // 1. Используем model если есть
        if (!empty($eventData['model'])) {
            return 'SKU-' . $eventData['model'];
        }
        
        // 2. Используем model_manufacturer если есть
        if (!empty($eventData['model_manufacturer'])) {
            return 'SKU-' . $eventData['model_manufacturer'];
        }
        
        // 3. Используем UPC если есть
        if (!empty($eventData['upc'])) {
            return 'SKU-' . $eventData['upc'];
        }
        
        // 4. Генерируем на основе ID и части названия
        $nameSlug = $this->generateSlug($eventData['name'] ?? 'product');
        return 'SKU-' . $eventData['id'] . '-' . $nameSlug;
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

    protected function handleProductAttributes(Product $product): void
    {
        if (!isset($this->eventData['attributes']) || !is_array($this->eventData['attributes'])) {
            return;
        }

        foreach ($this->eventData['attributes'] as $attributeData) {
            if (!isset($attributeData['attribute_id']) || !isset($attributeData['value'])) {
                continue;
            }

            try {
                // Структура industriation-back отличается от стандартной
                $value = $attributeData['value'];
                
                ProductAttributeValue::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'attribute_id' => $attributeData['attribute_id']
                    ],
                    [
                        'value_from' => is_string($value) ? $value : (string) $value,
                        'value_to' => null, // для диапазонов, пока оставляем null
                        'value_from_id' => null,
                        'value_to_id' => null,
                    ]
                );
            } catch (Exception $e) {
                Log::error('Product attribute value processing error', [
                    'product_id' => $product->id,
                    'attribute_data' => $attributeData,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Обрабатываем связи товара с категориями
     */
    protected function handleProductCategories(Product $product): void
    {
        if (!isset($this->eventData['categories']) || !is_array($this->eventData['categories'])) {
            // Если категорий нет, присваиваем дефолтную
            $defaultCategory = $this->getOrCreateDefaultCategory();
            $this->attachCategoryToProduct($product, $defaultCategory->id, null, true);
            return;
        }

        // Удаляем все существующие связи с категориями
        $product->productCategories()->delete();

        // Обрабатываем каждую категорию
        $isPrimarySet = false;
        
        foreach ($this->eventData['categories'] as $index => $categoryData) {
            $externalCategoryId = $categoryData['external_category_id'] ?? null;
            $isPrimary = ($categoryData['is_primary'] ?? false) || ($index === 0 && !$isPrimarySet);
            
            if ($externalCategoryId) {
                // Ищем категорию по external_category_id
                $category = Category::byExternalId($externalCategoryId)->first();
                
                if ($category) {
                    $this->attachCategoryToProduct($product, $category->id, $externalCategoryId, $isPrimary, $index);
                    if ($isPrimary) {
                        $isPrimarySet = true;
                    }
                } else {
                    if (!$this->quiet) {
                        Log::warning('Category not found by external_category_id', [
                            'product_id' => $product->id,
                            'external_category_id' => $externalCategoryId
                        ]);
                    }
                }
            }
        }

        // Если не удалось установить ни одной категории, устанавливаем дефолтную
        if ($product->productCategories()->count() === 0) {
            $defaultCategory = $this->getOrCreateDefaultCategory();
            $this->attachCategoryToProduct($product, $defaultCategory->id, null, true);
        }
    }

    /**
     * Привязываем товар к категории
     */
    protected function attachCategoryToProduct(Product $product, int $categoryId, ?int $externalCategoryId, bool $isPrimary, int $sortOrder = 0): void
    {
        ProductCategory::create([
            'product_id' => $product->id,
            'category_id' => $categoryId,
            'external_category_id' => $externalCategoryId,
            'is_primary' => $isPrimary,
            'sort_order' => $sortOrder,
        ]);
    }

    /**
     * Получить или создать дефолтную категорию для товаров без категории
     */
    protected function getOrCreateDefaultCategory(): Category
    {
        // Пытаемся найти корневую категорию или любую активную категорию
        $category = Category::where('is_active', true)
            ->orderBy('id')
            ->first();
            
        if ($category) {
            return $category;
        }
        
        // Если нет активных категорий, создаем дефолтную
        $defaultCategory = Category::firstOrCreate(
            ['name' => 'Общие товары'],
            [
                'slug' => 'general-products',
                'description' => 'Категория для товаров без определенной категории',
                'is_active' => true,
                'sort_order' => 999,
                'external_category_id' => null,
            ]
        );
        
        return $defaultCategory;
    }
}