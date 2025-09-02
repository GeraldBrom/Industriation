<?php

namespace App\Jobs;

use App\Jobs\RabbitMQ\ProcessProductAttributeValuesBatchJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job-обертка для приема батчей значений атрибутов продуктов от CMS Public
 */
class SendProductAttributeValuesBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300;
    public $tries = 3;

    protected array $productAttributesData;
    protected string $eventType;

    /**
     * Create a new job instance.
     *
     * @param array $productAttributesData Данные значений атрибутов продуктов
     * @param string $eventType Тип события (created/updated)
     */
    public function __construct(array $productAttributesData, string $eventType = 'updated')
    {
        $this->productAttributesData = $productAttributesData;
        $this->eventType = $eventType;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        try {
            Log::info('Получены значения атрибутов продуктов от CMS Public', [
                'products_count' => count($this->productAttributesData),
                'event_type' => $this->eventType,
            ]);

            // Делегируем обработку специализированному Job'у
            $processJob = new ProcessProductAttributeValuesBatchJob(
                $this->productAttributesData,
                $this->eventType,
                false // quiet = false для логирования
            );

            $processJob->handle();

            Log::info('Значения атрибутов продуктов обработаны успешно', [
                'products_count' => count($this->productAttributesData),
                'event_type' => $this->eventType,
            ]);

        } catch (\Exception $e) {
            Log::error('Ошибка при обработке значений атрибутов продуктов от CMS Public', [
                'products_count' => count($this->productAttributesData),
                'event_type' => $this->eventType,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     *
     * @param \Throwable $exception
     * @return void
     */
    public function failed(\Throwable $exception)
    {
        Log::error('SendProductAttributeValuesBatchJob failed в industriation-back', [
            'products_count' => count($this->productAttributesData),
            'event_type' => $this->eventType,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}
