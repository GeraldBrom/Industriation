<?php

namespace App\Jobs\RabbitMQ;

use App\Models\ProductAttribute;
use App\Services\PageCacheService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAttributeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $eventData;

    protected string $eventType;

    protected bool $quiet;

    protected bool $summaryOnly;

    protected PageCacheService $pageCacheService;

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
        try {
            if (! $this->validateEventData()) {
                Log::warning('Invalid attribute event data', [
                    'event_type' => $this->eventType,
                    'data' => $this->eventData,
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
                        'data' => $this->eventData,
                    ]);
            }

        } catch (Exception $e) {
            Log::error('Attribute job processing error', [
                'event_type' => $this->eventType,
                'event_data' => $this->eventData,
                'error' => $e->getMessage(),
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
            if (! $this->quiet) {
                Log::info('Attribute already exists, updating instead', ['id' => $attributeId]);
            }
            $this->handleAttributeUpdated();

            return;
        }

        $attribute = new ProductAttribute;
        $this->fillAttributeData($attribute);
        $attribute->save();

        if (! $this->quiet && ! $this->summaryOnly) {
            Log::info('Attribute created', [
                'id' => $attribute->id,
                'name' => $attribute->name,
            ]);
        }

        // Очищаем кэш страниц связанных с фильтрами
        $this->pageCacheService->clearByTags(['filters', 'catalog']);
    }

    protected function handleAttributeUpdated(): void
    {
        $attributeId = $this->eventData['id'];

        $attribute = ProductAttribute::find($attributeId);
        if (! $attribute) {
            if (! $this->quiet) {
                Log::info('Attribute not found, creating new one', ['id' => $attributeId]);
            }
            $this->handleAttributeCreated();

            return;
        }

        $this->fillAttributeData($attribute);
        $attribute->save();

        if (! $this->quiet && ! $this->summaryOnly) {
            Log::info('Attribute updated', [
                'id' => $attribute->id,
                'name' => $attribute->name,
            ]);
        }

        // Очищаем кэш страниц связанных с фильтрами
        $this->pageCacheService->clearByTags(['filters', 'catalog']);
    }

    protected function handleAttributeDeleted(): void
    {
        $attributeId = $this->eventData['id'];

        $attribute = ProductAttribute::find($attributeId);
        if (! $attribute) {
            if (! $this->quiet) {
                Log::info('Attribute not found for deletion', ['id' => $attributeId]);
            }

            return;
        }

        $attribute->delete();

        if (! $this->quiet && ! $this->summaryOnly) {
            Log::info('Attribute deleted', [
                'id' => $attributeId,
                'name' => $attribute->name,
            ]);
        }

        // Очищаем кэш страниц связанных с фильтрами
        $this->pageCacheService->clearByTags(['filters', 'catalog']);
    }

    protected function fillAttributeData(ProductAttribute $attribute): void
    {
        $attribute->id = $this->eventData['id'];
        $attribute->name = $this->eventData['name'];

        if (isset($this->eventData['group_id'])) {
            $attribute->group_id = $this->eventData['group_id'];
        }

        if (isset($this->eventData['display_name'])) {
            $attribute->display_name = $this->eventData['display_name'];
        }

        if (isset($this->eventData['alias'])) {
            $attribute->alias = $this->eventData['alias'];
        }

        if (isset($this->eventData['type'])) {
            $attribute->type = $this->eventData['type'];
        }

        if (isset($this->eventData['description'])) {
            $attribute->description = $this->eventData['description'];
        }

        if (isset($this->eventData['unit'])) {
            $attribute->unit = $this->eventData['unit'];
        }

        if (isset($this->eventData['options'])) {
            $attribute->options = is_array($this->eventData['options'])
                ? $this->eventData['options']
                : json_decode($this->eventData['options'], true);
        }

        if (isset($this->eventData['is_required'])) {
            $attribute->is_required = $this->eventData['is_required'];
        }

        if (isset($this->eventData['is_filterable'])) {
            $attribute->is_filterable = $this->eventData['is_filterable'];
        }

        if (isset($this->eventData['is_range'])) {
            $attribute->is_range = $this->eventData['is_range'];
        }

        if (isset($this->eventData['order_index'])) {
            $attribute->order_index = $this->eventData['order_index'];
        }

        if (isset($this->eventData['priority'])) {
            $attribute->priority = $this->eventData['priority'];
        }

        if (isset($this->eventData['annotations'])) {
            $attribute->annotations = is_array($this->eventData['annotations'])
                ? $this->eventData['annotations']
                : json_decode($this->eventData['annotations'], true);
        }

        if (isset($this->eventData['is_active'])) {
            $attribute->is_active = $this->eventData['is_active'];
        }

        if (isset($this->eventData['metric_id'])) {
            $attribute->metric_id = $this->eventData['metric_id'];
        }

        if (isset($this->eventData['value_class'])) {
            $attribute->value_class = $this->eventData['value_class'];
        }

        if (isset($this->eventData['created_at'])) {
            $attribute->created_at = $this->eventData['created_at'];
        }

        if (isset($this->eventData['updated_at'])) {
            $attribute->updated_at = $this->eventData['updated_at'];
        }
    }
}
