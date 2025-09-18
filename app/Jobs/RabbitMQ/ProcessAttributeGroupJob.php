<?php

namespace App\Jobs\RabbitMQ;

use App\Models\ProductAttributeGroup;
use App\Services\PageCacheService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAttributeGroupJob implements ShouldQueue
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
        if (! $this->quiet) {
            Log::info('🚀 Начинаем обработку события группы атрибутов', [
                'event_type' => $this->eventType,
                'event_data' => $this->eventData,
            ]);
        }

        try {
            if (! $this->validateEventData()) {
                Log::warning('Invalid attribute group event data', [
                    'event_type' => $this->eventType,
                    'data' => $this->eventData,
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
                        'data' => $this->eventData,
                    ]);
            }

        } catch (Exception $e) {
            Log::error('Attribute group job processing error', [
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

    protected function handleAttributeGroupCreated(): void
    {
        $groupId = $this->eventData['id'];

        if (! $this->quiet) {
            Log::info('💡 Попытка создания группы атрибутов', [
                'group_id' => $groupId,
                'event_data' => $this->eventData,
            ]);
        }

        $existingGroup = ProductAttributeGroup::find($groupId);
        if ($existingGroup) {
            if (! $this->quiet) {
                Log::info('⚠️ Группа атрибутов уже существует, обновляем', ['id' => $groupId]);
            }
            $this->handleAttributeGroupUpdated();

            return;
        }

        $group = new ProductAttributeGroup;
        $this->fillAttributeGroupData($group);

        if (! $this->quiet) {
            Log::info('💾 Сохраняем группу атрибутов в БД', [
                'group_data_before_save' => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'category_id' => $group->category_id ?? null,
                ],
            ]);
        }

        $group->save();

        if (! $this->quiet && ! $this->summaryOnly) {
            Log::info('✅ Группа атрибутов успешно создана', [
                'id' => $group->id,
                'name' => $group->name,
                'created_at' => $group->created_at,
            ]);
        }

        // Очищаем кэш страниц связанных с фильтрами
        $this->pageCacheService->clearByTags(['filters', 'catalog']);
    }

    protected function handleAttributeGroupUpdated(): void
    {
        $groupId = $this->eventData['id'];

        if (! $this->quiet) {
            Log::info('🔄 Попытка обновления группы атрибутов', [
                'group_id' => $groupId,
                'event_data' => $this->eventData,
            ]);
        }

        $group = ProductAttributeGroup::find($groupId);
        if (! $group) {
            if (! $this->quiet) {
                Log::info('⚠️ Группа атрибутов не найдена для обновления, создаем новую', ['id' => $groupId]);
            }
            $this->handleAttributeGroupCreated();

            return;
        }

        $oldData = $group->toArray();
        $this->fillAttributeGroupData($group);
        $group->save();

        if (! $this->quiet && ! $this->summaryOnly) {
            Log::info('✅ Группа атрибутов обновлена', [
                'id' => $group->id,
                'name' => $group->name,
                'old_data' => $oldData,
                'updated_at' => $group->updated_at,
            ]);
        }

        // Очищаем кэш страниц связанных с фильтрами
        $this->pageCacheService->clearByTags(['filters', 'catalog']);
    }

    protected function handleAttributeGroupDeleted(): void
    {
        $groupId = $this->eventData['id'];

        $group = ProductAttributeGroup::find($groupId);
        if (! $group) {
            if (! $this->quiet) {
                Log::info('Attribute group not found for deletion', ['id' => $groupId]);
            }

            return;
        }

        $group->delete();

        if (! $this->quiet && ! $this->summaryOnly) {
            Log::info('Attribute group deleted', [
                'id' => $groupId,
                'name' => $group->name,
            ]);
        }

        // Очищаем кэш страниц связанных с фильтрами
        $this->pageCacheService->clearByTags(['filters', 'catalog']);
    }

    protected function fillAttributeGroupData(ProductAttributeGroup $group): void
    {
        $group->id = $this->eventData['id'];
        $group->name = $this->eventData['name'];

        if (isset($this->eventData['category_id'])) {
            $group->category_id = $this->eventData['category_id'];
        }

        if (isset($this->eventData['description'])) {
            $group->description = $this->eventData['description'];
        }

        if (isset($this->eventData['order_index'])) {
            $group->order_index = $this->eventData['order_index'];
        }

        if (isset($this->eventData['is_active'])) {
            $group->is_active = $this->eventData['is_active'];
        }

        if (isset($this->eventData['created_at'])) {
            $group->created_at = $this->eventData['created_at'];
        }

        if (isset($this->eventData['updated_at'])) {
            $group->updated_at = $this->eventData['updated_at'];
        }
    }
}
