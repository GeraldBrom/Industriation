<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Jobs\RabbitMQ\ProcessAttributeJob;
use App\Models\ProductAttribute;
use Exception;

class SendAttributesBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $attributesData;
    protected string $eventType;

    public function __construct(array $attributesData, string $eventType = 'created')
    {
        $this->attributesData = $attributesData;
        $this->eventType = $eventType;
    }

    public function handle(): void
    {
        $processed = 0;
        $errors = 0;
        $totalAttributes = count($this->attributesData);

        Log::info('Processing attributes batch', [
            'total_attributes' => $totalAttributes,
            'event_type' => $this->eventType
        ]);

        try {
            foreach ($this->attributesData as $attributeData) {
                try {
                    // Используем ProcessAttributeJob для обработки каждого атрибута
                    $attributeJob = new ProcessAttributeJob($attributeData, $this->eventType, false, false);
                    $attributeJob->handle();
                    $processed++;

                    if ($processed % 50 === 0) {
                        Log::info("Batch progress: {$processed}/{$totalAttributes} attributes processed");
                    }

                } catch (Exception $e) {
                    $errors++;
                    Log::error('Batch attribute processing error', [
                        'attribute_data' => $attributeData,
                        'error' => $e->getMessage(),
                        'stack_trace' => $e->getTraceAsString()
                    ]);
                }
            }

            Log::info('Attributes batch processing completed', [
                'total' => $totalAttributes,
                'processed' => $processed,
                'errors' => $errors,
                'event_type' => $this->eventType,
                'success_rate' => $totalAttributes > 0 ? round(($processed / $totalAttributes) * 100, 2) . '%' : '0%'
            ]);

        } catch (Exception $e) {
            Log::error('Attributes batch job critical error', [
                'total_attributes' => $totalAttributes,
                'processed' => $processed,
                'errors' => $errors,
                'error' => $e->getMessage(),
                'stack_trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
}
