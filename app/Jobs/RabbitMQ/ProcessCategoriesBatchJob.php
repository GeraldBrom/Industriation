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

class ProcessCategoriesBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected array $categories;

    protected string $eventType;

    protected bool $quiet;

    protected bool $summaryOnly;

    protected PageCacheService $pageCacheService;

    public function __construct(array $categories, string $eventType, bool $quiet = false, bool $summaryOnly = false)
    {
        $this->categories = $categories;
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
            foreach ($this->categories as $categoryData) {
                try {
                    $categoryJob = new ProcessCategoryJob($categoryData, $this->eventType, $this->quiet, $this->summaryOnly);
                    $categoryJob->handle();
                    $processed++;
                } catch (Exception $e) {
                    $errors++;
                    Log::error('Batch category processing error', [
                        'category_data' => $categoryData,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if (! $this->quiet) {
                Log::info('Categories batch processed', [
                    'total' => count($this->categories),
                    'processed' => $processed,
                    'errors' => $errors,
                    'event_type' => $this->eventType,
                ]);
            }

            // Очищаем кэш страниц после обработки батча категорий
            $this->pageCacheService->clearByTags(['categories', 'catalog']);

        } catch (Exception $e) {
            Log::error('Categories batch job error', [
                'total_categories' => count($this->categories),
                'processed' => $processed,
                'errors' => $errors,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
