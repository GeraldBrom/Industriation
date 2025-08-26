<?php

namespace App\Jobs\RabbitMQ;

use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAttributeGroupsBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $attributeGroups;

    protected string $eventType;

    protected bool $quiet;

    protected bool $summaryOnly;

    public function __construct(array $attributeGroups, string $eventType, bool $quiet = false, bool $summaryOnly = false)
    {
        $this->attributeGroups = $attributeGroups;
        $this->eventType = $eventType;
        $this->quiet = $quiet;
        $this->summaryOnly = $summaryOnly;
    }

    public function handle(): void
    {
        $processed = 0;
        $errors = 0;

        try {
            foreach ($this->attributeGroups as $groupData) {
                try {
                    $groupJob = new ProcessAttributeGroupJob($groupData, $this->eventType, $this->quiet, $this->summaryOnly);
                    $groupJob->handle();
                    $processed++;
                } catch (Exception $e) {
                    $errors++;
                    Log::error('Batch attribute group processing error', [
                        'group_data' => $groupData,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if (! $this->quiet) {
                Log::info('Attribute groups batch processed', [
                    'total' => count($this->attributeGroups),
                    'processed' => $processed,
                    'errors' => $errors,
                    'event_type' => $this->eventType,
                ]);
            }

        } catch (Exception $e) {
            Log::error('Attribute groups batch job error', [
                'total_groups' => count($this->attributeGroups),
                'processed' => $processed,
                'errors' => $errors,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
