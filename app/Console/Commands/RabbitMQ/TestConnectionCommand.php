<?php

namespace App\Console\Commands\RabbitMQ;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Exception;

class TestConnectionCommand extends Command
{
    protected $signature = 'rabbitmq:test-connection 
                           {--connection=rabbitmq : Подключение к очереди}
                           {--detailed : Показать детальную информацию о подключении}
                           {--send-test : Отправить тестовое сообщение}
                           {--queue=test : Название очереди для тестового сообщения}';

    protected $description = 'Тестирование подключения к RabbitMQ и отправка тестового сообщения (industriation-back)';

    protected array $testQueues = [
        'attribute.created',
        'attribute-group.created',
        'category.created',
        'product.created',
    ];

    public function handle()
    {
        $connection = $this->option('connection');
        $detailed = $this->option('detailed');
        $sendTest = $this->option('send-test');
        $testQueue = $this->option('queue');

        $this->info('🔌 Тестирование подключения к RabbitMQ (industriation-back)...');
        $this->info('═══════════════════════════════════════════════════════════════');

        // 1. Базовое тестирование подключения
        $connectionResult = $this->testBasicConnection($connection);
        
        if (!$connectionResult['success']) {
            $this->error('❌ Подключение к RabbitMQ недоступно');
            $this->error("   Ошибка: {$connectionResult['error']}");
            return 1;
        }

        $this->info('✅ Базовое подключение к RabbitMQ успешно');

        // 2. Детальная информация о подключении
        if ($detailed) {
            $this->displayDetailedInfo($connection);
        }

        // 3. Тестирование очередей
        $queueResults = $this->testQueues($connection);
        $this->displayQueueResults($queueResults);

        // 4. Отправка тестового сообщения
        if ($sendTest) {
            $testResult = $this->sendTestMessage($connection, $testQueue);
            $this->displayTestMessageResult($testResult, $testQueue);
        }

        // 5. Итоговая оценка
        $this->displayFinalAssessment($connectionResult, $queueResults);

        return 0;
    }

    protected function testBasicConnection(string $connection): array
    {
        try {
            $startTime = microtime(true);
            
            // Пытаемся получить размер тестовой очереди
            $size = Queue::connection($connection)->size('test');
            
            $endTime = microtime(true);
            $responseTime = round(($endTime - $startTime) * 1000, 2);

            return [
                'success' => true,
                'response_time_ms' => $responseTime,
                'test_queue_size' => $size,
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'error_code' => $e->getCode(),
            ];
        }
    }

    protected function displayDetailedInfo(string $connection): void
    {
        $this->info('');
        $this->info('🔍 Детальная информация о подключении:');

        // Конфигурация подключения
        $config = config("queue.connections.{$connection}");
        
        if ($config) {
            $this->info("   📋 Конфигурация подключения '{$connection}':");
            $this->info("      Driver: {$config['driver']}");
            $this->info("      Host: {$config['hosts'][0]['host']}:{$config['hosts'][0]['port']}");
            $this->info("      Virtual Host: {$config['hosts'][0]['vhost']}");
            $this->info("      User: {$config['hosts'][0]['user']}");
            $this->info("      Exchange: {$config['exchange']['name']} (type: {$config['exchange']['type']})");
        } else {
            $this->warn("   ⚠️  Конфигурация для подключения '{$connection}' не найдена");
        }

        // Системная информация
        $this->info('   🖥️  Системная информация:');
        $this->info("      PHP версия: " . PHP_VERSION);
        $this->info("      Laravel версия: " . app()->version());
        $this->info("      Время сервера: " . now()->toDateTimeString());
        $this->info("      Timezone: " . config('app.timezone'));
        $this->info("      Environment: " . app()->environment());

        // Информация о расширениях PHP
        $extensions = ['sockets', 'bcmath', 'mbstring'];
        $this->info('   🔧 PHP расширения:');
        foreach ($extensions as $ext) {
            $status = extension_loaded($ext) ? '✅' : '❌';
            $this->info("      {$ext}: {$status}");
        }
    }

    protected function testQueues(string $connection): array
    {
        $this->info('');
        $this->info('📋 Тестирование доступности очередей:');

        $results = [];
        
        foreach ($this->testQueues as $queueName) {
            try {
                $startTime = microtime(true);
                $size = Queue::connection($connection)->size($queueName);
                $endTime = microtime(true);
                
                $responseTime = round(($endTime - $startTime) * 1000, 2);
                
                $results[$queueName] = [
                    'success' => true,
                    'size' => $size,
                    'response_time_ms' => $responseTime,
                ];

            } catch (Exception $e) {
                $results[$queueName] = [
                    'success' => false,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    protected function displayQueueResults(array $queueResults): void
    {
        foreach ($queueResults as $queueName => $result) {
            if ($result['success']) {
                $icon = $result['size'] > 0 ? '🔄' : '😴';
                $this->info("   {$icon} {$queueName}: {$result['size']} заданий ({$result['response_time_ms']}ms)");
            } else {
                $this->error("   ❌ {$queueName}: {$result['error']}");
            }
        }
    }

    protected function sendTestMessage(string $connection, string $testQueue): array
    {
        $this->info('');
        $this->info("📤 Отправка тестового сообщения в очередь '{$testQueue}'...");

        try {
            $testData = [
                'test' => true,
                'message' => 'Test message from industriation-back',
                'timestamp' => now()->toISOString(),
                'sender' => 'rabbitmq:test-connection',
                'random_id' => uniqid('test_', true),
            ];

            $startTime = microtime(true);
            
            // Отправляем тестовое сообщение
            Queue::connection($connection)->push('TestJob', $testData, $testQueue);
            
            $endTime = microtime(true);
            $sendTime = round(($endTime - $startTime) * 1000, 2);

            // Проверяем, что сообщение попало в очередь
            sleep(1); // Небольшая задержка для обработки
            $queueSize = Queue::connection($connection)->size($testQueue);

            return [
                'success' => true,
                'send_time_ms' => $sendTime,
                'queue_size_after' => $queueSize,
                'test_data' => $testData,
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'error_code' => $e->getCode(),
            ];
        }
    }

    protected function displayTestMessageResult(array $testResult, string $testQueue): void
    {
        if ($testResult['success']) {
            $this->info("   ✅ Тестовое сообщение отправлено успешно");
            $this->info("      Время отправки: {$testResult['send_time_ms']}ms");
            $this->info("      Размер очереди после отправки: {$testResult['queue_size_after']}");
            $this->info("      ID сообщения: {$testResult['test_data']['random_id']}");
            
            // Предлагаем очистить тестовое сообщение
            if ($this->confirm("Удалить тестовое сообщение из очереди '{$testQueue}'?", true)) {
                $this->cleanupTestMessage($testQueue);
            }
        } else {
            $this->error("   ❌ Ошибка отправки тестового сообщения:");
            $this->error("      {$testResult['error']}");
        }
    }

    protected function cleanupTestMessage(string $testQueue): void
    {
        try {
            $connection = $this->option('connection');
            
            // Пытаемся получить и удалить тестовое сообщение
            $job = Queue::connection($connection)->pop($testQueue);
            
            if ($job) {
                $job->delete();
                $this->info("   🗑️  Тестовое сообщение удалено из очереди");
            } else {
                $this->info("   ℹ️  Тестовое сообщение уже обработано или отсутствует");
            }

        } catch (Exception $e) {
            $this->warn("   ⚠️  Не удалось очистить тестовое сообщение: {$e->getMessage()}");
        }
    }

    protected function displayFinalAssessment(array $connectionResult, array $queueResults): void
    {
        $this->info('');
        $this->info('📊 Итоговая оценка подключения:');

        // Статистика подключения
        if ($connectionResult['success']) {
            $this->info("   ✅ Подключение: исправно (отклик: {$connectionResult['response_time_ms']}ms)");
        } else {
            $this->error("   ❌ Подключение: неисправно");
        }

        // Статистика очередей
        $successfulQueues = array_filter($queueResults, fn($result) => $result['success']);
        $totalQueues = count($queueResults);
        $successCount = count($successfulQueues);
        
        $queueStatus = $successCount === $totalQueues ? '✅' : '⚠️';
        $this->info("   {$queueStatus} Очереди: {$successCount}/{$totalQueues} доступны");

        // Общая оценка
        $overallStatus = $connectionResult['success'] && $successCount === $totalQueues;
        $statusIcon = $overallStatus ? '✅' : '❌';
        $statusText = $overallStatus ? 'Отлично' : 'Требует внимания';
        
        $this->info("   {$statusIcon} Общая оценка: {$statusText}");

        // Рекомендации
        if (!$overallStatus) {
            $this->info('');
            $this->warn('💡 Рекомендации:');
            
            if (!$connectionResult['success']) {
                $this->warn('   - Проверьте настройки подключения к RabbitMQ');
                $this->warn('   - Убедитесь, что RabbitMQ сервер запущен');
                $this->warn('   - Проверьте сетевые настройки и фаерволл');
            }
            
            if ($successCount < $totalQueues) {
                $this->warn('   - Проверьте права доступа к очередям');
                $this->warn('   - Убедитесь, что все необходимые очереди созданы');
            }
        }

        $this->info('');
        $this->info('⏰ Тестирование завершено: ' . now()->format('Y-m-d H:i:s'));
    }
}
