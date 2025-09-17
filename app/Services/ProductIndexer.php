<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ProductIndexer
{
    private ElasticsearchService $elasticsearch;
    private string $indexName;

    public function __construct(ElasticsearchService $elasticsearch)
    {
        $this->elasticsearch = $elasticsearch;
        $this->indexName = $this->elasticsearch->getIndexName('products');
    }

    /**
     * Создать индекс товаров
     */
    public function createIndex(): bool
    {
        $settings = config('elasticsearch.indices.products');
        
        if ($this->elasticsearch->indexExists($this->indexName)) {
            Log::info("Index {$this->indexName} already exists");
            return true;
        }

        return $this->elasticsearch->createIndex($this->indexName, $settings);
    }

    /**
     * Пересоздать индекс товаров
     */
    public function recreateIndex(): bool
    {
        $this->elasticsearch->deleteIndex($this->indexName);
        return $this->createIndex();
    }

    /**
     * Индексировать один товар
     */
    public function indexProduct(Product $product): bool
    {
        $document = $this->prepareProductDocument($product);
        return $this->elasticsearch->indexDocument($this->indexName, (string)$product->id, $document);
    }

    /**
     * Индексировать товары массово с профилированием
     */
    public function bulkIndexProducts(Collection $products): bool
    {
        $startTime = microtime(true);
        $documents = [];
        $errors = 0;
        
        // Профилируем подготовку документов
        $docPrepStart = microtime(true);
        
        foreach ($products as $product) {
            try {
                $document = $this->prepareProductDocument($product);
                if (!empty($document)) {
                    $documents[$product->id] = $document;
                }
            } catch (\Exception $e) {
                Log::error("Failed to prepare document for product {$product->id}: " . $e->getMessage());
                $errors++;
                
                // Создаем минимальный документ для проблемного товара
                $documents[$product->id] = [
                    'id' => $product->id,
                    'sku' => $this->sanitizeString($product->sku ?? ''),
                    'name' => $this->sanitizeString($product->name ?? $product->sku ?? 'Product ' . $product->id),
                    'description' => '',
                    'price' => (float)($product->price ?? 0),
                    'quantity' => (int)($product->quantity ?? 0),
                    'is_active' => (bool)($product->is_active ?? false),
                    'is_featured' => false,
                    'views_count' => 0,
                    'sales_count' => 0,
                    'created_at' => $product->created_at?->toISOString(),
                    'updated_at' => $product->updated_at?->toISOString(),
                    'suggest' => [
                        'input' => [$this->sanitizeString($product->sku ?? 'product_' . $product->id)]
                    ]
                ];
            }
        }
        
        $docPrepTime = round((microtime(true) - $docPrepStart) * 1000, 2);

        if (empty($documents)) {
            Log::warning("No documents to index in batch");
            return false;
        }

        // Профилируем отправку в Elasticsearch
        $esStart = microtime(true);
        $result = $this->elasticsearch->bulkIndex($this->indexName, $documents);
        $esTime = round((microtime(true) - $esStart) * 1000, 2);
        
        $totalTime = round((microtime(true) - $startTime) * 1000, 2);
        
        // Логируем только если время обработки превышает норму
        if ($totalTime > 1000) {
            Log::info("Bulk index performance: Total={$totalTime}ms, DocPrep={$docPrepTime}ms, ES={$esTime}ms, Products=" . count($products));
        }
        
        if ($errors > 0) {
            Log::warning("Bulk indexing completed with {$errors} document preparation errors");
        }
        
        return $result;
    }

    /**
     * Индексировать все товары
     */
    public function indexAllProducts(int $batchSize = 1000): bool
    {
        $totalProducts = Product::where('is_active', true)->count();
        $processed = 0;
        $success = true;

        Log::info("Starting to index {$totalProducts} products in batches of {$batchSize}");

        Product::where('is_active', true)
            ->with([
                'description', 'manufacturer', 'series',
                'categories', 'attributeValues.attribute',
                'images', 'files', 'analogs'
            ])
            ->chunk($batchSize, function (Collection $products) use (&$processed, &$success, $totalProducts) {
                if (!$this->bulkIndexProducts($products)) {
                    $success = false;
                    Log::error("Failed to index batch starting from product ID: " . $products->first()->id);
                    return false;
                }

                $processed += $products->count();
                Log::info("Indexed {$processed}/{$totalProducts} products");
                
                return true;
            });

        if ($success) {
            $this->elasticsearch->refreshIndex($this->indexName);
            Log::info("Successfully indexed all {$processed} products");
        }

        return $success;
    }

    /**
     * Удалить товар из индекса
     */
    public function deleteProduct(int $productId): bool
    {
        return $this->elasticsearch->deleteDocument($this->indexName, (string)$productId);
    }

    /**
     * Подготовить документ товара для индексации
     */
    private function prepareProductDocument(Product $product): array
    {
        try {
            // Загружаем связанные данные если они не загружены
            $this->loadProductRelations($product);

            // Безопасно получаем и очищаем данные
            $name = $this->sanitizeString($product->name ?? $product->sku ?? '');
            $description = $this->sanitizeString($product->description?->description ?? '');
            $sku = $this->sanitizeString($product->sku ?? '');

            $document = [
                'id' => $product->id,
                'sku' => $sku,
                'name' => $name,
                'description' => $description,
                'price' => (float)($product->price ?? 0),
                'quantity' => (int)($product->quantity ?? 0),
                'is_active' => (bool)($product->is_active ?? false),
                'is_featured' => (bool)($product->is_featured ?? false),
                'views_count' => (int)($product->views_count ?? 0),
                'sales_count' => (int)($product->sales_count ?? 0),
                'created_at' => $product->created_at?->toISOString(),
                'updated_at' => $product->updated_at?->toISOString(),

                // Расширенные поля
                'slug' => $this->sanitizeString($product->slug ?? ''),
                'sku_org' => $this->sanitizeString($product->sku_org ?? ''),
                'upc' => $this->sanitizeString($product->upc ?? ''),
                'vat_rate' => (float)($product->vat_rate ?? 0),
                'quantity_remote' => (int)($product->quantity_remote ?? 0),
                'quantity_days' => (int)($product->quantity_days ?? 0),
                'sort_order' => (int)($product->sort_order ?? 0),
                'status' => (bool)($product->status ?? false),

                // Вычисляемые поля
                'in_stock' => ($product->quantity ?? 0) > 0,
                'available_remote' => ($product->quantity_remote ?? 0) > 0,
                'price_range' => $this->getPriceRange((float)($product->price ?? 0)),
                'popularity_score' => $this->calculatePopularityScore($product),
                'search_boost' => $this->calculateSearchBoost($product),
            ];

            // Добавляем производителя
            if ($product->manufacturer) {
                $document['manufacturer'] = $this->sanitizeString($product->manufacturer->name ?? '');
            }

            // Добавляем категории
            if ($product->categories->isNotEmpty()) {
                $document['categories'] = $product->categories->map(function ($category) {
                    return [
                        'id' => $category->id,
                        'name' => $this->sanitizeString($category->name ?? ''),
                        'slug' => $this->sanitizeString($category->slug ?? ''),
                    ];
                })->toArray();
            }

            // Добавляем атрибуты
            if ($product->attributeValues->isNotEmpty()) {
                $document['attributes'] = $product->attributeValues->map(function ($attributeValue) {
                    return [
                        'name' => $this->sanitizeString($attributeValue->attribute?->name ?? ''),
                        'value' => $this->sanitizeString($attributeValue->value ?? ''),
                    ];
                })->toArray();
            }

            // Подготавливаем данные для автодополнения
            $suggestions = [];
            
            // Добавляем SKU для автодополнения
            if (!empty($sku)) {
                $suggestions[] = $sku;
            }
            
            // Добавляем название для автодополнения
            if (!empty($name)) {
                $suggestions[] = $name;
                // Разбиваем название на слова для лучшего автодополнения
                $words = explode(' ', $name);
                foreach ($words as $word) {
                    $word = trim($word);
                    if (strlen($word) > 2) {
                        $suggestions[] = $word;
                    }
                }
            }
            
            // Добавляем производителя для автодополнения
            if ($product->manufacturer && !empty($product->manufacturer->name)) {
                $manufacturerName = $this->sanitizeString($product->manufacturer->name);
                if (!empty($manufacturerName)) {
                    $suggestions[] = $manufacturerName;
                }
            }

            // Добавляем серию
            if ($product->series) {
                $document['series'] = [
                    'id' => $product->series->id,
                    'name' => $this->sanitizeString($product->series->name ?? ''),
                    'slug' => $this->sanitizeString($product->series->slug ?? ''),
                ];
            }

            // Добавляем основное изображение в правильном формате для Elasticsearch (соответствует маппингу)
            $mainImage = $product->main_image ?? '';
            $document['main_image'] = [
                'filename' => $mainImage ? basename($mainImage) : '',
                'path' => $mainImage,
                'alt' => $this->sanitizeString($product->name ?? '')
            ];

            // Упрощенная версия без тяжелых связей для быстрой переиндексации
            $document['images'] = [];
            $document['files'] = [];
            $document['analogs'] = [];
            $document['accessories'] = [];

            // Добавляем расширенное описание
            $document['full_description'] = $this->sanitizeString($product->description?->description ?? '');
            $document['meta_description'] = $this->sanitizeString($product->description?->meta_description ?? '');
            $document['meta_keywords'] = $this->sanitizeString($product->description?->meta_keywords ?? '');

            // Поисковые теги (собираем из всех текстовых полей)
            $document['search_tags'] = $this->generateSearchTags($product, $document);

            $document['suggest'] = [
                'input' => array_values(array_unique(array_filter($suggestions)))
            ];

            return $document;
            
        } catch (\Exception $e) {
            Log::error("Error preparing product document for ID {$product->id}: " . $e->getMessage());
            
            // Возвращаем минимальный документ в случае ошибки
            return [
                'id' => $product->id,
                'sku' => $this->sanitizeString($product->sku ?? ''),
                'name' => $this->sanitizeString($product->name ?? $product->sku ?? ''),
                'description' => '',
                'price' => (float)($product->price ?? 0),
                'quantity' => (int)($product->quantity ?? 0),
                'is_active' => (bool)($product->is_active ?? false),
                'is_featured' => false,
                'views_count' => 0,
                'sales_count' => 0,
                'created_at' => $product->created_at?->toISOString(),
                'updated_at' => $product->updated_at?->toISOString(),
                'suggest' => [
                    'input' => [$this->sanitizeString($product->sku ?? '')]
                ]
            ];
        }
    }

    /**
     * Получить статистику индекса
     */
    public function getIndexStats(): array
    {
        return $this->elasticsearch->getIndexStats($this->indexName);
    }

    /**
     * Обновить маппинг индекса
     */
    public function updateMapping(): bool
    {
        $mapping = config('elasticsearch.indices.products.mappings');
        return $this->elasticsearch->updateMapping($this->indexName, $mapping);
    }

    /**
     * Проверить существование индекса
     */
    public function indexExists(): bool
    {
        return $this->elasticsearch->indexExists($this->indexName);
    }

    /**
     * Обновить индекс (refresh)
     */
    public function refreshIndex(): bool
    {
        return $this->elasticsearch->refreshIndex($this->indexName);
    }

    /**
     * Очистить и подготовить строку для индексации
     */
    private function sanitizeString(?string $value): string
    {
        if (empty($value)) {
            return '';
        }

        // Удаляем управляющие символы и лишние пробелы
        $value = preg_replace('/[\x00-\x1F\x7F]/', '', $value);
        $value = preg_replace('/\s+/', ' ', $value);
        $value = trim($value);

        // Ограничиваем длину строки (Elasticsearch имеет лимиты)
        if (strlen($value) > 32766) {
            $value = substr($value, 0, 32766);
        }

        return $value;
    }

    /**
     * Загрузить все необходимые связи для товара (только критически важные)
     */
    private function loadProductRelations(Product $product): void
    {
        $relationsToLoad = [];

        // Загружаем только самые необходимые связи для производительности
        if (!$product->relationLoaded('description')) {
            $relationsToLoad[] = 'description';
        }
        if (!$product->relationLoaded('manufacturer')) {
            $relationsToLoad[] = 'manufacturer';
        }
        if (!$product->relationLoaded('series')) {
            $relationsToLoad[] = 'series';
        }
        if (!$product->relationLoaded('categories')) {
            $relationsToLoad[] = 'categories';
        }
        if (!$product->relationLoaded('attributeValues')) {
            $relationsToLoad[] = 'attributeValues.attribute';
        }

        if (!empty($relationsToLoad)) {
            $product->load($relationsToLoad);
        }
    }

    /**
     * Подготовить данные о изображениях
     */
    private function prepareImages(Product $product): array
    {
        if (!$product->relationLoaded('images')) {
            return [];
        }

        // Проверяем, что images является коллекцией и не пуста
        $images = $product->images;
        if (is_array($images)) {
            return empty($images) ? [] : collect($images)->map(function ($image) {
                return [
                    'id' => $image->id ?? null,
                    'filename' => $this->sanitizeString($image->filename ?? ''),
                    'path' => $this->sanitizeString($image->path ?? ''),
                    'alt' => $this->sanitizeString($image->alt ?? ''),
                    'sort_order' => (int)($image->sort_order ?? 0),
                    'is_main' => (bool)($image->is_main ?? false),
                ];
            })->toArray();
        }

        if ($images->isEmpty()) {
            return [];
        }

        return $images->map(function ($image) {
            return [
                'id' => $image->id,
                'filename' => $this->sanitizeString($image->filename ?? ''),
                'path' => $this->sanitizeString($image->path ?? ''),
                'alt' => $this->sanitizeString($image->alt ?? ''),
                'sort_order' => (int)($image->sort_order ?? 0),
                'is_main' => (bool)($image->is_main ?? false),
            ];
        })->toArray();
    }

    /**
     * Подготовить основное изображение
     */
    private function prepareMainImage(Product $product): ?array
    {
        // Проверяем поле main_image
        if (!empty($product->main_image)) {
            return [
                'filename' => $this->sanitizeString($product->main_image),
                'path' => '/storage/products/' . $this->sanitizeString($product->main_image),
                'alt' => $this->sanitizeString($product->name ?? '')
            ];
        }

        // Ищем среди связанных изображений
        if ($product->relationLoaded('images')) {
            $images = $product->images;
            
            // Проверяем тип данных
            if (is_array($images)) {
                if (!empty($images)) {
                    $mainImage = collect($images)->firstWhere('is_main', true) ?? collect($images)->first();
                    if ($mainImage) {
                        return [
                            'filename' => $this->sanitizeString($mainImage->filename ?? ''),
                            'path' => $this->sanitizeString($mainImage->path ?? ''),
                            'alt' => $this->sanitizeString($mainImage->alt ?? $product->name ?? '')
                        ];
                    }
                }
            } elseif ($images->isNotEmpty()) {
                $mainImage = $images->firstWhere('is_main', true) ?? $images->first();
                if ($mainImage) {
                    return [
                        'filename' => $this->sanitizeString($mainImage->filename ?? ''),
                        'path' => $this->sanitizeString($mainImage->path ?? ''),
                        'alt' => $this->sanitizeString($mainImage->alt ?? $product->name ?? '')
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Подготовить данные о файлах
     */
    private function prepareFiles(Product $product): array
    {
        if (!$product->relationLoaded('files')) {
            return [];
        }

        $files = $product->files;
        if (is_array($files)) {
            return empty($files) ? [] : collect($files)->map(function ($file) {
                return [
                    'id' => $file->id ?? null,
                    'filename' => $this->sanitizeString($file->filename ?? ''),
                    'original_name' => $this->sanitizeString($file->original_name ?? ''),
                    'file_type' => $this->sanitizeString($file->file_type ?? ''),
                    'file_size' => (int)($file->file_size ?? 0),
                    'description' => $this->sanitizeString($file->description ?? ''),
                    'sort_order' => (int)($file->sort_order ?? 0),
                ];
            })->toArray();
        }

        if ($files->isEmpty()) {
            return [];
        }

        return $files->map(function ($file) {
            return [
                'id' => $file->id,
                'filename' => $this->sanitizeString($file->filename ?? ''),
                'original_name' => $this->sanitizeString($file->original_name ?? ''),
                'file_type' => $this->sanitizeString($file->file_type ?? ''),
                'file_size' => (int)($file->file_size ?? 0),
                'description' => $this->sanitizeString($file->description ?? ''),
                'sort_order' => (int)($file->sort_order ?? 0),
            ];
        })->toArray();
    }

    /**
     * Подготовить данные об аналогах
     */
    private function prepareAnalogs(Product $product): array
    {
        if (!$product->relationLoaded('analogs')) {
            return [];
        }

        $analogs = $product->analogs;
        if (is_array($analogs)) {
            return empty($analogs) ? [] : collect($analogs)->map(function ($analog) {
                return [
                    'id' => $analog->id ?? null,
                    'sku' => $this->sanitizeString($analog->sku ?? ''),
                    'name' => $this->sanitizeString($analog->name ?? ''),
                    'price' => (float)($analog->price ?? 0),
                    'manufacturer' => $this->sanitizeString($analog->manufacturer?->name ?? ''),
                    'quantity' => (int)($analog->quantity ?? 0),
                ];
            })->toArray();
        }

        if ($analogs->isEmpty()) {
            return [];
        }

        return $analogs->map(function ($analog) {
            return [
                'id' => $analog->id,
                'sku' => $this->sanitizeString($analog->sku ?? ''),
                'name' => $this->sanitizeString($analog->name ?? ''),
                'price' => (float)($analog->price ?? 0),
                'manufacturer' => $this->sanitizeString($analog->manufacturer?->name ?? ''),
                'quantity' => (int)($analog->quantity ?? 0),
            ];
        })->toArray();
    }

    /**
     * Подготовить данные об аксессуарах
     */
    private function prepareAccessories(Product $product): array
    {
        try {
            $accessoriesGrouped = $product->getAccessoriesGroupedAttribute();
            if (empty($accessoriesGrouped)) {
                return [];
            }

            $result = [];
            foreach ($accessoriesGrouped as $groupId => $group) {
                $products = [];
                foreach ($group['products'] as $accessoryProduct) {
                    // Проверяем, является ли $accessoryProduct массивом или объектом
                    if (is_array($accessoryProduct)) {
                        $products[] = [
                            'id' => $accessoryProduct['id'] ?? null,
                            'sku' => $this->sanitizeString($accessoryProduct['sku'] ?? ''),
                            'name' => $this->sanitizeString($accessoryProduct['name'] ?? ''),
                            'price' => (float)($accessoryProduct['price'] ?? 0),
                            'manufacturer' => $this->sanitizeString($accessoryProduct['manufacturer']['name'] ?? ''),
                        ];
                    } else {
                        $products[] = [
                            'id' => $accessoryProduct->id ?? null,
                            'sku' => $this->sanitizeString($accessoryProduct->sku ?? ''),
                            'name' => $this->sanitizeString($accessoryProduct->name ?? ''),
                            'price' => (float)($accessoryProduct->price ?? 0),
                            'manufacturer' => $this->sanitizeString($accessoryProduct->manufacturer?->name ?? ''),
                        ];
                    }
                }

                $result[] = [
                    'group_id' => $groupId,
                    'group_name' => $this->sanitizeString($group['name'] ?? ''),
                    'products' => $products,
                ];
            }

            return $result;
        } catch (\Exception $e) {
            Log::warning("Failed to prepare accessories for product {$product->id}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Определить ценовой диапазон
     */
    private function getPriceRange(float $price): string
    {
        if ($price == 0) return 'free';
        if ($price < 1000) return 'under_1k';
        if ($price < 5000) return '1k_5k';
        if ($price < 10000) return '5k_10k';
        if ($price < 50000) return '10k_50k';
        if ($price < 100000) return '50k_100k';
        return 'over_100k';
    }

    /**
     * Вычислить скор популярности
     */
    private function calculatePopularityScore(Product $product): float
    {
        $viewsWeight = 0.3;
        $salesWeight = 0.7;
        $featuredBonus = 0.2;

        $score = ($product->views_count ?? 0) * $viewsWeight +
                ($product->sales_count ?? 0) * $salesWeight;

        if ($product->is_featured) {
            $score += $featuredBonus * $score;
        }

        return round($score, 2);
    }

    /**
     * Вычислить буст для поиска
     */
    private function calculateSearchBoost(Product $product): float
    {
        $baseBoost = 1.0;

        // Буст для рекомендуемых товаров
        if ($product->is_featured) {
            $baseBoost += 0.5;
        }

        // Буст для товаров в наличии
        if (($product->quantity ?? 0) > 0) {
            $baseBoost += 0.3;
        }

        // Буст на основе популярности
        $popularityBoost = min(($product->views_count ?? 0) / 1000, 0.5);
        $baseBoost += $popularityBoost;

        return round($baseBoost, 2);
    }

    /**
     * Сгенерировать поисковые теги
     */
    private function generateSearchTags(Product $product, array $document): string
    {
        $tags = [];

        // Добавляем ключевые слова из названия
        if (!empty($document['name'])) {
            $nameWords = explode(' ', strtolower($document['name']));
            $tags = array_merge($tags, array_filter($nameWords, fn($word) => strlen($word) > 2));
        }

        // Добавляем производителя
        if (!empty($document['manufacturer'])) {
            $tags[] = strtolower($document['manufacturer']);
        }

        // Добавляем категории
        if (!empty($document['categories'])) {
            foreach ($document['categories'] as $category) {
                if (!empty($category['name'])) {
                    $tags[] = strtolower($category['name']);
                }
            }
        }

        // Добавляем атрибуты
        if (!empty($document['attributes'])) {
            foreach ($document['attributes'] as $attr) {
                if (!empty($attr['value'])) {
                    $tags[] = strtolower($attr['value']);
                }
            }
        }

        return implode(' ', array_unique(array_filter($tags)));
    }
}

