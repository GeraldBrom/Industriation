<?php

namespace App\Jobs\RabbitMQ;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\ProductAttribute;
use Exception;

class ProcessAttributeJob implements ShouldQueue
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
                Log::warning('Invalid attribute event data', [
                    'event_type' => $this->eventType,
                    'data' => $this->eventData
                ]);
                return;
            }

            switch ($this->eventType) {
                case 'created':
                    $this->handleAttributeCreated();
                    break;
                case 'updated':
                    $this->handleAttributeUpdated();
                    break;
                case 'deleted':
                    $this->handleAttributeDeleted();
                    break;
                default:
                    Log::warning('Unknown attribute event type', [
                        'event_type' => $this->eventType,
                        'data' => $this->eventData
                    ]);
            }

        } catch (Exception $e) {
            Log::error('Attribute job processing error', [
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

    protected function handleAttributeCreated(): void
    {
        $attributeId = $this->eventData['id'];
        
        $existingAttribute = ProductAttribute::find($attributeId);
        if ($existingAttribute) {
            if (!$this->quiet) {
                Log::info("Attribute already exists, updating instead", ['id' => $attributeId]);
            }
            $this->handleAttributeUpdated();
            return;
        }

        $attribute = new ProductAttribute();
        $this->fillAttributeData($attribute);
        $attribute->save();

        if (!$this->quiet && !$this->summaryOnly) {
            Log::info("Attribute created", [
                'id' => $attribute->id,
                'name' => $attribute->name
            ]);
        }
    }

    protected function handleAttributeUpdated(): void
    {
        $attributeId = $this->eventData['id'];
        
        $attribute = ProductAttribute::find($attributeId);
        if (!$attribute) {
            if (!$this->quiet) {
                Log::info("Attribute not found, creating new one", ['id' => $attributeId]);
            }
            $this->handleAttributeCreated();
            return;
        }

        $this->fillAttributeData($attribute);
        $attribute->save();

        if (!$this->quiet && !$this->summaryOnly) {
            Log::info("Attribute updated", [
                'id' => $attribute->id,
                'name' => $attribute->name
            ]);
        }
    }

    protected function handleAttributeDeleted(): void
    {
        $attributeId = $this->eventData['id'];
        
        $attribute = ProductAttribute::find($attributeId);
        if (!$attribute) {
            if (!$this->quiet) {
                Log::info("Attribute not found for deletion", ['id' => $attributeId]);
            }
            return;
        }

        $attribute->delete();

        if (!$this->quiet && !$this->summaryOnly) {
            Log::info("Attribute deleted", [
                'id' => $attributeId,
                'name' => $attribute->name
            ]);
        }
    }

    protected function fillAttributeData(ProductAttribute $attribute): void
    {
        $attribute->id = $this->eventData['id'];
        $attribute->name = $this->eventData['name'];
        
        if (isset($this->eventData['slug'])) {
            $attribute->slug = $this->eventData['slug'];
        }
        
        if (isset($this->eventData['type'])) {
            $attribute->type = $this->eventData['type'];
        }
        
        if (isset($this->eventData['description'])) {
            $attribute->description = $this->eventData['description'];
        }
        
        if (isset($this->eventData['product_attribute_group_id'])) {
            $attribute->product_attribute_group_id = $this->eventData['product_attribute_group_id'];
        }
        
        if (isset($this->eventData['sort_order'])) {
            $attribute->sort_order = $this->eventData['sort_order'];
        }
        
        if (isset($this->eventData['is_required'])) {
            $attribute->is_required = $this->eventData['is_required'];
        }
        
        if (isset($this->eventData['is_filterable'])) {
            $attribute->is_filterable = $this->eventData['is_filterable'];
        }
        
        if (isset($this->eventData['is_searchable'])) {
            $attribute->is_searchable = $this->eventData['is_searchable'];
        }
        
        if (isset($this->eventData['is_comparable'])) {
            $attribute->is_comparable = $this->eventData['is_comparable'];
        }
        
        if (isset($this->eventData['is_visible_on_front'])) {
            $attribute->is_visible_on_front = $this->eventData['is_visible_on_front'];
        }
        
        if (isset($this->eventData['default_value'])) {
            $attribute->default_value = $this->eventData['default_value'];
        }
        
        if (isset($this->eventData['validation_rules'])) {
            $attribute->validation_rules = is_array($this->eventData['validation_rules']) 
                ? json_encode($this->eventData['validation_rules'])
                : $this->eventData['validation_rules'];
        }
        
        if (isset($this->eventData['options'])) {
            $attribute->options = is_array($this->eventData['options']) 
                ? json_encode($this->eventData['options'])
                : $this->eventData['options'];
        }
        
        if (isset($this->eventData['created_at'])) {
            $attribute->created_at = $this->eventData['created_at'];
        }
        
        if (isset($this->eventData['updated_at'])) {
            $attribute->updated_at = $this->eventData['updated_at'];
        }
    }
}