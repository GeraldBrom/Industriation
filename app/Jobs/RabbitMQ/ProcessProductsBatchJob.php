<?php

namespace App\Jobs\RabbitMQ;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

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

    public function handle(): void
    {
        $processed = 0;
        $errors = 0;

        try {
            foreach ($this->products as $productData) {
                try {
                    $productJob = new ProcessProductJobImproved($productData, $this->eventType, $this->quiet, $this->summaryOnly);
                    $productJob->handle();
                    $processed++;
                } catch (Exception $e) {
                    $errors++;
                    Log::error('Batch product processing error', [
                        'product_data' => $productData,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            if (!$this->quiet) {
                Log::info('Products batch processed', [
                    'total' => count($this->products),
                    'processed' => $processed,
                    'errors' => $errors,
                    'event_type' => $this->eventType
                ]);
            }

        } catch (Exception $e) {
            Log::error('Products batch job error', [
                'total_products' => count($this->products),
                'processed' => $processed,
                'errors' => $errors,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}