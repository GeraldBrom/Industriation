<?php

declare(strict_types=1);

namespace App\Domain\Products\Application\Services;

use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProductSyncService
{
    protected SkuGeneratorService $skuGenerator;

    public function __construct(SkuGeneratorService $skuGenerator)
    {
        $this->skuGenerator = $skuGenerator;
    }
    public function syncProduct(array $productData, string $eventType): array
    {
        return DB::transaction(function () use ($productData, $eventType) {
            switch ($eventType) {
                case 'created':
                    return $this->handleProductCreated($productData);
                case 'updated':
                    return $this->handleProductUpdated($productData);
                case 'deleted':
                    return $this->handleProductDeleted($productData);
                default:
                    throw new \InvalidArgumentException("Unknown event type: {$eventType}");
            }
        });
    }

    public function syncMultipleProducts(array $productsData, string $eventType, bool $quiet = false): array
    {
        $results = [];
        $successCount = 0;
        $errorCount = 0;

        foreach ($productsData as $productData) {
            try {
                $result = $this->syncProduct($productData, $eventType);
                $results[] = $result;
                $successCount++;

                if (! $quiet) {
                    Log::info('Product processed successfully', [
                        'product_id' => $result['id'],
                        'event_type' => $eventType,
                    ]);
                }
            } catch (\Exception $e) {
                $errorCount++;
                $productId = $productData['id'] ?? 'unknown';

                $results[] = [
                    'id' => $productId,
                    'success' => false,
                    'error' => $e->getMessage(),
                ];

                Log::error('Product processing failed', [
                    'product_id' => $productId,
                    'event_type' => $eventType,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'total' => count($productsData),
            'success' => $successCount,
            'errors' => $errorCount,
            'results' => $results,
        ];
    }

    protected function handleProductCreated(array $productData): array
    {
        $productId = $productData['id'];

        $existingProduct = Product::find($productId);
        if ($existingProduct) {
            return $this->handleProductUpdated($productData);
        }

        $product = new Product;
        $this->fillProductData($product, $productData);
        $product->save();

        $this->syncProductImages($product, $productData['images'] ?? []);
        $this->syncProductAttributes($product, $productData['attributes'] ?? []);

        return [
            'id' => $product->id,
            'name' => $product->name,
            'action' => 'created',
            'success' => true,
        ];
    }

    protected function handleProductUpdated(array $productData): array
    {
        $productId = $productData['id'];

        $product = Product::find($productId);
        if (! $product) {
            return $this->handleProductCreated($productData);
        }

        $this->fillProductData($product, $productData);
        $product->save();

        $this->syncProductImages($product, $productData['images'] ?? []);
        $this->syncProductAttributes($product, $productData['attributes'] ?? []);

        return [
            'id' => $product->id,
            'name' => $product->name,
            'action' => 'updated',
            'success' => true,
        ];
    }

    protected function handleProductDeleted(array $productData): array
    {
        $productId = $productData['id'];

        $product = Product::find($productId);
        if (! $product) {
            return [
                'id' => $productId,
                'action' => 'deleted',
                'success' => true,
                'message' => 'Product not found',
            ];
        }

        $productName = $product->name;

        // Удаляем связанные данные
        $this->deleteProductImages($product);
        $this->deleteProductAttributes($product);

        $product->delete();

        return [
            'id' => $productId,
            'name' => $productName,
            'action' => 'deleted',
            'success' => true,
        ];
    }

    protected function fillProductData(Product $product, array $productData): void
    {
        $product->id = $productData['id'];
        $product->name = $productData['name'];

        if (isset($productData['external_product_id'])) {
            $product->external_product_id = $productData['external_product_id'];
        }

        // Безопасная генерация SKU с учетом поля model
        $sku = $this->skuGenerator->generateSafeSku($productData);
        $product->sku = $sku;
        if (isset($productData['sku_org'])) {
            $product->sku_org = $productData['sku_org'];
        } else {
            $product->sku_org = $sku;
        }

        if (isset($productData['description'])) {
            $product->description = $productData['description'];
        }

        if (isset($productData['price'])) {
            $product->price = $productData['price'];
        }

        if (isset($productData['old_price'])) {
            $product->old_price = $productData['old_price'];
        }

        if (isset($productData['status'])) {
            $product->status = $productData['status'];
        }

        if (isset($productData['stock_quantity'])) {
            $product->stock_quantity = $productData['stock_quantity'];
        }

        if (isset($productData['weight'])) {
            $product->weight = $productData['weight'];
        }

        if (isset($productData['dimensions'])) {
            $product->dimensions = is_array($productData['dimensions'])
                ? json_encode($productData['dimensions'])
                : $productData['dimensions'];
        }

        if (isset($productData['brand_id'])) {
            $product->manufacturer_id = $productData['brand_id'];
        }

        if (isset($productData['manufacturer'])) {
            $product->manufacturer = $productData['manufacturer'];
        }

        if (isset($productData['country_of_origin'])) {
            $product->country_of_origin = $productData['country_of_origin'];
        }

        if (isset($productData['warranty_period'])) {
            $product->warranty_period = $productData['warranty_period'];
        }

        if (isset($productData['meta_title'])) {
            $product->meta_title = $productData['meta_title'];
        }

        if (isset($productData['meta_description'])) {
            $product->meta_description = $productData['meta_description'];
        }

        if (isset($productData['meta_keywords'])) {
            $product->meta_keywords = $productData['meta_keywords'];
        }

        if (isset($productData['created_at'])) {
            $product->created_at = $productData['created_at'];
        }

        if (isset($productData['updated_at'])) {
            $product->updated_at = $productData['updated_at'];
        }
    }

    protected function syncProductImages(Product $product, array $imagesData): void
    {
        if (empty($imagesData)) {
            return;
        }

        // Удаляем старые изображения
        $this->deleteProductImages($product);

        foreach ($imagesData as $imageData) {
            if (! isset($imageData['url']) || ! isset($imageData['filename'])) {
                continue;
            }

            $productImage = new ProductImage;
            $productImage->product_id = $product->id;
            $productImage->filename = $imageData['filename'];
            $productImage->original_url = $imageData['url'];
            $productImage->alt_text = $imageData['alt_text'] ?? $product->name;
            $productImage->sort_order = $imageData['sort_order'] ?? 0;
            $productImage->is_main = $imageData['is_main'] ?? false;
            $productImage->save();
        }
    }

    protected function syncProductAttributes(Product $product, array $attributesData): void
    {
        if (empty($attributesData)) {
            return;
        }

        // Удаляем старые атрибуты
        $this->deleteProductAttributes($product);

        foreach ($attributesData as $attributeData) {
            if (! isset($attributeData['attribute_id']) || ! isset($attributeData['value'])) {
                continue;
            }

            $attributeValue = new ProductAttributeValue;
            $attributeValue->product_id = $product->id;
            $attributeValue->attribute_id = $attributeData['attribute_id'];
            $attributeValue->value = $attributeData['value'];

            if (isset($attributeData['value_to'])) {
                $attributeValue->value_to = $attributeData['value_to'];
            }

            if (isset($attributeData['unit'])) {
                $attributeValue->unit = $attributeData['unit'];
            }

            $attributeValue->save();
        }
    }

    protected function deleteProductImages(Product $product): void
    {
        $images = ProductImage::where('product_id', $product->id)->get();

        foreach ($images as $image) {
            // Удаляем файл из storage если он существует
            if ($image->filename && Storage::exists('products/'.$image->filename)) {
                Storage::delete('products/'.$image->filename);
            }
        }

        ProductImage::where('product_id', $product->id)->delete();
    }

    protected function deleteProductAttributes(Product $product): void
    {
        ProductAttributeValue::where('product_id', $product->id)->delete();
    }

    public function getProductSyncStats(int $productId): array
    {
        $product = Product::find($productId);

        if (! $product) {
            return [
                'product_id' => $productId,
                'exists' => false,
            ];
        }

        $imagesCount = ProductImage::where('product_id', $productId)->count();
        $attributesCount = ProductAttributeValue::where('product_id', $productId)->count();

        return [
            'product_id' => $productId,
            'exists' => true,
            'name' => $product->name,
            'sku' => $product->sku,
            'status' => $product->status,
            'images_count' => $imagesCount,
            'attributes_count' => $attributesCount,
            'created_at' => $product->created_at,
            'updated_at' => $product->updated_at,
        ];
    }

}
