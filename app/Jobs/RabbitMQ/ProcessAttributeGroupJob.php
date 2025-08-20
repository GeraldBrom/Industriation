<?php

namespace App\Jobs\RabbitMQ;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\ProductAttributeGroup;
use Exception;

class ProcessAttributeGroupJob implements ShouldQueue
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
                Log::warning('Invalid attribute group event data', [
                    'event_type' => $this->eventType,
                    'data' => $this->eventData
                ]);
                return;
            }

            switch ($this->eventType) {
                case 'created':
                    $this->handleAttributeGroupCreated();
                    break;
                case 'updated':
                    $this->handleAttributeGroupUpdated();
                    break;
                case 'deleted':
                    $this->handleAttributeGroupDeleted();
                    break;
                default:
                    Log::warning('Unknown attribute group event type', [
                        'event_type' => $this->eventType,
                        'data' => $this->eventData
                    ]);
            }

        } catch (Exception $e) {
            Log::error('Attribute group job processing error', [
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

    protected function handleAttributeGroupCreated(): void
    {
        $groupId = $this->eventData['id'];
        
        $existingGroup = ProductAttributeGroup::find($groupId);
        if ($existingGroup) {
            if (!$this->quiet) {
                Log::info("Attribute group already exists, updating instead", ['id' => $groupId]);
            }
            $this->handleAttributeGroupUpdated();
            return;
        }

        $group = new ProductAttributeGroup();
        $this->fillAttributeGroupData($group);
        $group->save();

        if (!$this->quiet && !$this->summaryOnly) {
            Log::info("Attribute group created", [
                'id' => $group->id,
                'name' => $group->name
            ]);
        }
    }

    protected function handleAttributeGroupUpdated(): void
    {
        $groupId = $this->eventData['id'];
        
        $group = ProductAttributeGroup::find($groupId);
        if (!$group) {
            if (!$this->quiet) {
                Log::info("Attribute group not found, creating new one", ['id' => $groupId]);
            }
            $this->handleAttributeGroupCreated();
            return;
        }

        $this->fillAttributeGroupData($group);
        $group->save();

        if (!$this->quiet && !$this->summaryOnly) {
            Log::info("Attribute group updated", [
                'id' => $group->id,
                'name' => $group->name
            ]);
        }
    }

    protected function handleAttributeGroupDeleted(): void
    {
        $groupId = $this->eventData['id'];
        
        $group = ProductAttributeGroup::find($groupId);
        if (!$group) {
            if (!$this->quiet) {
                Log::info("Attribute group not found for deletion", ['id' => $groupId]);
            }
            return;
        }

        $group->delete();

        if (!$this->quiet && !$this->summaryOnly) {
            Log::info("Attribute group deleted", [
                'id' => $groupId,
                'name' => $group->name
            ]);
        }
    }

    protected function fillAttributeGroupData(ProductAttributeGroup $group): void
    {
        $group->id = $this->eventData['id'];
        $group->name = $this->eventData['name'];
        
        if (isset($this->eventData['description'])) {
            $group->description = $this->eventData['description'];
        }
        
        if (isset($this->eventData['sort_order'])) {
            $group->sort_order = $this->eventData['sort_order'];
        }
        
        if (isset($this->eventData['is_active'])) {
            $group->is_active = $this->eventData['is_active'];
        }
        
        if (isset($this->eventData['slug'])) {
            $group->slug = $this->eventData['slug'];
        }
        
        if (isset($this->eventData['is_filterable'])) {
            $group->is_filterable = $this->eventData['is_filterable'];
        }
        
        if (isset($this->eventData['created_at'])) {
            $group->created_at = $this->eventData['created_at'];
        }
        
        if (isset($this->eventData['updated_at'])) {
            $group->updated_at = $this->eventData['updated_at'];
        }
    }
}