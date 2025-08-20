<?php

namespace App\Console\Commands\RabbitMQ;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use App\Jobs\RabbitMQ\ProcessCategoryJob;
use Exception;

class ConsumeCategoryEventsCommand extends Command
{
    protected $signature = 'rabbitmq:consume-category-events 
                           {--timeout=0 : Таймаут в секундах}
                           {--connection=rabbitmq : Подключение к очереди}
                           {--memory=512 : Лимит памяти в МБ}
                           {--sleep=1 : Время сна при отсутствии заданий}
                           {--batch-size=5 : Размер пакета для обработки}
                           {--max-jobs=0 : Максимальное количество заданий для обработки}
                           {--silent : Отключить детальное логирование}
                           {--summary : Показывать только итоговую статистику}';

    protected $description = 'Consumer для обработки событий категорий из RabbitMQ (industriation-back)';

    protected array $categoryQueues = [
        'category.created',
        'category.updated',
        'category.created.batch',
        'category.updated.batch',
        'category.deleted',
    ];

    public function handle()
    {
        $connection = $this->option('connection');
        $timeout = (int) $this->option('timeout');
        $memory = (int) $this->option('memory');
        $sleep = (int) $this->option('sleep');
        $batchSize = (int) $this->option('batch-size');
        $maxJobs = (int) $this->option('max-jobs');
        $quiet = $this->option('silent');
        $summaryOnly = $this->option('summary');

        if (!$quiet) {
            $this->info("🏷️  Запуск consumer'а для событий категорий (industriation-back)...");
            $this->info("📡 Подключение: {$connection}");
            $this->info("📋 Очереди: " . implode(', ', $this->categoryQueues));
            $this->info("⚡ Размер пакета: {$batchSize}");
            $this->info("⏱️  Время сна: {$sleep} сек");
        }

        try {
            // Проверяем доступность подключения
            if (!$this->checkConnection($connection)) {
                $this->warn("⚠️  Предупреждение: подключение '{$connection}' может быть недоступно, но продолжаем работу");
            }

            if (!$quiet) {
                $this->info('🎯 Ожидание событий категорий...');
            }

            $startTime = time();
            $processedJobs = 0;
            $currentQueueIndex = 0;
            $stats = array_fill_keys($this->categoryQueues, 0);
            $emptyRounds = 0;

            while (true) {
                try {
                    // Проверяем лимиты
                    if ($timeout > 0 && (time() - $startTime) >= $timeout) {
                        if (!$quiet) {
                            $this->info('⏰ Достигнут таймаут, завершение работы');
                        }
                        break;
                    }

                    if ($memory > 0 && $this->getMemoryUsage() >= $memory) {
                        if (!$quiet) {
                            $this->info('💾 Достигнут лимит памяти, завершение работы');
                        }
                        break;
                    }

                    if ($maxJobs > 0 && $processedJobs >= $maxJobs) {
                        if (!$quiet) {
                            $this->info("📊 Достигнуто максимальное количество заданий ({$maxJobs})");
                        }
                        break;
                    }

                    // Пакетная обработка заданий
                    $batchProcessed = 0;
                    $foundJobs = false;

                    for ($i = 0; $i < $batchSize; $i++) {
                        // Работаем с очередями по кругу (round-robin)
                        $currentQueue = $this->categoryQueues[$currentQueueIndex];
                        $currentQueueIndex = ($currentQueueIndex + 1) % count($this->categoryQueues);

                        // Обрабатываем задания из текущей очереди
                        $job = Queue::connection($connection)->pop($currentQueue);

                        if ($job) {
                            $this->processJob($job, $currentQueue, $quiet, $summaryOnly);
                            $batchProcessed++;
                            $stats[$currentQueue]++;
                            $foundJobs = true;
                        }
                    }

                    $processedJobs += $batchProcessed;

                    if ($foundJobs) {
                        $emptyRounds = 0;
                        // Показываем статистику каждые 50 заданий или в обычном режиме
                        if (!$summaryOnly && ($processedJobs % 50 === 0 || !$quiet)) {
                            $this->info("✅ Обработано: {$processedJobs} категорий");
                        }
                    } else {
                        $emptyRounds++;
                        // Увеличиваем время сна при отсутствии заданий
                        $sleepTime = min($sleep * ($emptyRounds > 3 ? 2 : 1), 5);
                        if ($sleepTime > 0) {
                            sleep($sleepTime);
                        }
                    }

                    // Очищаем память каждые 200 заданий
                    if ($processedJobs % 200 === 0 && $processedJobs > 0) {
                        gc_collect_cycles();
                    }

                } catch (Exception $e) {
                    $this->error("❌ Ошибка при обработке: " . $e->getMessage());
                    Log::error('Category consumer error', [
                        'error' => $e->getMessage(),
                        'processed_jobs' => $processedJobs
                    ]);
                    sleep(2);
                }
            }

            $this->displayFinalStats($stats, $processedJobs, $startTime);
            $this->info('🏁 Consumer завершил работу');

        } catch (Exception $e) {
            $this->error("❌ Критическая ошибка: " . $e->getMessage());
            Log::error('Category consumer critical error', [
                'error' => $e->getMessage(),
                'processed_jobs' => $processedJobs ?? 0
            ]);
            return 1;
        }

        return 0;
    }

    /**
     * Обрабатывает задание из очереди
     */
    protected function processJob($job, string $queueName, bool $quiet, bool $summaryOnly): void
    {
        try {
            $payload = json_decode($job->getRawBody(), true);
            
            if (!$payload) {
                $job->delete();
                return;
            }

            // Проверяем, это Laravel Job или старое raw событие
            if (isset($payload['job']) && isset($payload['data'])) {
                // Это Laravel Job из нового формата
                $this->processLaravelJob($payload, $quiet, $summaryOnly);
            } elseif (isset($payload['data'])) {
                // Это старое raw событие
                $this->processRawEvent($payload, $queueName, $quiet, $summaryOnly);
            } else {
                Log::warning('Unknown payload format', ['payload' => $payload]);
            }
            
            // Удаляем задание из очереди
            $job->delete();

        } catch (Exception $e) {
            Log::error('Category job processing error', [
                'queue' => $queueName,
                'error' => $e->getMessage()
            ]);
            
            // Удаляем проблемное задание
            $job->delete();
        }
    }

    /**
     * Обрабатывает Laravel Job (новый формат)
     */
    protected function processLaravelJob(array $payload, bool $quiet, bool $summaryOnly): void
    {
        $jobClass = $payload['job'];
        $jobData = $payload['data'];

        // Проверяем, что это наш Job для категорий
        if ($jobClass === 'App\\Jobs\\SendCategoriesBatchJob') {
            $categoriesData = $jobData['categoriesData'] ?? [];
            $eventType = $jobData['eventType'] ?? 'created';

            if (!empty($categoriesData)) {
                // Используем существующий обработчик для батчей
                $this->processBatchJob(['categories' => $categoriesData], $eventType, $quiet, $summaryOnly);
            }
        } else {
            Log::warning('Unknown Laravel job class', ['job_class' => $jobClass]);
        }
    }

    /**
     * Обрабатывает старые raw события (обратная совместимость)
     */
    protected function processRawEvent(array $payload, string $queueName, bool $quiet, bool $summaryOnly): void
    {
        // Извлекаем данные события
        $eventData = $payload['data'];
        $eventType = $this->extractEventType($queueName, $payload);
        
        // Проверяем, является ли это пакетным событием
        if (str_contains($queueName, '.batch')) {
            $this->processBatchJob($eventData, $eventType, $quiet, $summaryOnly);
        } else {
            // Создаем и запускаем задание для одной категории
            $categoryJob = new ProcessCategoryJob($eventData, $eventType, $quiet, $summaryOnly);
            $categoryJob->handle();
        }
    }

    /**
     * Обрабатывает пакетное задание
     */
    protected function processBatchJob(array $eventData, string $eventType, bool $quiet, bool $summaryOnly): void
    {
        if (!isset($eventData['categories']) || !is_array($eventData['categories'])) {
            Log::warning('Invalid batch event data structure');
            return;
        }

        $categories = $eventData['categories'];
        
        if (config('app.debug')) {
            Log::info('Processing batch job', [
                'categories_count' => count($categories),
                'event_type' => $eventType
            ]);
        }

        // Создаем и запускаем пакетное задание
        $batchJob = new \App\Jobs\RabbitMQ\ProcessCategoriesBatchJob($categories, $eventType, $quiet, $summaryOnly);
        $batchJob->handle();
    }

    /**
     * Извлекает тип события из названия очереди или payload
     */
    protected function extractEventType(string $queueName, array $payload): string
    {
        // Сначала пробуем извлечь из payload
        if (isset($payload['event_type'])) {
            $eventType = $payload['event_type'];
            
            // Убираем префикс "category." если есть, но сохраняем ".batch"
            if (strpos($eventType, 'category.') === 0) {
                $type = substr($eventType, 9); // Убираем "category."
                
                // Поддержка батчевых событий: "created.batch" → "created"
                if (substr($type, -6) === '.batch') {
                    return substr($type, 0, -6); // Убираем ".batch"
                }
                
                return $type;
            }
            
            return $eventType;
        }

        // Затем из названия очереди
        if (str_contains($queueName, 'created')) {
            return 'created';
        }

        if (str_contains($queueName, 'updated')) {
            return 'updated';
        }

        if (str_contains($queueName, 'deleted')) {
            return 'deleted';
        }

        return 'unknown';
    }

    /**
     * Проверяет доступность подключения
     */
    protected function checkConnection(string $connection): bool
    {
        try {
            Queue::connection($connection)->size('test');
            return true;
        } catch (Exception $e) {
            Log::error('Connection check failed', [
                'connection' => $connection,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Получает текущее использование памяти в МБ
     */
    protected function getMemoryUsage(): int
    {
        return (int) (memory_get_usage(true) / 1024 / 1024);
    }

    /**
     * Отображает финальную статистику
     */
    protected function displayFinalStats(array $stats, int $totalJobs, int $startTime): void
    {
        $runtime = time() - $startTime;
        $this->info("🏁 Финальная статистика:");
        $this->info("   Всего обработано: {$totalJobs} заданий");
        $this->info("   Время работы: {$runtime} сек");
        $this->info("   Скорость: " . ($runtime > 0 ? round($totalJobs / $runtime, 2) : 0) . " заданий/сек");
        
        foreach ($stats as $queue => $count) {
            if ($count > 0) {
                $this->info("   {$queue}: {$count}");
            }
        }
    }
}