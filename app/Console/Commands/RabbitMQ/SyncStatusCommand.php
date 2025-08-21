<?php

namespace App\Console\Commands\RabbitMQ;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Cache;
use Exception;

class SyncStatusCommand extends Command
{
    protected $signature = 'sync:status 
                           {--type=all : Тип синхронизации (attributes|attribute-groups|categories|products|all)}
                           {--detailed : Показать детальную информацию}
                           {--json : Вывести в формате JSON}
                           {--watch : Мониторить статус в реальном времени}
                           {--connection=rabbitmq : Подключение к очереди}
                           {--debug : Показать отладочную информацию о соединениях}
                           {--test-rabbitmq : Протестировать конкретные очереди RabbitMQ}';

    protected $description = 'Получение статуса системы синхронизации и RabbitMQ (industriation-back)';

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

    public function handle()
    {
        $type = $this->option('type');
        $detailed = $this->option('detailed');
        $json = $this->option('json');
        $watch = $this->option('watch');
        $connection = $this->option('connection');
        $debug = $this->option('debug');
        $testRabbitMQ = $this->option('test-rabbitmq');

        // Режим тестирования RabbitMQ
        if ($testRabbitMQ) {
            return $this->testRabbitMQQueues($connection);
        }

        // Режим отладки
        if ($debug) {
            return $this->debugConnections($connection);
        }

        if ($watch) {
            $this->watchStatus($type, $detailed, $json, $connection);
            return 0;
        }

        $status = $this->getStatus($type, $detailed, $connection);

        if ($json) {
            $this->line(json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } else {
            $this->displayStatus($status, $detailed);
        }

        return 0;
    }

    protected function watchStatus(string $type, bool $detailed, bool $json, string $connection): void
    {
        $this->info('🔄 Мониторинг статуса в реальном времени (Ctrl+C для выхода)...');
        $this->info('');

        while (true) {
            // Очищаем экран
            if (!$json) {
                system('clear');
                $this->info('📊 Статус синхронизации industriation-back - ' . now()->format('Y-m-d H:i:s'));
                $this->info('═══════════════════════════════════════════════════════════════');
            }

            $status = $this->getStatus($type, $detailed, $connection);

            if ($json) {
                $this->line(json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            } else {
                $this->displayStatus($status, $detailed);
            }

            sleep(5);
        }
    }

    protected function getStatus(string $type, bool $detailed, string $connection): array
    {
        $status = [
            'timestamp' => now()->toISOString(),
            'connection' => $connection,
            'connection_status' => $this->checkConnection($connection),
            'queues' => [],
            'total_jobs' => 0,
            'memory_usage' => $this->getMemoryUsage(),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
        ];

        $selectedQueues = $this->getSelectedQueues($type);

        foreach ($selectedQueues as $queueType => $queueList) {
            $queueStatus = $this->getQueueStatus($queueList, $connection, $detailed);
            $status['queues'][$queueType] = $queueStatus;
            $status['total_jobs'] += $queueStatus['total_jobs'];
        }

        if ($detailed) {
            $status['system_info'] = $this->getSystemInfo();
            $status['cache_status'] = $this->getCacheStatus();
            $status['process_info'] = $this->getProcessInfo();
        }

        return $status;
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

    protected function getQueueStatus(array $queueList, string $connection, bool $detailed): array
    {
        $queueStatus = [
            'total_jobs' => 0,
            'queues' => [],
        ];

        foreach ($queueList as $queueName) {
            $size = $this->getQueueSize($queueName, $connection);
            
            // Учитываем только положительные размеры в общем счётчике
            if ($size >= 0) {
                $queueStatus['total_jobs'] += $size;
            }
            
            $queueInfo = [
                'size' => $size,
                'connection' => $connection
            ];
            
            if ($detailed) {
                $queueInfo['status'] = $size > 0 ? 'active' : ($size >= 0 ? 'idle' : 'error');
                $queueInfo['last_job'] = $this->getLastJobTime($queueName);
            }
            
            $queueStatus['queues'][$queueName] = $queueInfo;
        }

        return $queueStatus;
    }

    protected function getQueueSize(string $queueName, string $connection): int
    {
        try {
            return Queue::connection($connection)->size($queueName);
        } catch (Exception $e) {
            Log::warning("Failed to get queue size for {$queueName}", [
                'error' => $e->getMessage()
            ]);
            return -1; // Индикатор ошибки
        }
    }

    protected function getLastJobTime(string $queueName): ?string
    {
        try {
            $cacheKey = "queue_last_job_{$queueName}";
            return Cache::get($cacheKey);
        } catch (Exception $e) {
            return null;
        }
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

    protected function getMemoryUsage(): array
    {
        return [
            'current_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
            'peak_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
        ];
    }

    protected function getSystemInfo(): array
    {
        return [
            'os' => PHP_OS,
            'server_time' => now()->toDateTimeString(),
            'timezone' => config('app.timezone'),
            'environment' => app()->environment(),
            'debug_mode' => config('app.debug'),
        ];
    }

    protected function getCacheStatus(): array
    {
        try {
            Cache::put('test_key', 'test_value', 1);
            $working = Cache::get('test_key') === 'test_value';
            Cache::forget('test_key');
            
            return [
                'driver' => config('cache.default'),
                'working' => $working,
            ];
        } catch (Exception $e) {
            return [
                'driver' => config('cache.default'),
                'working' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    protected function getProcessInfo(): array
    {
        $processes = [];
        
        // Получаем информацию о процессах supervisor (если доступно)
        try {
            $output = shell_exec('supervisorctl status 2>/dev/null || echo "supervisor not available"');
            $processes['supervisor'] = $output ? trim($output) : 'not available';
        } catch (Exception $e) {
            $processes['supervisor'] = 'error: ' . $e->getMessage();
        }

        return $processes;
    }

    protected function displayStatus(array $status, bool $detailed): void
    {
        // Заголовок
        $this->info('📊 Статус синхронизации industriation-back');
        $this->info('═══════════════════════════════════════════════════════════════');

        // Состояние подключения
        $connectionIcon = $status['connection_status'] ? '✅' : '❌';
        $this->line("📡 Подключение: {$connectionIcon} {$status['connection']}");

        // Общая статистика
        $this->line("📋 Общее количество заданий в очередях: {$status['total_jobs']}");
        $this->line("💾 Использование памяти: {$status['memory_usage']['current_mb']} МБ (пик: {$status['memory_usage']['peak_mb']} МБ)");
        $this->line("");

        // Статистика по типам очередей
        $totalSystemJobs = 0;
        $activeQueues = 0;
        
        foreach ($status['queues'] as $queueType => $queueData) {
            $icon = $this->getQueueTypeIcon($queueType);
            $this->line("{$icon} {$queueType}: {$queueData['total_jobs']} заданий");
            
            $totalSystemJobs += $queueData['total_jobs'];
            if ($queueData['total_jobs'] > 0) {
                $activeQueues++;
            }
            
            if ($detailed) {
                foreach ($queueData['queues'] as $queueName => $queueInfo) {
                    $size = $queueInfo['size'];
                    $statusIcon = $size > 0 ? '🔄' : ($size >= 0 ? '😴' : '❌');
                    $sizeText = $size >= 0 ? $size : 'ошибка';
                    $connectionInfo = isset($queueInfo['connection']) ? " ({$queueInfo['connection']})" : '';
                    $this->line("   - {$queueName}: {$statusIcon} {$sizeText}{$connectionInfo}");
                    
                    if (isset($queueInfo['last_job']) && $queueInfo['last_job']) {
                        $this->line("     Последнее задание: {$queueInfo['last_job']}");
                    }
                }
                $this->line("");
            }
        }
        
        // Общая статистика системы
        $this->line("📊 Всего заданий в системе: {$totalSystemJobs}");
        $this->line("⚡ Активных типов очередей: {$activeQueues}");

        if ($detailed) {
            $this->line("🔧 Системная информация:");
            $this->line("   OS: {$status['system_info']['os']}");
            $this->line("   PHP: {$status['php_version']}");
            $this->line("   Laravel: {$status['laravel_version']}");
            $this->line("   Окружение: {$status['system_info']['environment']}");
            $this->line("   Время сервера: {$status['system_info']['server_time']}");
            $this->line("");

            $cacheIcon = $status['cache_status']['working'] ? '✅' : '❌';
            $this->line("💿 Кэш ({$status['cache_status']['driver']}): {$cacheIcon}");
            
            if (isset($status['cache_status']['error'])) {
                $this->line("   Ошибка: {$status['cache_status']['error']}");
            }
        }

        $this->line("⏰ Обновлено: {$status['timestamp']}");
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

    /**
     * Тестирование RabbitMQ очередей
     */
    protected function testRabbitMQQueues(string $connection): int
    {
        $this->info('🧪 Тестирование RabbitMQ очередей (industriation-back)...');
        $this->info('');
        
        // Тестируем все очереди товаров
        $productQueues = $this->queues['products'];
        $results = [];
        
        foreach ($productQueues as $queue) {
            $this->info("Тестирую очередь: {$queue}");
            
            try {
                $size = Queue::connection($connection)->size($queue);
                $results[] = [
                    'queue' => $queue,
                    'size' => $size,
                    'status' => '✅ Успешно'
                ];
                $this->line("  Размер: {$size} сообщений");
                
            } catch (Exception $e) {
                $results[] = [
                    'queue' => $queue,
                    'size' => 'error',
                    'status' => '❌ Ошибка',
                    'error' => $e->getMessage()
                ];
                $this->error("  Ошибка: " . $e->getMessage());
            }
        }
        
        $this->info('');
        $this->table(
            ['Очередь', 'Размер', 'Статус'], 
            array_map(function($result) {
                return [$result['queue'], $result['size'], $result['status']];
            }, $results)
        );
        
        return 0;
    }
    
    /**
     * Отладка соединений
     */
    protected function debugConnections(string $connection): int
    {
        $this->info('🔍 Отладка соединений с очередями (industriation-back)...');
        $this->info('');
        
        // Информация о конфигурации
        $this->info("Текущее соединение: {$connection}");
        
        try {
            $config = config("queue.connections.{$connection}");
            $this->line("Драйвер: " . ($config['driver'] ?? 'unknown'));
            
            if ($connection === 'rabbitmq') {
                $this->line("Хост: " . ($config['host'] ?? 'unknown'));
                $this->line("Порт: " . ($config['port'] ?? 'unknown'));
                $this->line("Пользователь: " . ($config['user'] ?? 'unknown'));
                $this->line("vHost: " . ($config['vhost'] ?? 'unknown'));
                $this->line("Exchange: " . ($config['exchange']['name'] ?? 'unknown'));
            }
            
            // Тестируем доступность
            $this->info('');
            $this->info('Тестирование подключения...');
            
            $testSize = Queue::connection($connection)->size('test_connection_queue');
            $this->line("✅ Соединение работает (тест вернул размер: {$testSize})");
            
            // Показываем статистику по типам очередей
            $this->info('');
            $this->info('Статистика по типам очередей:');
            
            $totalQueues = 0;
            $totalJobs = 0;
            
            foreach ($this->queues as $type => $queues) {
                $typeJobs = 0;
                $typeQueues = count($queues);
                $totalQueues += $typeQueues;
                
                foreach ($queues as $queueName) {
                    try {
                        $size = Queue::connection($connection)->size($queueName);
                        $typeJobs += $size;
                    } catch (Exception $e) {
                        // Игнорируем ошибки для статистики
                    }
                }
                
                $totalJobs += $typeJobs;
                $icon = $this->getQueueTypeIcon($type);
                $this->line("{$icon} {$type}: {$typeJobs} заданий в {$typeQueues} очередях");
            }
            
            $this->info('');
            $this->line("📊 Итого: {$totalJobs} заданий в {$totalQueues} очередях");
            
        } catch (Exception $e) {
            $this->error("❌ Ошибка соединения: " . $e->getMessage());
        }
        
        return 0;
    }
}
