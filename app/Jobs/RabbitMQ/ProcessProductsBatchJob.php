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

class ProcessProductsBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $products;

    protected string $eventType;

    protected bool $quiet;

    protected bool $summaryOnly;

    protected PageCacheService $pageCacheService;

    public function __construct(array $products, string $eventType, bool $quiet = false, bool $summaryOnly = false)
    {
        $this->products = $products;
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
            foreach ($this->products as $productData) {
                try {
                    $productJob = new ProcessProductJob($productData, $this->eventType, $this->quiet, $this->summaryOnly);
                    $productJob->handle();
                    $processed++;
                } catch (Exception $e) {
                    $errors++;
                    Log::error('Batch product processing error', [
                        'product_data' => $productData,
                        'event_type' => $this->eventType,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if (! $this->quiet) {
                Log::info('Products batch processed', [
                    'total' => count($this->products),
                    'processed' => $processed,
                    'errors' => $errors,
                    'event_type' => $this->eventType,
                ]);
            }

            // Очищаем кэш страниц после обработки батча продуктов
            $this->pageCacheService->clearByTags(['products', 'catalog']);

        } catch (Exception $e) {
            Log::error('Products batch job error', [
                'total_products' => count($this->products),
                'processed' => $processed,
                'errors' => $errors,
                'event_type' => $this->eventType,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
