<?php

namespace App\Jobs\RabbitMQ\Traits;

use App\Models\Product;
use App\Models\Manufacturer;
use App\Models\Series;
use Illuminate\Support\Facades\Log;

/**
 * Трейт для работы с основными данными продуктов
 */
trait ProductDataTrait
{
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
     * Заполнение данных продукта
     */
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
     * Генерация slug из названия
     */
    protected function generateSlug(string $name, int $maxLength = 20): string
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
     * Получение цены
     */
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

    /**
     * Получение статуса
     */
    protected function getStatus(): bool
    {
        return isset($this->eventData['status']) ? (bool) $this->eventData['status'] : true;
    }

    /**
     * Получение количества
     */
    protected function getQuantity(): int
    {
        return isset($this->eventData['quantity_class']) ? (int) $this->eventData['quantity_class'] : 0;
    }

    /**
     * Получение НДС
     */
    protected function getVatRate(): float
    {
        return isset($this->eventData['vat_rate']) ? (float) $this->eventData['vat_rate'] : 0.20;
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

    /**
     * Обработка URL изображения для S3
     */
    protected function processImageUrl(?string $imageUrl): ?string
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
}