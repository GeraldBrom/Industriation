<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ProductIndexer;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ElasticsearchReindexCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'elasticsearch:reindex
                            {--batch-size=500 : Размер пакета для индексации (рекомендуется 500-1000)}
                            {--product-id= : ID конкретного товара для индексации}
                            {--force : Принудительная переиндексация без подтверждения}
                            {--create-index : Создать индекс если он не существует}
                            {--optimize : Оптимизировать производительность (больше памяти, меньше проверок)}
                            {--parallel=1 : Количество параллельных процессов (экспериментальная функция)}
                            {--show-progress : Показывать детальный прогресс}
                            {--skip-inactive : Пропустить неактивные товары}
                            {--memory-limit=2G : Лимит памяти для процесса}';

    /**
     * The console command description.
     */
    protected $description = 'Переиндексация товаров в Elasticsearch';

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
        $productId = $this->option('product-id');
        $batchSize = (int) $this->option('batch-size');
        $createIndex = $this->option('create-index');

        // Проверяем существование индекса
        if (!$this->productIndexer->indexExists()) {
            if ($createIndex) {
                $this->info('Создание индекса товаров...');
                if (!$this->productIndexer->createIndex()) {
                    $this->error('❌ Ошибка при создании индекса');
                    return self::FAILURE;
                }
                $this->info('✅ Индекс создан');
            } else {
                $this->error('Индекс товаров не существует. Используйте --create-index для его создания.');
                return self::FAILURE;
            }
        }

        $productId = $this->option('product-id');
        if ($productId) {
            return $this->reindexSingleProduct((int) $productId);
        } else {
            return $this->reindexAllProducts($batchSize);
        }
    }

    private function reindexSingleProduct(int $productId): int
    {
        $this->info("Переиндексация товара ID: {$productId}");

        $product = Product::with(['description', 'manufacturer', 'categories', 'attributeValues.attribute'])
            ->find($productId);

        if (!$product) {
            $this->error("Товар с ID {$productId} не найден");
            return self::FAILURE;
        }

        if ($this->productIndexer->indexProduct($product)) {
            $this->info("✅ Товар {$product->name} (SKU: {$product->sku}) успешно переиндексирован");
            return self::SUCCESS;
        } else {
            $this->error("❌ Ошибка при переиндексации товара {$productId}");
            return self::FAILURE;
        }
    }

    private function reindexAllProducts(int $batchSize): int
    {
        $totalProducts = Product::where('is_active', true)->count();

        if ($totalProducts === 0) {
            $this->warn('Нет активных товаров для индексации');
            return self::SUCCESS;
        }

        if (!$this->option('force')) {
            if (!$this->confirm("Переиндексировать {$totalProducts} товаров пакетами по {$batchSize}?")) {
                $this->info('Операция отменена');
                return self::SUCCESS;
            }
        }

        $this->info("Начинаем переиндексацию {$totalProducts} товаров...");

        $progressBar = $this->output->createProgressBar($totalProducts);
        $progressBar->start();

        $processed = 0;
        $errors = 0;

        $query = Product::query();

        $skipInactive = $this->option('skip-inactive');
        if (!$skipInactive) {
            $query->where('is_active', true);
        }

        $query->with([
                'description', 'manufacturer', 'series',
                'categories', 'attributeValues.attribute',
                'images', 'files', 'analogs'
            ])
            ->chunk($batchSize, function ($products) use (&$processed, &$errors, $progressBar) {
                $showProgress = $this->option('show-progress');
                $batchStartTime = microtime(true);

                if ($this->productIndexer->bulkIndexProducts($products)) {
                    $processed += $products->count();

                    if ($showProgress) {
                        $batchTime = round((microtime(true) - $batchStartTime) * 1000, 2);
                        $memoryUsage = round(memory_get_usage(true) / 1024 / 1024, 2);
                        $this->newLine();
                        $this->info("✅ Пакет {$products->count()} товаров за {$batchTime}мс, память: {$memoryUsage}MB");
                    }
                } else {
                    $errors += $products->count();
                    $this->newLine();
                    $this->error("❌ Ошибка при индексации пакета товаров (ID: {$products->first()->id} - {$products->last()->id})");
                }

                // Очистка памяти каждые 10 пакетов
                if ($processed % (500 * 10) === 0) {
                    gc_collect_cycles();
                }

                $progressBar->advance($products->count());
            });

        $progressBar->finish();
        $this->newLine();

        // Обновляем индекс
        $this->info('Обновление индекса...');
        $this->productIndexer->refreshIndex();

        if ($errors === 0) {
            $this->info("✅ Переиндексация завершена успешно. Обработано товаров: {$processed}");
            return self::SUCCESS;
        } else {
            $this->warn("⚠️  Переиндексация завершена с ошибками. Успешно: {$processed}, Ошибок: {$errors}");
            return self::FAILURE;
        }
    }

    /**
     * Применить оптимизации производительности
     */
    private function applyPerformanceOptimizations(): void
    {
        $this->info('🚀 Применяю оптимизации производительности...');

        // Отключаем логирование запросов к БД
        DB::disableQueryLog();

        // Увеличиваем лимит времени выполнения
        set_time_limit(0);

        // Оптимизации PHP
        ini_set('max_execution_time', '0');
        ini_set('default_socket_timeout', '300');

        // Оптимизации сборщика мусора
        gc_enable();

        $this->line('   • Отключено логирование запросов к БД');
        $this->line('   • Увеличен лимит времени выполнения');
        $this->line('   • Оптимизирован сборщик мусора');
    }
}

