<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ProductIndexer;
use App\Services\ElasticsearchService;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ElasticsearchReindexCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'elasticsearch:reindex
                            {--batch-size=400 : Размер пакета для прямой индексации}
                            {--product-id= : ID конкретного товара для индексации}
                            {--force : Принудительная переиндексация без подтверждения}
                            {--create-index : Создать индекс если он не существует}
                            {--optimize : Оптимизировать производительность}
                            {--show-progress : Показывать детальный прогресс}
                            {--skip-inactive : Индексировать только активные товары}
                            {--memory-limit=2G : Лимит памяти для процесса}';

    /**
     * The console command description.
     */
    protected $description = 'Прямая переиндексация товаров в Elasticsearch';

    private ProductIndexer $productIndexer;
    private ElasticsearchService $elasticsearch;

    public function __construct(ProductIndexer $productIndexer, ElasticsearchService $elasticsearch)
    {
        parent::__construct();
        $this->productIndexer = $productIndexer;
        $this->elasticsearch = $elasticsearch;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Проверяем подключение к Elasticsearch
        if (!$this->elasticsearch->ping()) {
            $this->error('❌ Нет подключения к Elasticsearch');
            return self::FAILURE;
        }

        // Применяем оптимизации производительности если указан флаг
        if ($this->option('optimize')) {
            $this->applyPerformanceOptimizations();
        }
        
        $productId = $this->option('product-id');
        $batchSize = (int) $this->option('batch-size');
        $createIndex = $this->option('create-index');

        // Проверяем существование индекса
        if (!$this->productIndexer->indexExists()) {
            if ($createIndex) {
                $this->info('🔧 Создание индекса товаров...');
                if (!$this->productIndexer->createIndex()) {
                    $this->error('❌ Ошибка при создании индекса');
                    return self::FAILURE;
                }
                $this->info('✅ Индекс создан успешно');
            } else {
                $this->error('❌ Индекс товаров не существует. Используйте --create-index для его создания.');
                return self::FAILURE;
            }
        }

        if ($productId) {
            return $this->reindexSingleProduct((int) $productId);
        } else {
            return $this->reindexAllProducts($batchSize);
        }
    }

    private function reindexSingleProduct(int $productId): int
    {
        $this->info("🔄 Переиндексация товара ID: {$productId}");

        $product = Product::with([
            'description', 'manufacturer', 'series', 'categories', 
            'attributeValues.attribute', 'images', 'files', 'analogs'
        ])->find($productId);

        if (!$product) {
            $this->error("❌ Товар с ID {$productId} не найден");
            return self::FAILURE;
        }

        $startTime = microtime(true);

        if ($this->productIndexer->indexProduct($product)) {
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            $this->info("✅ Товар '{$product->name}' (SKU: {$product->sku}) переиндексирован за {$duration}мс");
            return self::SUCCESS;
        } else {
            $this->error("❌ Ошибка при переиндексации товара {$productId}");
            return self::FAILURE;
        }
    }

    private function reindexAllProducts(int $batchSize): int
    {
        $skipInactive = $this->option('skip-inactive');
        $query = Product::query();
        
        if ($skipInactive) {
            // Пропускаем неактивные товары (берем только активные)
            $query->where('status', true);
        }

        $totalProducts = $query->count();

        if ($totalProducts === 0) {
            $this->warn('⚠️  Нет товаров для индексации');
            return self::SUCCESS;
        }

        if (!$this->option('force')) {
            if (!$this->confirm("🔄 Переиндексировать {$totalProducts} товаров пакетами по {$batchSize}?")) {
                $this->info('ℹ️  Операция отменена');
                return self::SUCCESS;
            }
        }

        $this->info("🚀 Начинаем прямую переиндексацию {$totalProducts} товаров...");

        $progressBar = $this->output->createProgressBar($totalProducts);
        $progressBar->start();

        $processed = 0;
        $errors = 0;
        $startTime = microtime(true);
        $offset = 0;
        $showProgress = $this->option('show-progress');
        
        while (true) {
            $query = Product::query();
            
            if ($skipInactive) {
                // Пропускаем неактивные товары (берем только активные)
                $query->where('status', true);
            }

            // Профилируем SQL запрос
            $sqlStart = microtime(true);
            
            $products = $query->with([
                    'description', 'manufacturer', 'series',
                    'categories', 'attributeValues.attribute'
                ])
                ->select(['id', 'name', 'sku', 'sku_org', 'upc', 'price', 'quantity', 'quantity_remote', 'quantity_days', 'vat_rate', 'status', 'is_featured', 'views_count', 'sales_count', 'sort_order', 'manufacturer_id', 'series_id', 'created_at', 'updated_at', 'main_image', 'slug'])
                ->orderBy('id')
                ->offset($offset)
                ->limit($batchSize)
                ->get();
                
            $sqlTime = round((microtime(true) - $sqlStart) * 1000, 2);

            if ($products->isEmpty()) {
                break;
            }

            $batchStartTime = microtime(true);
            
            // Детальное профилирование
            $dbQueryTime = 0;
            $esIndexTime = 0;
            $documentPrepTime = 0;

            try {
                // Замеряем время подготовки документов
                $docPrepStart = microtime(true);
                $bulkResult = $this->productIndexer->bulkIndexProducts($products);
                $documentPrepTime = round((microtime(true) - $docPrepStart) * 1000, 2);
                
                if ($bulkResult) {
                    $processed += $products->count();

                    if ($showProgress) {
                        $batchDuration = round((microtime(true) - $batchStartTime) * 1000, 2);
                        $memoryUsage = round(memory_get_usage(true) / 1024 / 1024, 2);
                        $avgPerProduct = round($batchDuration / $products->count(), 2);
                        
                        $this->newLine();
                        $this->info("✅ Пакет из {$products->count()} товаров обработан за {$batchDuration}мс (~{$avgPerProduct}мс/товар) | Память: {$memoryUsage}MB | Прогресс: {$processed}/{$totalProducts}");
                        
                        // Каждые 10 пакетов показываем детальную статистику
                        if (($processed / $products->count()) % 10 === 0) {
                            $this->line("   📊 Детали: SQL: {$sqlTime}мс | Подготовка: {$documentPrepTime}мс");
                        }
                    }
                } else {
                    $errors += $products->count();
                    if ($showProgress) {
                        $this->newLine();
                        $this->error("❌ Ошибка в пакете товаров ID: {$products->first()->id} - {$products->last()->id}");
                    }
                }
            } catch (\Exception $e) {
                $errors += $products->count();
                if ($showProgress) {
                    $this->newLine();
                    $this->error("❌ Исключение в пакете: {$e->getMessage()}");
                    $this->line("   Файл: {$e->getFile()}:{$e->getLine()}");
                }
            }

            // Оптимизация памяти каждые 5000 товаров
            if ($processed % 5000 === 0 && $processed > 0) {
                gc_collect_cycles();
                if ($showProgress) {
                    $this->newLine();
                    $this->comment("🧹 Очистка памяти после обработки {$processed} товаров");
                }
            }

            $progressBar->advance($products->count());
            $offset += $batchSize;
            
            unset($products);
        }

        $progressBar->finish();
        $this->newLine();

        // Обновляем индекс
        $this->info('🔄 Обновление индекса Elasticsearch...');
        $this->productIndexer->refreshIndex();

        $totalDuration = round(microtime(true) - $startTime, 2);
        $avgSpeed = $totalProducts > 0 ? round($totalProducts / $totalDuration, 2) : 0;

        if ($errors === 0) {
            $this->info("✅ Переиндексация завершена успешно!");
            $this->info("📊 Статистика: {$processed} товаров за {$totalDuration}с (скорость: {$avgSpeed} товаров/сек)");
            return self::SUCCESS;
        } else {
            $this->warn("⚠️  Переиндексация завершена с ошибками:");
            $this->warn("   ✅ Успешно: {$processed}");
            $this->warn("   ❌ Ошибок: {$errors}");
            $this->warn("   ⏱️  Время: {$totalDuration}с");
            return self::FAILURE;
        }
    }

    /**
     * Применить оптимизации производительности для прямой работы с ES
     */
    private function applyPerformanceOptimizations(): void
    {
        $this->info('🚀 Применяю оптимизации производительности...');

        // Отключаем логирование запросов к БД
        DB::disableQueryLog();

        // Устанавливаем лимит памяти если указан
        $memoryLimit = $this->option('memory-limit');
        if ($memoryLimit) {
            ini_set('memory_limit', $memoryLimit);
        }

        // Увеличиваем лимит времени выполнения
        set_time_limit(0);
        ini_set('max_execution_time', '0');

        // Оптимизации для работы с сетью (ES)
        ini_set('default_socket_timeout', '300');
        ini_set('user_agent', 'Industriation-Reindex/1.0');

        // Оптимизации сборщика мусора для больших объемов данных
        gc_enable();
        
        // Увеличиваем буферы для PHP
        if (function_exists('ini_set')) {
            ini_set('output_buffering', '0');
            ini_set('implicit_flush', '1');
        }

        $currentMemory = ini_get('memory_limit');
        
        $this->comment('   📋 Оптимизации применены:');
        $this->line("   • Отключено логирование запросов к БД");
        $this->line("   • Убран лимит времени выполнения");
        $this->line("   • Память: {$currentMemory}");
        $this->line("   • Оптимизирован сборщик мусора");
        $this->line("   • Настроены сетевые таймауты для ES");
    }
}

