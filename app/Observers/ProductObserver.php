<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Product;
use App\Services\ProductIndexer;
use Illuminate\Support\Facades\Log;

class ProductObserver
{
    private ProductIndexer $productIndexer;

    public function __construct(ProductIndexer $productIndexer)
    {
        $this->productIndexer = $productIndexer;
    }

    /**
     * Handle the Product "created" event.
     */
    public function created(Product $product): void
    {
        if ($product->is_active) {
            $this->indexProduct($product, 'created');
        }
    }

    /**
     * Handle the Product "updated" event.
     */
    public function updated(Product $product): void
    {
        if ($product->is_active) {
            $this->indexProduct($product, 'updated');
        } else {
            // Если товар стал неактивным, удаляем его из индекса
            $this->deleteFromIndex($product, 'deactivated');
        }
    }

    /**
     * Handle the Product "deleted" event.
     */
    public function deleted(Product $product): void
    {
        $this->deleteFromIndex($product, 'deleted');
    }

    /**
     * Handle the Product "restored" event.
     */
    public function restored(Product $product): void
    {
        if ($product->is_active) {
            $this->indexProduct($product, 'restored');
        }
    }

    /**
     * Handle the Product "force deleted" event.
     */
    public function forceDeleted(Product $product): void
    {
        $this->deleteFromIndex($product, 'force_deleted');
    }

    /**
     * Индексировать товар в Elasticsearch
     */
    private function indexProduct(Product $product, string $action): void
    {
        try {
            // Проверяем существование индекса
            if (!$this->productIndexer->indexExists()) {
                Log::warning("Elasticsearch index does not exist, skipping product indexing for product ID: {$product->id}");
                return;
            }

            // Загружаем связанные данные
            $product->load(['description', 'manufacturer', 'categories', 'attributeValues.attribute']);

            if ($this->productIndexer->indexProduct($product)) {
                Log::info("Product {$action} and indexed successfully", [
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                    'action' => $action
                ]);
            } else {
                Log::error("Failed to index product after {$action}", [
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                    'action' => $action
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Exception occurred while indexing product after {$action}", [
                'product_id' => $product->id,
                'sku' => $product->sku,
                'action' => $action,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Удалить товар из индекса Elasticsearch
     */
    private function deleteFromIndex(Product $product, string $action): void
    {
        try {
            // Проверяем существование индекса
            if (!$this->productIndexer->indexExists()) {
                Log::warning("Elasticsearch index does not exist, skipping product deletion for product ID: {$product->id}");
                return;
            }

            if ($this->productIndexer->deleteProduct($product->id)) {
                Log::info("Product {$action} and removed from index successfully", [
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                    'action' => $action
                ]);
            } else {
                Log::error("Failed to remove product from index after {$action}", [
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                    'action' => $action
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Exception occurred while removing product from index after {$action}", [
                'product_id' => $product->id,
                'sku' => $product->sku,
                'action' => $action,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
}

