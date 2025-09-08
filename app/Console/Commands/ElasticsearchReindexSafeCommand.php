<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ProductIndexer;
use App\Models\Product;
use Illuminate\Console\Command;

class ElasticsearchReindexSafeCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'elasticsearch:reindex-safe 
                            {--batch-size=500 : Размер пакета для индексации}
                            {--skip-ranges= : Диапазоны ID для пропуска (например: 34000-50000,70000-80000)}
                            {--force : Принудительная переиндексация без подтверждения}';

    /**
     * The console command description.
     */
    protected $description = 'Безопасная переиндексация товаров с пропуском проблемных диапазонов';

    private ProductIndexer $productIndexer;

    public function __construct(ProductIndexer $productIndexer)
    {
        parent::__construct();
        $this->productIndexer = $productIndexer;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $batchSize = (int) $this->option('batch-size');
        $skipRanges = $this->parseSkipRanges($this->option('skip-ranges') ?? '');

        // Проверяем существование индекса
        if (!$this->productIndexer->indexExists()) {
            $this->error('Индекс товаров не существует. Создайте его командой: php artisan elasticsearch:index create');
            return self::FAILURE;
        }

        $totalProducts = Product::where('is_active', true)->count();
        $this->info("Начинаем безопасную переиндексацию {$totalProducts} товаров...");

        if (!empty($skipRanges)) {
            $this->warn("Будут пропущены следующие диапазоны ID:");
            foreach ($skipRanges as $range) {
                $this->line("  - {$range['from']} - {$range['to']}");
            }
        }

        if (!$this->option('force')) {
            if (!$this->confirm('Продолжить?')) {
                $this->info('Операция отменена');
                return self::SUCCESS;
            }
        }

        $progressBar = $this->output->createProgressBar($totalProducts);
        $progressBar->start();

        $processed = 0;
        $skipped = 0;
        $errors = 0;

        Product::where('is_active', true)
            ->with(['description', 'manufacturer', 'categories', 'attributeValues.attribute'])
            ->chunk($batchSize, function ($products) use (&$processed, &$skipped, &$errors, $progressBar, $skipRanges) {
                // Фильтруем товары, исключая проблемные диапазоны
                $filteredProducts = $products->filter(function ($product) use ($skipRanges) {
                    foreach ($skipRanges as $range) {
                        if ($product->id >= $range['from'] && $product->id <= $range['to']) {
                            return false;
                        }
                    }
                    return true;
                });

                $skippedInBatch = $products->count() - $filteredProducts->count();
                $skipped += $skippedInBatch;

                if ($filteredProducts->isNotEmpty()) {
                    if ($this->productIndexer->bulkIndexProducts($filteredProducts)) {
                        $processed += $filteredProducts->count();
                    } else {
                        $errors += $filteredProducts->count();
                        $this->newLine();
                        $this->error("Ошибка при индексации пакета товаров (ID: {$filteredProducts->first()->id} - {$filteredProducts->last()->id})");
                    }
                }

                $progressBar->advance($products->count());
            });

        $progressBar->finish();
        $this->newLine();

        // Обновляем индекс
        $this->info('Обновление индекса...');
        $this->productIndexer->refreshIndex();

        // Выводим статистику
        $this->info("\n" . str_repeat("=", 60));
        $this->info("РЕЗУЛЬТАТЫ ИНДЕКСАЦИИ");
        $this->info(str_repeat("=", 60));
        
        if ($errors === 0) {
            $this->info("✅ Индексация завершена успешно!");
        } else {
            $this->warn("⚠️  Индексация завершена с ошибками.");
        }

        $this->line("📊 Статистика:");
        $this->line("   - Всего товаров: " . number_format($totalProducts));
        $this->line("   - Успешно проиндексировано: " . number_format($processed));
        $this->line("   - Пропущено: " . number_format($skipped));
        $this->line("   - Ошибок: " . number_format($errors));

        if ($skipped > 0) {
            $this->newLine();
            $this->warn("⚠️  Пропущенные товары можно попытаться проиндексировать отдельно:");
            $this->info("   php artisan elasticsearch:reindex --product-id=XXXXX");
        }

        return $errors === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function parseSkipRanges(string $ranges): array
    {
        if (empty($ranges)) {
            // По умолчанию пропускаем известные проблемные диапазоны
            return [
                ['from' => 34000, 'to' => 50000],
                ['from' => 70000, 'to' => 85000],
                ['from' => 110000, 'to' => 120000],
                ['from' => 140000, 'to' => 150000],
                ['from' => 210000, 'to' => 230000],
                ['from' => 250000, 'to' => 260000],
                ['from' => 295000, 'to' => 320000],
                ['from' => 330000, 'to' => 340000],
                ['from' => 370000, 'to' => 380000],
                ['from' => 395000, 'to' => 405000],
            ];
        }

        $result = [];
        $rangeParts = explode(',', $ranges);

        foreach ($rangeParts as $range) {
            $range = trim($range);
            if (strpos($range, '-') !== false) {
                [$from, $to] = explode('-', $range, 2);
                $result[] = [
                    'from' => (int) trim($from),
                    'to' => (int) trim($to)
                ];
            }
        }

        return $result;
    }
}
