<?php

namespace App\Infrastructure\Queue\Jobs\RabbitMQ;

use App\Domain\Products\Application\Services\ProductSyncService;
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

    public function __construct(array $products, string $eventType, bool $quiet = false, bool $summaryOnly = false)
    {
        $this->products = $products;
        $this->eventType = $eventType;
        $this->quiet = $quiet;
        $this->summaryOnly = $summaryOnly;
    }

    public function handle(ProductSyncService $productSyncService): void
    {
        try {
            if (! $this->quiet) {
                Log::info('Starting products batch processing', [
                    'total' => count($this->products),
                    'event_type' => $this->eventType,
                ]);
            }

            $result = $productSyncService->syncMultipleProducts(
                $this->products,
                $this->eventType,
                $this->quiet
            );

            if (! $this->quiet) {
                Log::info('Products batch processed', [
                    'total' => $result['total'],
                    'success' => $result['success'],
                    'errors' => $result['errors'],
                    'event_type' => $this->eventType,
                ]);
            }

        } catch (Exception $e) {
            Log::error('Products batch job error', [
                'total_products' => count($this->products),
                'event_type' => $this->eventType,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function failed(Exception $exception): void
    {
        Log::error('Products batch job failed', [
            'products_count' => count($this->products),
            'event_type' => $this->eventType,
            'error' => $exception->getMessage(),
        ]);
    }
}
