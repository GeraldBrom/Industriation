<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Jobs\RabbitMQ\ProcessProductJobImproved;
use App\Models\Product;
use Exception;

class FixFailedProductImportsCommand extends Command
{
    protected $signature = 'fix:failed-product-imports 
                           {--log-file=storage/logs/last_import_analysis.log : Файл анализа последнего импорта}
                           {--dry-run : Тестовый запуск без реального импорта}
                           {--batch-size=100 : Размер пакета для обработки}
                           {--max-retries=3 : Максимальное количество попыток}
                           {--delay=1 : Задержка между пакетами в секундах}';

    protected $description = 'Исправление неудачных импортов продуктов на основе анализа логов';

    protected array $stats = [
        'found_missing' => 0,
        'processed' => 0,
        'success' => 0,
        'failed' => 0,
        'skipped' => 0,
    ];

    public function handle()
    {
        $logFile = $this->option('log-file');
        $dryRun = $this->option('dry-run');
        $batchSize = (int) $this->option('batch-size');
        $maxRetries = (int) $this->option('max-retries');
        $delay = (int) $this->option('delay');

        $this->info("🔧 Исправление неудачных импортов продуктов...");
        
        if ($dryRun) {
            $this->warn("🔍 ТЕСТОВЫЙ РЕЖИМ - реальный импорт НЕ будет выполнен");
        }

        try {
            // Анализируем пропущенные ID из отчета
            $missingIds = $this->extractMissingIds($logFile);
            
            if (empty($missingIds)) {
                $this->info("✅ Пропущенных ID не найдено или анализ недоступен");
                return 0;
            }

            $this->info("📊 Найдено пропущенных ID: " . count($missingIds));
            $this->stats['found_missing'] = count($missingIds);

            // Обрабатываем пакетами
            $chunks = array_chunk($missingIds, $batchSize);
            $progress = $this->output->createProgressBar(count($chunks));
            
            $progress->setFormat('🔄 [%bar%] %percent:3s%% | Пакетов: %current%/%max% | Успешно: %success% | Ошибок: %failed%');

            foreach ($chunks as $chunk) {
                $this->processBatch($chunk, $dryRun, $maxRetries);
                
                $progress->setMessage($this->stats['success'], 'success');
                $progress->setMessage($this->stats['failed'], 'failed');
                $progress->advance();

                if ($delay > 0) {
                    sleep($delay);
                }
            }

            $progress->finish();
            $this->newLine();

            $this->displayResults($dryRun);

        } catch (Exception $e) {
            $this->error("❌ Ошибка при исправлении импортов: " . $e->getMessage());
            Log::error('Fix failed imports error', [
                'error' => $e->getMessage(),
                'stats' => $this->stats
            ]);
            return 1;
        }

        return 0;
    }

    protected function extractMissingIds(string $logFile): array
    {
        if (!file_exists($logFile)) {
            $this->warn("⚠️  Файл анализа не найден: {$logFile}");
            
            // Альтернативный способ - найти пропуски в базе
            return $this->findMissingIdsFromDatabase();
        }

        $missingIds = [];
        $content = file_get_contents($logFile);
        
        // Ищем строки с пропусками ID
        if (preg_match_all('/(\d+) -> (\d+) \(пропущено: (\d+)\)/', $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $start = (int) $match[1];
                $end = (int) $match[2];
                
                // Добавляем все пропущенные ID в диапазоне
                for ($id = $start + 1; $id < $end; $id++) {
                    $missingIds[] = $id;
                }
            }
        }

        // Дополнительно проверяем базу данных
        $dbMissingIds = $this->findMissingIdsFromDatabase();
        $missingIds = array_unique(array_merge($missingIds, $dbMissingIds));
        
        sort($missingIds);
        return $missingIds;
    }

    protected function findMissingIdsFromDatabase(): array
    {
        $this->info("🔍 Поиск пропущенных ID в базе данных...");
        
        // Находим максимальный ID из предполагаемого диапазона
        $maxExpectedId = 413884; // Из анализа пользователя
        
        // Получаем существующие ID
        $existingIds = DB::table('products')
            ->where('id', '<=', $maxExpectedId)
            ->pluck('id')
            ->toArray();

        // Находим пропущенные ID
        $allIds = range(1, $maxExpectedId);
        $missingIds = array_diff($allIds, $existingIds);

        $this->info("📊 Максимальный ожидаемый ID: {$maxExpectedId}");
        $this->info("📊 Существующих продуктов: " . count($existingIds));
        $this->info("📊 Пропущенных ID: " . count($missingIds));

        return array_values($missingIds);
    }

    protected function processBatch(array $ids, bool $dryRun, int $maxRetries): void
    {
        foreach ($ids as $id) {
            $this->stats['processed']++;

            if ($dryRun) {
                $this->stats['success']++;
                continue;
            }

            // Проверяем, не существует ли уже продукт
            if (Product::find($id)) {
                $this->stats['skipped']++;
                continue;
            }

            // Пытаемся найти данные продукта в логах или создать заглушку
            $productData = $this->findProductDataInLogs($id) ?? $this->createProductStub($id);
            
            $attempts = 0;
            $success = false;

            while ($attempts < $maxRetries && !$success) {
                $attempts++;

                try {
                    $job = new ProcessProductJobImproved($productData, 'created', true, true);
                    $job->handle();
                    
                    $success = true;
                    $this->stats['success']++;

                } catch (Exception $e) {
                    if ($attempts >= $maxRetries) {
                        $this->stats['failed']++;
                        Log::error("Failed to process product after {$maxRetries} attempts", [
                            'product_id' => $id,
                            'error' => $e->getMessage(),
                            'product_data' => $productData
                        ]);
                    } else {
                        // Короткая пауза перед повторной попыткой
                        usleep(100000); // 0.1 секунды
                    }
                }
            }
        }
    }

    protected function findProductDataInLogs(int $id): ?array
    {
        // Здесь можно реализовать поиск оригинальных данных продукта в логах
        // Пока возвращаем null для использования заглушки
        return null;
    }

    protected function createProductStub(int $id): array
    {
        return [
            'id' => $id,
            'name' => "Продукт #{$id} (восстановлен из пропущенных)",
            'sku' => "RECOVERED-{$id}",
            'price' => 0.0,
            'status' => 0, // Неактивный до получения реальных данных
            'quantity_class' => 0,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ];
    }

    protected function displayResults(bool $dryRun): void
    {
        $this->info("\n📊 РЕЗУЛЬТАТЫ " . ($dryRun ? "(ТЕСТОВЫЙ РЕЖИМ)" : "") . ":");
        $this->info("================");
        
        $this->info("🔍 Найдено пропущенных ID: " . number_format($this->stats['found_missing']));
        $this->info("⚙️  Обработано: " . number_format($this->stats['processed']));
        $this->info("✅ Успешно: " . number_format($this->stats['success']));
        $this->info("❌ Ошибок: " . number_format($this->stats['failed']));
        $this->info("⏭️  Пропущено (уже существуют): " . number_format($this->stats['skipped']));

        if ($this->stats['processed'] > 0) {
            $successRate = ($this->stats['success'] / $this->stats['processed']) * 100;
            $this->info("📈 Успешность: " . round($successRate, 2) . "%");
        }

        if (!$dryRun && $this->stats['success'] > 0) {
            $this->info("\n💡 РЕКОМЕНДАЦИИ:");
            $this->info("1. Проверьте созданные продукты и обновите их данные при необходимости");
            $this->info("2. Запустите повторную синхронизацию для получения актуальных данных");
            $this->info("3. Настройте мониторинг импортов во избежание повторных проблем");
        }

        if ($this->stats['failed'] > 0) {
            $this->warn("\n⚠️  Есть неудачные попытки. Проверьте логи для деталей.");
        }
    }
}
