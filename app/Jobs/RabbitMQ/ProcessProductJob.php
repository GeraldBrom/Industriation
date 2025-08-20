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
               isset($this->eventData['name']);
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
        $product->id = $this->eventData['id'];
        $product->name = $this->eventData['name'];
        
        if (isset($this->eventData['sku'])) {
            $product->sku = $this->eventData['sku'];
        }
        
        if (isset($this->eventData['slug'])) {
            $product->slug = $this->eventData['slug'];
        }
        
        if (isset($this->eventData['description'])) {
            $product->description = $this->eventData['description'];
        }
        
        if (isset($this->eventData['short_description'])) {
            $product->short_description = $this->eventData['short_description'];
        }
        
        if (isset($this->eventData['price'])) {
            $product->price = $this->eventData['price'];
        }
        
        if (isset($this->eventData['special_price'])) {
            $product->special_price = $this->eventData['special_price'];
        }
        
        if (isset($this->eventData['category_id'])) {
            $product->category_id = $this->eventData['category_id'];
        }
        
        if (isset($this->eventData['manufacturer_id'])) {
            $product->manufacturer_id = $this->eventData['manufacturer_id'];
        }
        
        if (isset($this->eventData['is_active'])) {
            $product->is_active = $this->eventData['is_active'];
        }
        
        if (isset($this->eventData['status'])) {
            $product->status = $this->eventData['status'];
        }
        
        if (isset($this->eventData['weight'])) {
            $product->weight = $this->eventData['weight'];
        }
        
        if (isset($this->eventData['stock_quantity'])) {
            $product->stock_quantity = $this->eventData['stock_quantity'];
        }
        
        if (isset($this->eventData['manage_stock'])) {
            $product->manage_stock = $this->eventData['manage_stock'];
        }
        
        if (isset($this->eventData['meta_title'])) {
            $product->meta_title = $this->eventData['meta_title'];
        }
        
        if (isset($this->eventData['meta_description'])) {
            $product->meta_description = $this->eventData['meta_description'];
        }
        
        if (isset($this->eventData['meta_keywords'])) {
            $product->meta_keywords = $this->eventData['meta_keywords'];
        }
        
        if (isset($this->eventData['created_at'])) {
            $product->created_at = $this->eventData['created_at'];
        }
        
        if (isset($this->eventData['updated_at'])) {
            $product->updated_at = $this->eventData['updated_at'];
        }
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
                ProductAttributeValue::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'product_attribute_id' => $attributeData['attribute_id']
                    ],
                    [
                        'value' => $attributeData['value'],
                        'text_value' => $attributeData['text_value'] ?? null,
                        'number_value' => $attributeData['number_value'] ?? null,
                        'date_value' => $attributeData['date_value'] ?? null,
                        'boolean_value' => $attributeData['boolean_value'] ?? null,
                        'json_value' => isset($attributeData['json_value']) ? 
                            (is_array($attributeData['json_value']) ? json_encode($attributeData['json_value']) : $attributeData['json_value']) : 
                            null,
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
}