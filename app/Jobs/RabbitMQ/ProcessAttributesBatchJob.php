<?php

namespace App\Jobs\RabbitMQ;

use App\Services\PageCacheService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAttributesBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $attributes;

    protected string $eventType;

    protected bool $quiet;

    protected bool $summaryOnly;

    protected PageCacheService $pageCacheService;

    public function __construct(array $attributes, string $eventType, bool $quiet = false, bool $summaryOnly = false)
    {
        $this->attributes = $attributes;
        $this->eventType = $eventType;
        $this->quiet = $quiet;
        $this->summaryOnly = $summaryOnly;
        $this->pageCacheService = app(PageCacheService::class);
    }

    public function handle(): void
    {
        $processed = 0;
        $errors = 0;

        try {
            foreach ($this->attributes as $attributeData) {
                try {
                    $attributeJob = new ProcessAttributeJob($attributeData, $this->eventType, $this->quiet, $this->summaryOnly);
                    $attributeJob->handle();
                    $processed++;
                } catch (Exception $e) {
                    $errors++;
                    Log::error('Batch attribute processing error', [
                        'attribute_data' => $attributeData,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if (! $this->quiet) {
                Log::info('Attributes batch processed', [
                    'total' => count($this->attributes),
                    'processed' => $processed,
                    'errors' => $errors,
                    'event_type' => $this->eventType,
                ]);
            }

            // Очищаем кэш страниц после обработки батча атрибутов
            $this->pageCacheService->clearByTags(['filters', 'catalog']);

        } catch (Exception $e) {
            Log::error('Attributes batch job error', [
                'total_attributes' => count($this->attributes),
                'processed' => $processed,
                'errors' => $errors,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
