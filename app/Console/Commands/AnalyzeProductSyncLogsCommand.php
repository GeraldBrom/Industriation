<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Exception;

class AnalyzeProductSyncLogsCommand extends Command
{
    protected $signature = 'analyze:product-sync-logs 
                           {log-file=storage/logs/laravel.log : Путь к файлу логов}
                           {--output=storage/logs/product_sync_analysis.log : Файл для сохранения анализа}
                           {--detailed : Подробный анализ с примерами ошибок}
                           {--ids-analysis : Анализ пропущенных ID}
                           {--memory-limit=512 : Лимит памяти в МБ}
                           {--from-date= : Анализировать логи только после указанной даты (Y-m-d H:i:s)}
                           {--to-date= : Анализировать логи только до указанной даты (Y-m-d H:i:s)}';

    protected $description = 'Анализ логов синхронизации продуктов для выявления ошибок и пропущенных записей';

    // Статистика
    protected array $stats = [
        'total_lines' => 0,
        'product_related_lines' => 0,
        'errors' => 0,
        'warnings' => 0,
        'created_products' => 0,
        'updated_products' => 0,
        'deleted_products' => 0,
        'failed_products' => 0,
        'duplicate_attempts' => 0,
        'memory_errors' => 0,
        'database_errors' => 0,
        'validation_errors' => 0,
        'timeout_errors' => 0,
        'connection_errors' => 0,
    ];

    protected array $errorTypes = [];
    protected array $productIds = [];
    protected array $duplicateIds = [];
    protected array $errorExamples = [];
    protected int $startTime;
    protected int $memoryLimit;
    protected ?int $fromTimestamp = null;
    protected ?int $toTimestamp = null;
    protected int $skippedLines = 0;

    public function handle()
    {
        $this->startTime = time();
        $this->memoryLimit = (int) $this->option('memory-limit') * 1024 * 1024;
        
        // Инициализация временных фильтров
        if ($fromDate = $this->option('from-date')) {
            $this->fromTimestamp = strtotime($fromDate);
            if ($this->fromTimestamp === false) {
                $this->error("❌ Неверный формат даты --from-date. Используйте: Y-m-d H:i:s");
                return 1;
            }
            $this->info("📅 Анализ логов с: " . date('Y-m-d H:i:s', $this->fromTimestamp));
        }
        
        if ($toDate = $this->option('to-date')) {
            $this->toTimestamp = strtotime($toDate);
            if ($this->toTimestamp === false) {
                $this->error("❌ Неверный формат даты --to-date. Используйте: Y-m-d H:i:s");
                return 1;
            }
            $this->info("📅 Анализ логов до: " . date('Y-m-d H:i:s', $this->toTimestamp));
        }
        
        $logFile = $this->argument('log-file');
        $outputFile = $this->option('output');
        
        $this->info("🔍 Начинаем анализ логов синхронизации продуктов...");
        $this->info("📁 Файл логов: {$logFile}");
        
        if (!file_exists($logFile)) {
            $this->error("❌ Файл логов не найден: {$logFile}");
            return 1;
        }

        $fileSize = filesize($logFile);
        $this->info("📊 Размер файла: " . $this->formatBytes($fileSize));

        try {
            $this->analyzeLogFile($logFile);
            $this->generateReport($outputFile);
            $this->displaySummary();
            
        } catch (Exception $e) {
            $this->error("❌ Ошибка при анализе: " . $e->getMessage());
            return 1;
        }

        return 0;
    }

    protected function analyzeLogFile(string $logFile): void
    {
        $handle = fopen($logFile, 'r');
        if (!$handle) {
            throw new Exception("Не удалось открыть файл: {$logFile}");
        }

        $progressBar = $this->output->createProgressBar();
        $progressBar->setFormat('🔄 [%bar%] %percent:3s%% | Строк: %current% | Память: %memory%');
        
        $lineNumber = 0;
        $lastProgressUpdate = 0;

        while (($line = fgets($handle)) !== false) {
            $lineNumber++;
            $this->stats['total_lines']++;

            // Проверяем лимит памяти
            if (memory_get_usage() > $this->memoryLimit) {
                $this->warn("\n⚠️  Достигнут лимит памяти, очищаем кэш...");
                $this->clearMemoryCache();
            }

            // Обновляем прогресс каждые 10000 строк
            if ($lineNumber - $lastProgressUpdate >= 10000) {
                $progressBar->setProgress($lineNumber);
                $progressBar->setMessage($this->formatBytes(memory_get_usage()), 'memory');
                $lastProgressUpdate = $lineNumber;
            }

            $this->analyzeLine($line, $lineNumber);
        }

        $progressBar->finish();
        $this->newLine();
        fclose($handle);
    }

    protected function analyzeLine(string $line, int $lineNumber): void
    {
        // Проверяем временные рамки
        if (!$this->isWithinTimeRange($line)) {
            $this->skippedLines++;
            return;
        }

        // Проверяем, относится ли строка к продуктам
        if (!$this->isProductRelatedLine($line)) {
            return;
        }

        $this->stats['product_related_lines']++;

        // Анализируем тип записи
        $this->analyzeLogLevel($line);
        $this->analyzeProductOperations($line, $lineNumber);
        $this->analyzeErrors($line, $lineNumber);
        $this->extractProductIds($line);
    }

    protected function isWithinTimeRange(string $line): bool
    {
        // Если фильтры не заданы, пропускаем все строки
        if ($this->fromTimestamp === null && $this->toTimestamp === null) {
            return true;
        }

        // Извлекаем временную метку из строки лога Laravel
        // Формат: [2025-01-21 13:00:00] local.ERROR: ...
        if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/', $line, $matches)) {
            $logTimestamp = strtotime($matches[1]);
            
            if ($logTimestamp === false) {
                return true; // Если не можем распарсить время, пропускаем строку
            }

            // Проверяем границы времени
            if ($this->fromTimestamp !== null && $logTimestamp < $this->fromTimestamp) {
                return false;
            }

            if ($this->toTimestamp !== null && $logTimestamp > $this->toTimestamp) {
                return false;
            }
        }

        return true;
    }

    protected function isProductRelatedLine(string $line): bool
    {
        $productKeywords = [
            'ProcessProductJob',
            'ProcessProductsBatchJob',
            'product.created',
            'product.updated', 
            'product.deleted',
            'Product consumer',
            'Processing products batch',
            'Product job processing',
            'SaveProductJob',
            'UpdateProductJob',
            'DeleteProductJob',
            'product_id',
            'Product model',
            'Product::',
            'products table',
            'SQLSTATE.*products',
            'Product created/updated via upsert',
            'Product categories processed',
            'Product attributes processed',
            'SendProductsBatchJob',
        ];

        foreach ($productKeywords as $keyword) {
            if (preg_match('/' . preg_quote($keyword, '/') . '/i', $line)) {
                return true;
            }
        }

        return false;
    }

    protected function analyzeLogLevel(string $line): void
    {
        if (preg_match('/\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\].*\.ERROR:/', $line)) {
            $this->stats['errors']++;
        } elseif (preg_match('/\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\].*\.WARNING:/', $line)) {
            $this->stats['warnings']++;
        }
    }

    protected function analyzeProductOperations(string $line, int $lineNumber): void
    {
        // Успешные операции - исправленные паттерны
        if (preg_match('/Product created\/updated via upsert.*"id":(\d+)/i', $line, $matches)) {
            $this->stats['created_products']++;
            $this->recordProductId($matches[1], 'upsert');
        }
        
        if (preg_match('/Product created.*id[:\s]+(\d+)/i', $line, $matches)) {
            $this->stats['created_products']++;
            $this->recordProductId($matches[1], 'created');
        }
        
        if (preg_match('/Product updated.*id[:\s]+(\d+)/i', $line, $matches)) {
            $this->stats['updated_products']++;
            $this->recordProductId($matches[1], 'updated');
        }
        
        if (preg_match('/Product deleted.*id[:\s]+(\d+)/i', $line, $matches)) {
            $this->stats['deleted_products']++;
            $this->recordProductId($matches[1], 'deleted');
        }

        // Неудачные операции
        if (preg_match('/Failed.*product.*id[:\s]+(\d+)/i', $line, $matches)) {
            $this->stats['failed_products']++;
            $this->recordProductId($matches[1], 'failed');
        }

        // Пакетные операции - исправленные паттерны
        if (preg_match('/Processing.*SendProductsBatchJob.*"products_count":(\d+)/i', $line, $matches)) {
            // Не выводим каждую операцию в консоль, только считаем статистику
        }
        
        if (preg_match('/Processing products batch.*products_count[:\s]+(\d+)/i', $line, $matches)) {
            // Старый паттерн для совместимости
        }
    }

    protected function analyzeErrors(string $line, int $lineNumber): void
    {
        $errorPatterns = [
            'memory' => '/memory.*exhausted|Memory limit|Out of memory/i',
            'database' => '/SQLSTATE|Database|Connection.*lost|Deadlock|Lock wait timeout/i',
            'validation' => '/validation.*failed|Invalid.*data|Required.*field/i',
            'timeout' => '/timeout|timed out|execution.*exceeded/i',
            'duplicate' => '/duplicate.*entry|already.*exists|unique.*constraint/i',
            'connection' => '/connection.*refused|connection.*lost|network.*error/i',
        ];

        foreach ($errorPatterns as $type => $pattern) {
            if (preg_match($pattern, $line)) {
                if (!isset($this->errorTypes[$type])) {
                    $this->errorTypes[$type] = 0;
                }
                $this->errorTypes[$type]++;
                
                // Сохраняем примеры ошибок
                if ($this->option('detailed') && count($this->errorExamples) < 100) {
                    $this->errorExamples[] = [
                        'type' => $type,
                        'line_number' => $lineNumber,
                        'message' => trim(substr($line, 0, 200)) . (strlen($line) > 200 ? '...' : '')
                    ];
                }
                
                // Специальная обработка дубликатов
                if ($type === 'duplicate') {
                    $this->stats['duplicate_attempts']++;
                    if (preg_match('/id[:\s\'"`]*(\d+)/i', $line, $matches)) {
                        $this->duplicateIds[] = $matches[1];
                    }
                }
                break;
            }
        }
    }

    protected function extractProductIds(string $line): void
    {
        // Извлекаем ID продуктов из различных форматов
        $patterns = [
            '/product.*id[:\s\'"`]*(\d+)/i',
            '/"id":(\d+)/', // JSON формат без пробелов
            '/"id":\s*(\d+)/', // JSON формат с пробелами
            '/\{"product_id":(\d+)\}/', // JSON с product_id
            '/\[(\d+)\].*product/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $line, $matches)) {
                foreach ($matches[1] as $id) {
                    $this->recordProductId($id, 'mentioned');
                }
            }
        }
    }

    protected function recordProductId(string $id, string $operation): void
    {
        if (!isset($this->productIds[$id])) {
            $this->productIds[$id] = [];
        }
        
        if (!in_array($operation, $this->productIds[$id])) {
            $this->productIds[$id][] = $operation;
        }
    }

    protected function generateReport(string $outputFile): void
    {
        $report = $this->buildDetailedReport();
        
        if (!file_put_contents($outputFile, $report)) {
            $this->warn("⚠️  Не удалось записать отчет в файл: {$outputFile}");
        } else {
            $this->info("📄 Подробный отчет сохранен: {$outputFile}");
        }
    }

    protected function buildDetailedReport(): string
    {
        $runtime = time() - $this->startTime;
        
        $report = "АНАЛИЗ ЛОГОВ СИНХРОНИЗАЦИИ ПРОДУКТОВ\n";
        $report .= "====================================\n";
        $report .= "Дата анализа: " . date('Y-m-d H:i:s') . "\n";
        $report .= "Время выполнения: {$runtime} сек\n";
        
        if ($this->fromTimestamp || $this->toTimestamp) {
            $report .= "Фильтр по времени:\n";
            if ($this->fromTimestamp) {
                $report .= "  С: " . date('Y-m-d H:i:s', $this->fromTimestamp) . "\n";
            }
            if ($this->toTimestamp) {
                $report .= "  До: " . date('Y-m-d H:i:s', $this->toTimestamp) . "\n";
            }
            $report .= "  Пропущено строк (вне временных рамок): " . number_format($this->skippedLines) . "\n";
        }
        $report .= "\n";
        
        // Основная статистика
        $report .= "ОБЩАЯ СТАТИСТИКА:\n";
        $report .= "-----------------\n";
        foreach ($this->stats as $key => $value) {
            $report .= str_pad(str_replace('_', ' ', ucfirst($key)), 25) . ": " . number_format($value) . "\n";
        }
        
        // Типы ошибок
        if (!empty($this->errorTypes)) {
            $report .= "\nТИПЫ ОШИБОК:\n";
            $report .= "-------------\n";
            arsort($this->errorTypes);
            foreach ($this->errorTypes as $type => $count) {
                $report .= str_pad(ucfirst($type), 20) . ": " . number_format($count) . "\n";
            }
        }
        
        // Анализ ID продуктов
        if ($this->option('ids-analysis') && !empty($this->productIds)) {
            $report .= $this->analyzeProductIdsGaps();
        }
        
        // Примеры ошибок
        if ($this->option('detailed') && !empty($this->errorExamples)) {
            $report .= "\nПРИМЕРЫ ОШИБОК:\n";
            $report .= "----------------\n";
            foreach (array_slice($this->errorExamples, 0, 20) as $example) {
                $report .= "Тип: {$example['type']} (строка {$example['line_number']})\n";
                $report .= "Сообщение: {$example['message']}\n\n";
            }
        }
        
        // Рекомендации
        $report .= $this->generateRecommendations();
        
        return $report;
    }

    protected function analyzeProductIdsGaps(): string
    {
        if (empty($this->productIds)) {
            return "\nАНАЛИЗ ID: Нет данных для анализа\n";
        }

        $ids = array_map('intval', array_keys($this->productIds));
        sort($ids);
        
        $minId = min($ids);
        $maxId = max($ids);
        $totalIds = count($ids);
        $expectedIds = $maxId - $minId + 1;
        $missingIds = $expectedIds - $totalIds;
        
        $report = "\nАНАЛИЗ ID ПРОДУКТОВ:\n";
        $report .= "--------------------\n";
        $report .= "Минимальный ID: " . number_format($minId) . "\n";
        $report .= "Максимальный ID: " . number_format($maxId) . "\n";
        $report .= "Найдено уникальных ID: " . number_format($totalIds) . "\n";
        $report .= "Ожидаемо ID в диапазоне: " . number_format($expectedIds) . "\n";
        $report .= "Пропущено ID: " . number_format($missingIds) . "\n";
        $report .= "Процент покрытия: " . round(($totalIds / $expectedIds) * 100, 2) . "%\n";
        
        // Найти большие пропуски
        $gaps = [];
        for ($i = 1; $i < count($ids); $i++) {
            $gap = $ids[$i] - $ids[$i-1];
            if ($gap > 100) { // Пропуски больше 100 ID
                $gaps[] = [
                    'start' => $ids[$i-1],
                    'end' => $ids[$i],
                    'size' => $gap - 1
                ];
            }
        }
        
        if (!empty($gaps)) {
            $report .= "\nБОЛЬШИЕ ПРОПУСКИ ID (>100):\n";
            foreach (array_slice($gaps, 0, 10) as $gap) {
                $report .= "  {$gap['start']} -> {$gap['end']} (пропущено: {$gap['size']})\n";
            }
        }
        
        return $report;
    }

    protected function generateRecommendations(): string
    {
        $report = "\nРЕКОМЕНДАЦИИ ПО УСТРАНЕНИЮ ПРОБЛЕМ:\n";
        $report .= "===================================\n";
        
        // Анализируем основные проблемы
        if ($this->stats['duplicate_attempts'] > 100) {
            $report .= "🔴 КРИТИЧНО - Много дубликатов ({$this->stats['duplicate_attempts']})\n";
            $report .= "   → Добавить проверку 'ON DUPLICATE KEY UPDATE' или 'INSERT IGNORE'\n";
            $report .= "   → Проверить логику уникальности перед вставкой\n\n";
        }
        
        if (isset($this->errorTypes['memory']) && $this->errorTypes['memory'] > 10) {
            $report .= "🔴 КРИТИЧНО - Проблемы с памятью ({$this->errorTypes['memory']})\n";
            $report .= "   → Увеличить memory_limit в PHP конфигурации\n";
            $report .= "   → Обрабатывать продукты меньшими пакетами\n";
            $report .= "   → Добавить регулярную очистку памяти (gc_collect_cycles)\n\n";
        }
        
        if (isset($this->errorTypes['database']) && $this->errorTypes['database'] > 50) {
            $report .= "🔴 КРИТИЧНО - Проблемы с БД ({$this->errorTypes['database']})\n";
            $report .= "   → Увеличить таймауты подключения к БД\n";
            $report .= "   → Использовать транзакции для пакетных операций\n";
            $report .= "   → Добавить retry механизм для неудачных запросов\n\n";
        }
        
        if (isset($this->errorTypes['timeout']) && $this->errorTypes['timeout'] > 20) {
            $report .= "🟡 ВНИМАНИЕ - Таймауты ({$this->errorTypes['timeout']})\n";
            $report .= "   → Увеличить max_execution_time\n";
            $report .= "   → Разделить большие операции на части\n\n";
        }
        
        // Общие рекомендации по архитектуре
        $missingPercent = 100 - (($this->stats['created_products'] / 410000) * 100);
        if ($missingPercent > 15) {
            $report .= "🔴 КРИТИЧНО - Пропущено {$missingPercent}% продуктов\n";
            $report .= "   → Проверить очереди RabbitMQ на потерю сообщений\n";
            $report .= "   → Добавить acknowledge подтверждения\n";
            $report .= "   → Реализовать механизм восстановления пропущенных записей\n\n";
        }
        
        $report .= "ПРЕДЛАГАЕМЫЕ УЛУЧШЕНИЯ:\n";
        $report .= "1. Добавить идемпотентность операций (upsert вместо insert)\n";
        $report .= "2. Использовать bulk operations для лучшей производительности\n";
        $report .= "3. Добавить мониторинг очередей и обработки\n";
        $report .= "4. Реализовать dead letter queue для failed jobs\n";
        $report .= "5. Добавить периодическую сверку данных\n";
        
        return $report;
    }

    protected function displaySummary(): void
    {
        $this->info("\n📊 СВОДКА АНАЛИЗА:");
        $this->info("================");
        
        $this->info("📄 Всего строк: " . number_format($this->stats['total_lines']));
        
        if ($this->skippedLines > 0) {
            $this->info("⏭️  Пропущено строк (по времени): " . number_format($this->skippedLines));
            $this->info("🔍 Проанализировано строк: " . number_format($this->stats['total_lines'] - $this->skippedLines));
        }
        
        $this->info("🛒 Строк о продуктах: " . number_format($this->stats['product_related_lines']));
        $this->info("❌ Ошибок: " . number_format($this->stats['errors']));
        $this->info("⚠️  Предупреждений: " . number_format($this->stats['warnings']));
        
        $this->newLine();
        $this->info("ОПЕРАЦИИ С ПРОДУКТАМИ:");
        $this->info("✅ Создано: " . number_format($this->stats['created_products']));
        $this->info("🔄 Обновлено: " . number_format($this->stats['updated_products'])); 
        $this->info("❌ Не удалось: " . number_format($this->stats['failed_products']));
        $this->info("🔁 Дубликаты: " . number_format($this->stats['duplicate_attempts']));
        
        if (!empty($this->errorTypes)) {
            $this->newLine();
            $this->info("ТОП ОШИБОК:");
            arsort($this->errorTypes);
            foreach (array_slice($this->errorTypes, 0, 5, true) as $type => $count) {
                $this->info("  {$type}: " . number_format($count));
            }
        }
        
        $processingSuccess = ($this->stats['created_products'] / 410000) * 100;
        $this->newLine();
        $this->info("📈 Успешность обработки: " . round($processingSuccess, 2) . "%");
        
        if ($processingSuccess < 90) {
            $this->error("🚨 КРИТИЧНО: Низкая успешность обработки!");
        } elseif ($processingSuccess < 95) {
            $this->warn("⚠️  ВНИМАНИЕ: Умеренная потеря данных");
        }
    }

    protected function clearMemoryCache(): void
    {
        // Очищаем большие массивы, сохраняя статистику
        if (count($this->productIds) > 50000) {
            $this->productIds = array_slice($this->productIds, -10000, null, true);
        }
        
        if (count($this->errorExamples) > 100) {
            $this->errorExamples = array_slice($this->errorExamples, -50);
        }
        
        gc_collect_cycles();
    }

    protected function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        return round($bytes / pow(1024, $pow), 2) . ' ' . $units[$pow];
    }
}
