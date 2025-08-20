<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Jobs\RabbitMQ\ProcessCategoryJob;
use App\Models\Category;
use Exception;

class SendCategoriesBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $categoriesData;
    protected string $eventType;

    public function __construct(array $categoriesData, string $eventType = 'created')
    {
        $this->categoriesData = $categoriesData;
        $this->eventType = $eventType;
    }

    public function handle(): void
    {
        $processed = 0;
        $errors = 0;
        $totalCategories = count($this->categoriesData);

        Log::info('Processing categories batch with correct hierarchy', [
            'total_categories' => $totalCategories,
            'event_type' => $this->eventType
        ]);

        try {
            // Обрабатываем категории в правильном иерархическом порядке
            foreach ($this->categoriesData as $categoryData) {
                try {
                    // Формируем данные в формате для ProcessCategoryJob
                    $eventData = ['category' => $categoryData];
                    
                    $categoryJob = new ProcessCategoryJob($eventData, $this->eventType, true, false);
                    $categoryJob->handle();
                    $processed++;

                    Log::debug('Category processed in batch', [
                        'category_id' => $categoryData['category_id'],
                        'name' => $categoryData['name']
                    ]);

                } catch (Exception $e) {
                    $errors++;
                    Log::error('Batch category processing error', [
                        'category_id' => $categoryData['category_id'] ?? 'unknown',
                        'category_name' => $categoryData['name'] ?? 'unknown',
                        'error' => $e->getMessage()
                    ]);
                }
            }

            Log::info('Categories batch completed', [
                'total' => $totalCategories,
                'processed' => $processed,
                'errors' => $errors,
                'event_type' => $this->eventType
            ]);

        } catch (Exception $e) {
            Log::error('Categories batch job critical error', [
                'total_categories' => $totalCategories,
                'processed' => $processed,
                'errors' => $errors,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Получить данные для обработки
     */
    public function getCategoriesData(): array
    {
        return $this->categoriesData;
    }

    /**
     * Получить тип события
     */
    public function getEventType(): string
    {
        return $this->eventType;
    }
}
