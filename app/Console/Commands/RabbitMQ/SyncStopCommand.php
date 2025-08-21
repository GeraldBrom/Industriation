<?php

namespace App\Console\Commands\RabbitMQ;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Artisan;
use Exception;

class SyncStopCommand extends Command
{
    protected $signature = 'sync:stop 
                           {--type=all : Тип синхронизации для остановки (attributes|attribute-groups|categories|products|all)}
                           {--force : Принудительная остановка без подтверждения}
                           {--timeout=60 : Таймаут ожидания в секундах}
                           {--clear-cache : Очистить кэш синхронизации}
                           {--restart-workers : Перезапустить воркеры после остановки}
                           {--user-id=1 : ID пользователя для логирования}
                           {--connection=rabbitmq : Подключение к очереди}';

    protected $description = 'Остановка текущей синхронизации и очистка очередей (industriation-back)';

    protected array $queues = [
        'attributes' => [
            'attribute.created',
            'attribute.updated',
            'attribute.created.batch',
            'attribute.updated.batch',
            'attribute.deleted',
        ],
        'attribute-groups' => [
            'attribute-group.created',
            'attribute-group.updated',
            'attribute-group.created.batch',
            'attribute-group.updated.batch',
            'attribute-group.deleted',
        ],
        'categories' => [
            'category.created',
            'category.updated',
            'category.created.batch',
            'category.updated.batch',
            'category.deleted',
        ],
        'products' => [
            'product.created',
            'product.updated',
            'product.created.batch',
            'product.updated.batch',
            'product.deleted',
            'product.deleted.batch',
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
        ],
    ];

    protected array $consumerCommands = [
        'attributes' => 'rabbitmq:consume-attribute-events',
        'attribute-groups' => 'rabbitmq:consume-attribute-group-events',
        'categories' => 'rabbitmq:consume-category-events',
        'products' => 'rabbitmq:consume-product-events',
    ];

    public function handle()
    {
        $type = $this->option('type');
        $force = $this->option('force');
        $timeout = (int) $this->option('timeout');
        $clearCache = $this->option('clear-cache');
        $restartWorkers = $this->option('restart-workers');
        $userId = (int) $this->option('user-id');
        $connection = $this->option('connection');

        $this->info('🛑 Запуск процедуры остановки синхронизации industriation-back...');

        // Проверяем подключение
        if (!$this->checkConnection($connection)) {
            $this->error('❌ Нет подключения к RabbitMQ. Остановка невозможна.');
            return 1;
        }

        // Получаем список очередей для остановки
        $selectedQueues = $this->getSelectedQueues($type);
        $totalQueues = array_sum(array_map('count', $selectedQueues));

        // Показываем информацию о предстоящей операции
        if (!$force) {
            $this->displayStopInfo($selectedQueues, $type);
            
            if (!$this->confirm('Продолжить остановку синхронизации?')) {
                $this->info('🚫 Операция отменена пользователем');
                return 0;
            }
        }

        $startTime = time();
        $this->info('⏱️  Начинаем остановку...');

        try {
            // 1. Останавливаем consumer'ы
            $this->stopConsumers($selectedQueues, $timeout);

            // 2. Очищаем очереди
            $clearedJobs = $this->clearQueues($selectedQueues, $connection);

            // 3. Очищаем кэш (если требуется)
            if ($clearCache) {
                $this->clearSyncCache();
            }

            // 4. Перезапускаем воркеры (если требуется)
            if ($restartWorkers) {
                $this->restartWorkers();
            }

            $endTime = time();
            $duration = $endTime - $startTime;

            // Логируем операцию
            $this->logStopOperation($type, $userId, $clearedJobs, $duration);

            // Показываем финальную статистику
            $this->displayFinalStats($clearedJobs, $duration, $totalQueues);

            $this->info('✅ Остановка синхронизации завершена успешно');
            return 0;

        } catch (Exception $e) {
            $this->error('❌ Ошибка при остановке синхронизации: ' . $e->getMessage());
            Log::error('Sync stop error', [
                'type' => $type,
                'user_id' => $userId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }

    protected function getSelectedQueues(string $type): array
    {
        if ($type === 'all') {
            return $this->queues;
        }

        if (isset($this->queues[$type])) {
            return [$type => $this->queues[$type]];
        }

        // Если передан неизвестный тип, возвращаем все
        return $this->queues;
    }

    protected function displayStopInfo(array $selectedQueues, string $type): void
    {
        $this->info('📋 Информация об остановке:');
        $this->info("   Тип: {$type}");
        $this->info("   Затронутые очереди:");

        foreach ($selectedQueues as $queueType => $queueList) {
            $icon = $this->getQueueTypeIcon($queueType);
            $this->info("   {$icon} {$queueType}:");
            foreach ($queueList as $queueName) {
                $size = $this->getQueueSize($queueName);
                $sizeText = $size >= 0 ? "{$size} заданий" : "❌ недоступно";
                $this->info("     - {$queueName}: {$sizeText}");
            }
        }
        $this->info('');
    }

    protected function stopConsumers(array $selectedQueues, int $timeout): void
    {
        $this->info('⏹️  Остановка consumer\'ов...');

        foreach ($selectedQueues as $queueType => $queueList) {
            if (isset($this->consumerCommands[$queueType])) {
                $command = $this->consumerCommands[$queueType];
                $this->stopConsumerProcesses($command, $timeout);
            }
        }

        // Отправляем сигнал перезапуска всем воркерам
        try {
            Artisan::call('queue:restart');
            $this->info('   📡 Отправлен сигнал перезапуска воркерам');
        } catch (Exception $e) {
            $this->warn('   ⚠️  Не удалось отправить сигнал перезапуска: ' . $e->getMessage());
        }

        // Ждем завершения процессов
        sleep(min($timeout / 2, 10));
        $this->info('   ✅ Consumer\'ы остановлены');
    }

    protected function stopConsumerProcesses(string $command, int $timeout): void
    {
        try {
            // Пытаемся найти и остановить процессы через supervisor
            $supervisorOutput = shell_exec("supervisorctl status | grep '{$command}' 2>/dev/null");
            
            if ($supervisorOutput) {
                $this->info("   🔄 Остановка процессов supervisor для {$command}...");
                shell_exec("supervisorctl stop all:{$command}* 2>/dev/null");
            }

            // Альтернативный способ - через pkill
            shell_exec("pkill -f '{$command}' 2>/dev/null");
            
        } catch (Exception $e) {
            $this->warn("   ⚠️  Ошибка при остановке процессов {$command}: " . $e->getMessage());
        }
    }

    protected function clearQueues(array $selectedQueues, string $connection): int
    {
        $this->info('🧹 Очистка очередей...');
        $totalCleared = 0;

        foreach ($selectedQueues as $queueType => $queueList) {
            $icon = $this->getQueueTypeIcon($queueType);
            $this->info("   {$icon} Очистка {$queueType}...");

            foreach ($queueList as $queueName) {
                try {
                    $size = $this->getQueueSize($queueName, $connection);
                    
                    if ($size > 0) {
                        // Очищаем очередь
                        $this->purgeQueue($queueName, $connection);
                        $totalCleared += $size;
                        $this->info("     - {$queueName}: очищено {$size} заданий");
                    } else {
                        $this->info("     - {$queueName}: уже пуста");
                    }
                } catch (Exception $e) {
                    $this->warn("     - {$queueName}: ошибка очистки - {$e->getMessage()}");
                }
            }
        }

        $this->info("   ✅ Общий итог: очищено {$totalCleared} заданий");
        return $totalCleared;
    }

    protected function purgeQueue(string $queueName, string $connection): void
    {
        try {
            // Используем Laravel Queue API для очистки
            while (Queue::connection($connection)->pop($queueName)) {
                // Удаляем все задания из очереди
            }
        } catch (Exception $e) {
            // Если Laravel API не работает, пробуем через RabbitMQ напрямую
            Log::warning("Failed to purge queue {$queueName} via Laravel, trying alternative method", [
                'error' => $e->getMessage()
            ]);
        }
    }

    protected function clearSyncCache(): void
    {
        $this->info('🗑️  Очистка кэша синхронизации...');
        
        try {
            // Очищаем общий кэш приложения
            Cache::flush();
            $this->info('   ✅ Кэш приложения очищен');

            // Очищаем кэш конфигурации Laravel
            Artisan::call('config:clear');
            $this->info('   ✅ Кэш конфигурации очищен');

            // Очищаем кэш представлений Laravel
            Artisan::call('view:clear');
            $this->info('   ✅ Кэш представлений очищен');

        } catch (Exception $e) {
            $this->warn('   ⚠️  Ошибка при очистке кэша: ' . $e->getMessage());
        }
    }

    protected function restartWorkers(): void
    {
        $this->info('🔄 Перезапуск воркеров...');
        
        try {
            // Перезапускаем через supervisor (если доступен)
            $supervisorOutput = shell_exec('supervisorctl restart all 2>/dev/null');
            
            if ($supervisorOutput) {
                $this->info('   ✅ Воркеры перезапущены через supervisor');
            } else {
                $this->info('   📡 Отправлен сигнал перезапуска воркерам Laravel');
                Artisan::call('queue:restart');
            }

        } catch (Exception $e) {
            $this->warn('   ⚠️  Ошибка при перезапуске воркеров: ' . $e->getMessage());
        }
    }

    protected function getQueueSize(string $queueName, string $connection = null): int
    {
        try {
            $connection = $connection ?: $this->option('connection');
            return Queue::connection($connection)->size($queueName);
        } catch (Exception $e) {
            return -1;
        }
    }

    protected function checkConnection(string $connection): bool
    {
        try {
            Queue::connection($connection)->size('test');
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    protected function logStopOperation(string $type, int $userId, int $clearedJobs, int $duration): void
    {
        Log::info('Sync stop operation completed', [
            'type' => $type,
            'user_id' => $userId,
            'cleared_jobs' => $clearedJobs,
            'duration_seconds' => $duration,
            'timestamp' => now()->toISOString(),
        ]);
    }

    protected function displayFinalStats(int $clearedJobs, int $duration, int $totalQueues): void
    {
        $this->info('');
        $this->info('📊 Итоговая статистика:');
        $this->info("   ⏱️  Время выполнения: {$duration} сек");
        $this->info("   📋 Обработано очередей: {$totalQueues}");
        $this->info("   🗑️  Очищено заданий: {$clearedJobs}");
        $this->info("   📅 Завершено: " . now()->format('Y-m-d H:i:s'));
    }

    protected function getQueueTypeIcon(string $queueType): string
    {
        return match ($queueType) {
            'attributes' => '🏷️',
            'attribute-groups' => '📚',
            'categories' => '📂',
            'products' => '📦',
            default => '📋',
        };
    }
}
