<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ProductIndexer;
use App\Models\Product;
use Illuminate\Console\Command;

class ElasticsearchReindexCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'elasticsearch:reindex 
                            {--batch-size=1000 : Размер пакета для индексации}
                            {--product-id= : ID конкретного товара для индексации}
                            {--force : Принудительная переиндексация без подтверждения}
                            {--create-index : Создать индекс если он не существует}';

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

        Product::where('is_active', true)
            ->with(['description', 'manufacturer', 'categories', 'attributeValues.attribute'])
            ->chunk($batchSize, function ($products) use (&$processed, &$errors, $progressBar) {
                if ($this->productIndexer->bulkIndexProducts($products)) {
                    $processed += $products->count();
                } else {
                    $errors += $products->count();
                    $this->newLine();
                    $this->error("Ошибка при индексации пакета товаров (ID: {$products->first()->id} - {$products->last()->id})");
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
}

