<?php

namespace App\Console\Commands\RabbitMQ;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use App\Jobs\RabbitMQ\ProcessProductJob;
use Exception;

class ConsumeProductEventsCommand extends Command
{
    protected $signature = 'rabbitmq:consume-product-events 
                           {--timeout=0 : Таймаут в секундах}
                           {--connection=rabbitmq : Подключение к очереди}
                           {--memory=1024 : Лимит памяти в МБ}
                           {--sleep=2 : Время сна при отсутствии заданий}
                           {--batch-size=10 : Размер пакета для обработки}
                           {--max-jobs=0 : Максимальное количество заданий для обработки}
                           {--silent : Отключить детальное логирование}
                           {--summary : Показывать только итоговую статистику}';

    protected $description = 'Consumer для обработки событий товаров из RabbitMQ (industriation-back)';

    protected array $productQueues = [
        'product.created',
        'product.updated',
        'product.created.batch',
        'product.updated.batch',
        'product.deleted',
        'product.deleted.batch',
        'product.attributes.created.batch',
        'product.attributes.updated.batch',
        'product.import.started',
        'product.import.completed',
        'product.import.failed',
        'product.export.started',
        'product.export.completed',
        'product.export.failed',
        'product.sync.requested',
        'product.sync.progress',
        'product.validation.failed',
        'product.image.processed',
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
            $this->info("📦 Запуск consumer'а для событий товаров (industriation-back)...");
            $this->info("📡 Подключение: {$connection}");
            $this->info("📋 Очереди: " . implode(', ', $this->productQueues));
            $this->info("⚡ Размер пакета: {$batchSize}");
            $this->info("⏱️  Время сна: {$sleep} сек");
            $this->info("💾 Лимит памяти: {$memory} МБ");
        }

        try {
            if (!$this->checkConnection($connection)) {
                $this->warn("⚠️  Предупреждение: подключение '{$connection}' может быть недоступно, но продолжаем работу");
            }

            if (!$quiet) {
                $this->info('🎯 Ожидание событий товаров...');
            }

            $startTime = time();
            $processedJobs = 0;
            $currentQueueIndex = 0;
            $stats = array_fill_keys($this->productQueues, 0);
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
                        $currentQueue = $this->productQueues[$currentQueueIndex];
                        $currentQueueIndex = ($currentQueueIndex + 1) % count($this->productQueues);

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
                        if (!$summaryOnly && ($processedJobs % 25 === 0 || !$quiet)) {
                            $this->info("✅ Обработано: {$processedJobs} товаров");
                        }
                    } else {
                        $emptyRounds++;
                        $sleepTime = min($sleep * ($emptyRounds > 3 ? 2 : 1), 10);
                        if ($sleepTime > 0) {
                            sleep($sleepTime);
                        }
                    }

                    // Очищаем память каждые 100 заданий для товаров
                    if ($processedJobs % 100 === 0 && $processedJobs > 0) {
                        gc_collect_cycles();
                    }

                } catch (Exception $e) {
                    $this->error("❌ Ошибка при обработке: " . $e->getMessage());
                    Log::error('Product consumer error', [
                        'error' => $e->getMessage(),
                        'processed_jobs' => $processedJobs
                    ]);
                    sleep(5); // Увеличенная пауза для товаров
                }
            }

            $this->displayFinalStats($stats, $processedJobs, $startTime);
            $this->info('🏁 Consumer завершил работу');

        } catch (Exception $e) {
            $this->error("❌ Критическая ошибка: " . $e->getMessage());
            Log::error('Product consumer critical error', [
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
                $productJob = new \App\Jobs\RabbitMQ\ProcessProductJob($eventData, $eventType, $quiet, $summaryOnly);
                $productJob->handle();
            }
            
            $job->delete();

        } catch (Exception $e) {
            Log::error('Product job processing error', [
                'queue' => $queueName,
                'error' => $e->getMessage()
            ]);
            
            $job->delete();
        }
    }

    protected function processBatchJob(array $eventData, string $eventType, bool $quiet, bool $summaryOnly): void
    {
        if (!isset($eventData['products']) || !is_array($eventData['products'])) {
            Log::warning('Invalid batch event data structure for products');
            return;
        }

        $products = $eventData['products'];
        
        // Проверяем и валидируем атрибуты в данных
        $validationResult = $this->validateBatchAttributes($eventData, $eventType);
        $hasAttributes = $validationResult['has_attributes'];
        $totalAttributes = $validationResult['total_attributes'];
        $validationErrors = $validationResult['validation_errors'];
        
        if (!empty($validationErrors) && !$quiet) {
            Log::warning('Batch attributes validation warnings', [
                'event_type' => $eventType,
                'errors_count' => count($validationErrors),
                'sample_errors' => array_slice($validationErrors, 0, 5)
            ]);
        }
        
        if (config('app.debug')) {
            Log::info('Processing products batch job', [
                'products_count' => count($products),
                'event_type' => $eventType,
                'has_attributes' => $hasAttributes,
                'total_attributes' => $totalAttributes,
                'validation_errors' => count($validationErrors)
            ]);
        }

        if (!$quiet && $hasAttributes) {
            Log::info('Обрабатываем батч продуктов с атрибутами', [
                'products_count' => count($products),
                'total_attributes' => $totalAttributes,
                'avg_attributes_per_product' => $totalAttributes > 0 ? round($totalAttributes / count($products), 2) : 0,
                'validation_errors' => count($validationErrors)
            ]);
        }

        $batchJob = new \App\Jobs\RabbitMQ\ProcessProductsBatchJob($products, $eventType, $quiet, $summaryOnly);
        $batchJob->handle();
    }

    /**
     * Валидация атрибутов в батче
     */
    protected function validateBatchAttributes(array $eventData, string $eventType): array
    {
        $hasAttributes = false;
        $totalAttributes = $eventData['total_attributes'] ?? 0;
        $validationErrors = [];
        $products = $eventData['products'] ?? [];

        foreach ($products as $productIndex => $product) {
            if (!isset($product['attributes']) || !is_array($product['attributes'])) {
                continue;
            }

            $hasAttributes = true;
            $attributes = $product['attributes'];

            foreach ($attributes as $attributeIndex => $attribute) {
                $attributeValidation = $this->validateSingleAttribute($attribute, $eventType);
                if (!$attributeValidation['is_valid']) {
                    $validationErrors[] = [
                        'product_index' => $productIndex,
                        'product_id' => $product['id'] ?? 'unknown',
                        'attribute_index' => $attributeIndex,
                        'errors' => $attributeValidation['errors']
                    ];
                }
            }
        }

        return [
            'has_attributes' => $hasAttributes,
            'total_attributes' => $totalAttributes,
            'validation_errors' => $validationErrors
        ];
    }

    /**
     * Валидация отдельного атрибута
     */
    protected function validateSingleAttribute(array $attribute, string $eventType): array
    {
        $errors = [];
        
        // Базовая валидация - должен быть хотя бы один идентификатор
        if (!isset($attribute['id']) && !isset($attribute['name']) && !isset($attribute['code'])) {
            $errors[] = 'Missing required identifier (id, name, or code)';
        }

        // Валидация ID
        if (isset($attribute['id']) && !is_numeric($attribute['id'])) {
            $errors[] = 'Invalid attribute ID - must be numeric';
        }

        // Валидация кода
        if (isset($attribute['code']) && (!is_string($attribute['code']) || empty(trim($attribute['code'])))) {
            $errors[] = 'Invalid attribute code - must be non-empty string';
        }

        // Валидация имени
        if (isset($attribute['name']) && (!is_string($attribute['name']) || empty(trim($attribute['name'])))) {
            $errors[] = 'Invalid attribute name - must be non-empty string';
        }

        // Валидация типа атрибута
        if (isset($attribute['type'])) {
            $validTypes = ['text', 'string', 'number', 'numeric', 'boolean', 'select', 'multiselect', 'dropdown', 'checkbox', 'radio'];
            if (!in_array($attribute['type'], $validTypes)) {
                $errors[] = "Invalid attribute type '{$attribute['type']}' - must be one of: " . implode(', ', $validTypes);
            }
        }

        // Валидация типа поля ввода
        if (isset($attribute['input_type'])) {
            $validInputTypes = ['text', 'number', 'select', 'dropdown', 'checkbox', 'radio', 'textarea', 'file', 'date', 'range'];
            if (!in_array($attribute['input_type'], $validInputTypes)) {
                $errors[] = "Invalid input type '{$attribute['input_type']}' - must be one of: " . implode(', ', $validInputTypes);
            }
        }

        // Валидация булевых полей
        $booleanFields = ['is_required', 'is_filterable', 'is_active', 'is_range', 'is_searchable', 'is_comparable'];
        foreach ($booleanFields as $field) {
            if (isset($attribute[$field]) && !is_bool($attribute[$field]) && !in_array($attribute[$field], [0, 1, '0', '1', true, false])) {
                $errors[] = "Invalid {$field} - must be boolean";
            }
        }

        // Валидация числовых полей
        $numericFields = ['order_index', 'priority', 'group_id'];
        foreach ($numericFields as $field) {
            if (isset($attribute[$field]) && !is_numeric($attribute[$field])) {
                $errors[] = "Invalid {$field} - must be numeric";
            }
        }

        // Валидация опций для select/multiselect
        if (isset($attribute['options']) && in_array($attribute['type'] ?? '', ['select', 'multiselect'])) {
            if (!is_array($attribute['options'])) {
                $errors[] = 'Options must be array for select/multiselect attributes';
            } elseif (empty($attribute['options'])) {
                $errors[] = 'Options cannot be empty for select/multiselect attributes';
            }
        }

        // Валидация значения атрибута
        if (isset($attribute['value'])) {
            $valueValidation = $this->validateAttributeValue($attribute['value'], $attribute);
            if (!$valueValidation['is_valid']) {
                $errors = array_merge($errors, $valueValidation['errors']);
            }
        }

        return [
            'is_valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Валидация значения атрибута
     */
    protected function validateAttributeValue($value, array $attribute): array
    {
        $errors = [];
        $type = $attribute['type'] ?? 'string';
        $isRange = $attribute['is_range'] ?? false;

        // Проверка пустого значения
        if ($value === null || $value === '') {
            // Пустые значения допустимы, просто не сохраняются
            return ['is_valid' => true, 'errors' => []];
        }

        // Валидация диапазонных значений
        if ($isRange) {
            if (!is_array($value)) {
                $errors[] = 'Range attribute value must be array with from/to keys';
            } elseif (!isset($value['from']) || !isset($value['to'])) {
                $errors[] = 'Range attribute value must contain both from and to keys';
            } elseif ($type === 'number' || $type === 'numeric') {
                if (!is_numeric($value['from']) || !is_numeric($value['to'])) {
                    $errors[] = 'Numeric range values must be numbers';
                } elseif ((float)$value['from'] > (float)$value['to']) {
                    $errors[] = 'Range from value cannot be greater than to value';
                }
            }
            
            return ['is_valid' => empty($errors), 'errors' => $errors];
        }

        // Валидация по типам
        switch ($type) {
            case 'number':
            case 'numeric':
                if (!is_numeric($value)) {
                    $errors[] = "Numeric attribute value must be a number, got: " . gettype($value);
                }
                break;

            case 'boolean':
                if (!is_bool($value) && !in_array($value, [0, 1, '0', '1', true, false, 'true', 'false'])) {
                    $errors[] = "Boolean attribute value must be boolean, got: " . gettype($value);
                }
                break;

            case 'select':
                if (isset($attribute['options']) && is_array($attribute['options'])) {
                    $optionValues = array_column($attribute['options'], 'value');
                    if (!empty($optionValues) && !in_array($value, $optionValues)) {
                        $errors[] = "Select value '{$value}' not found in allowed options";
                    }
                }
                break;

            case 'multiselect':
                if (!is_array($value)) {
                    $errors[] = "Multiselect attribute value must be array";
                } elseif (isset($attribute['options']) && is_array($attribute['options'])) {
                    $optionValues = array_column($attribute['options'], 'value');
                    if (!empty($optionValues)) {
                        foreach ($value as $selectedValue) {
                            if (!in_array($selectedValue, $optionValues)) {
                                $errors[] = "Multiselect value '{$selectedValue}' not found in allowed options";
                            }
                        }
                    }
                }
                break;

            case 'string':
            case 'text':
            default:
                if (!is_string($value) && !is_numeric($value)) {
                    $errors[] = "String attribute value must be string or numeric, got: " . gettype($value);
                }
                break;
        }

        return ['is_valid' => empty($errors), 'errors' => $errors];
    }

    protected function extractEventType(string $queueName, array $payload): string
    {
        if (isset($payload['event_type'])) {
            return $payload['event_type'];
        }

        // Особые случаи для атрибутов
        if (str_contains($queueName, 'attributes.created')) {
            return 'attributes_created';
        }

        if (str_contains($queueName, 'attributes.updated')) {
            return 'attributes_updated';
        }

        // Обычные события продуктов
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