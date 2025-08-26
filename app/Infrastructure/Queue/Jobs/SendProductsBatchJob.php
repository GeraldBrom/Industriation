<?php

namespace App\Infrastructure\Queue\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Infrastructure\Queue\Jobs\RabbitMQ\ProcessProductsBatchJob;

/**
 * Compatibility class для десериализации SendProductsBatchJob из CMS Public
 * Перенаправляет обработку на ProcessProductsBatchJob
 */
class SendProductsBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300;
    public $tries = 3;
    public $backoff = [30, 60, 120];

    protected array $productsData;
    protected string $eventType;

    public function __construct(array $productsData, string $eventType = 'created')
    {
        $this->productsData = $productsData;
        $this->eventType = $eventType;
    }

    /**
     * Handle the job - перенаправляем на ProcessProductsBatchJob
     */
    public function handle()
    {
        try {
            Log::info('Compatibility layer: Processing SendProductsBatchJob from CMS Public', [
                'products_count' => count($this->productsData),
                'event_type' => $this->eventType
            ]);

            // Перенаправляем на правильный processor
            $processor = new ProcessProductsBatchJob(
                $this->productsData, 
                $this->eventType, 
                false, // quiet
                false  // summaryOnly
            );
            
            $processor->handle();

            Log::info('Compatibility layer: Successfully processed batch via ProcessProductsBatchJob', [
                'products_count' => count($this->productsData)
            ]);

        } catch (\Exception $e) {
            Log::error('Compatibility layer: Error in SendProductsBatchJob', [
                'error' => $e->getMessage(),
                'products_count' => count($this->productsData),
                'event_type' => $this->eventType
            ]);
            throw $e;
        }
    }

    public function failed(\Exception $exception)
    {
        Log::error('Compatibility layer: SendProductsBatchJob failed', [
            'products_count' => count($this->productsData),
            'event_type' => $this->eventType,
            'error' => $exception->getMessage()
        ]);
    }
}