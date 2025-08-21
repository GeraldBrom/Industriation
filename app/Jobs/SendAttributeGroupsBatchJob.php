<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Jobs\RabbitMQ\ProcessAttributeGroupJob;
use App\Models\ProductAttributeGroup;
use Exception;

class SendAttributeGroupsBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $attributeGroupsData;
    protected string $eventType;

    public function __construct(array $attributeGroupsData, string $eventType = 'created')
    {
        $this->attributeGroupsData = $attributeGroupsData;
        $this->eventType = $eventType;
    }

    public function handle(): void
    {
        $processed = 0;
        $errors = 0;
        $totalGroups = count($this->attributeGroupsData);

        Log::info('Processing attribute groups batch', [
            'total_groups' => $totalGroups,
            'event_type' => $this->eventType
        ]);

        try {
            foreach ($this->attributeGroupsData as $groupData) {
                try {
                    // Используем ProcessAttributeGroupJob для обработки каждой группы
                    $groupJob = new ProcessAttributeGroupJob($groupData, $this->eventType, false, false);
                    $groupJob->handle();
                    $processed++;

                    if ($processed % 50 === 0) {
                        Log::info("Batch progress: {$processed}/{$totalGroups} attribute groups processed");
                    }

                } catch (Exception $e) {
                    $errors++;
                    Log::error('Batch attribute group processing error', [
                        'group_data' => $groupData,
                        'error' => $e->getMessage(),
                        'stack_trace' => $e->getTraceAsString()
                    ]);
                }
            }

            Log::info('Attribute groups batch processing completed', [
                'total' => $totalGroups,
                'processed' => $processed,
                'errors' => $errors,
                'event_type' => $this->eventType,
                'success_rate' => $totalGroups > 0 ? round(($processed / $totalGroups) * 100, 2) . '%' : '0%'
            ]);

        } catch (Exception $e) {
            Log::error('Attribute groups batch job critical error', [
                'total_groups' => $totalGroups,
                'processed' => $processed,
                'errors' => $errors,
                'error' => $e->getMessage(),
                'stack_trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
}
