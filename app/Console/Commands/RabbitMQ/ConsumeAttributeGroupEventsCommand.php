<?php

namespace App\Console\Commands\RabbitMQ;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use App\Jobs\RabbitMQ\ProcessAttributeGroupJob;
use Exception;

class ConsumeAttributeGroupEventsCommand extends Command
{
    protected $signature = 'rabbitmq:consume-attribute-group-events 
                           {--timeout=0 : Таймаут в секундах}
                           {--connection=rabbitmq : Подключение к очереди}
                           {--memory=512 : Лимит памяти в МБ}
                           {--sleep=1 : Время сна при отсутствии заданий}
                           {--batch-size=5 : Размер пакета для обработки}
                           {--max-jobs=0 : Максимальное количество заданий для обработки}
                           {--silent : Отключить детальное логирование}
                           {--summary : Показывать только итоговую статистику}';

    protected $description = 'Consumer для обработки событий групп атрибутов из RabbitMQ (industriation-back)';

    protected array $attributeGroupQueues = [
        'attribute-group.created',
        'attribute-group.updated',
        'attribute-group.created.batch',
        'attribute-group.updated.batch',
        'attribute-group.deleted',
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
            $this->info("📚 Запуск consumer'а для событий групп атрибутов (industriation-back)...");
            $this->info("📡 Подключение: {$connection}");
            $this->info("📋 Очереди: " . implode(', ', $this->attributeGroupQueues));
            $this->info("⚡ Размер пакета: {$batchSize}");
            $this->info("⏱️  Время сна: {$sleep} сек");
        }

        try {
            if (!$this->checkConnection($connection)) {
                $this->warn("⚠️  Предупреждение: подключение '{$connection}' может быть недоступно, но продолжаем работу");
            }

            if (!$quiet) {
                $this->info('🎯 Ожидание событий групп атрибутов...');
            }

            $startTime = time();
            $processedJobs = 0;
            $currentQueueIndex = 0;
            $stats = array_fill_keys($this->attributeGroupQueues, 0);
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
                        $currentQueue = $this->attributeGroupQueues[$currentQueueIndex];
                        $currentQueueIndex = ($currentQueueIndex + 1) % count($this->attributeGroupQueues);

                        if (!$quiet) {
                            Log::info("🔍 Проверяем очередь: {$currentQueue}", [
                                'queue_index' => $currentQueueIndex,
                                'batch_iteration' => $i
                            ]);
                        }

                        $job = Queue::connection($connection)->pop($currentQueue);

                        if ($job) {
                            if (!$quiet) {
                                Log::info("📦 Получено сообщение из очереди: {$currentQueue}", [
                                    'payload_size' => strlen($job->getRawBody()),
                                    'payload_preview' => substr($job->getRawBody(), 0, 200)
                                ]);
                            }
                            $this->processJob($job, $currentQueue, $quiet, $summaryOnly);
                            $batchProcessed++;
                            $stats[$currentQueue]++;
                            $foundJobs = true;
                        }
                    }

                    $processedJobs += $batchProcessed;

                    if ($foundJobs) {
                        $emptyRounds = 0;
                        if (!$summaryOnly && ($processedJobs % 50 === 0 || !$quiet)) {
                            $this->info("✅ Обработано: {$processedJobs} групп атрибутов");
                        }
                    } else {
                        $emptyRounds++;
                        $sleepTime = min($sleep * ($emptyRounds > 3 ? 2 : 1), 5);
                        if ($sleepTime > 0) {
                            sleep($sleepTime);
                        }
                    }

                    if ($processedJobs % 200 === 0 && $processedJobs > 0) {
                        gc_collect_cycles();
                    }

                } catch (Exception $e) {
                    $this->error("❌ Ошибка при обработке: " . $e->getMessage());
                    Log::error('Attribute group consumer error', [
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
            Log::error('Attribute group consumer critical error', [
                'error' => $e->getMessage(),
                'processed_jobs' => $processedJobs ?? 0
            ]);
            return 1;
        }

        return 0;
    }

    protected function processJob($job, string $queueName, bool $quiet, bool $summaryOnly): void
    {
        try {
            $payload = json_decode($job->getRawBody(), true);
            
            if (!$payload || !isset($payload['data'])) {
                $job->delete();
                return;
            }

            $eventData = $payload['data'];
            $eventType = $this->extractEventType($queueName, $payload);
            
            if (str_contains($queueName, '.batch')) {
                $this->processBatchJob($eventData, $eventType, $quiet, $summaryOnly);
            } else {
                $attributeGroupJob = new ProcessAttributeGroupJob($eventData, $eventType, $quiet, $summaryOnly);
                $attributeGroupJob->handle();
            }
            
            $job->delete();

        } catch (Exception $e) {
            Log::error('Attribute group job processing error', [
                'queue' => $queueName,
                'error' => $e->getMessage()
            ]);
            
            $job->delete();
        }
    }

    protected function processBatchJob(array $eventData, string $eventType, bool $quiet, bool $summaryOnly): void
    {
        if (!isset($eventData['attribute_groups']) || !is_array($eventData['attribute_groups'])) {
            Log::warning('Invalid batch event data structure for attribute groups');
            return;
        }

        $attributeGroups = $eventData['attribute_groups'];
        
        if (config('app.debug')) {
            Log::info('Processing attribute groups batch job', [
                'attribute_groups_count' => count($attributeGroups),
                'event_type' => $eventType
            ]);
        }

        $batchJob = new \App\Jobs\RabbitMQ\ProcessAttributeGroupsBatchJob($attributeGroups, $eventType, $quiet, $summaryOnly);
        $batchJob->handle();
    }

    protected function extractEventType(string $queueName, array $payload): string
    {
        if (isset($payload['event_type'])) {
            return $payload['event_type'];
        }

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

    protected function getMemoryUsage(): int
    {
        return (int) (memory_get_usage(true) / 1024 / 1024);
    }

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