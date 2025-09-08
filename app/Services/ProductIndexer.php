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
     * Индексировать товары массово
     */
    public function bulkIndexProducts(Collection $products): bool
    {
        $documents = [];
        $errors = 0;
        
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

        if (empty($documents)) {
            Log::warning("No documents to index in batch");
            return false;
        }

        $result = $this->elasticsearch->bulkIndex($this->indexName, $documents);
        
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
            ->with(['description', 'manufacturer', 'categories', 'attributeValues.attribute'])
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
            if (!$product->relationLoaded('description')) {
                $product->load('description');
            }
            if (!$product->relationLoaded('manufacturer')) {
                $product->load('manufacturer');
            }
            if (!$product->relationLoaded('categories')) {
                $product->load('categories');
            }
            if (!$product->relationLoaded('attributeValues')) {
                $product->load('attributeValues.attribute');
            }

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
}

