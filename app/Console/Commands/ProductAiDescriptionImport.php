<?php

namespace App\Console\Commands;

use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProductAiDescriptionImport extends Command
{
    protected $signature = 'product_ai_descriptions_import
                           {--chunk-size=5000 : Размер chunk для чтения из удаленной БД}
                           {--dry-run : Тестовый запуск без сохранения данных}';

    protected $description = 'Импорт AI-описаний продуктов из удаленной базы данных ai_products';

    protected int $chunkSize;
    protected bool $dryRun;

    public function handle(): int
    {
        $this->info('Старт импорта AI-описаний продуктов из удалённой БД (ai_products)');
        $this->newLine();

        $this->initializeOptions();

        try {
            $this->importProductDescriptions();
            return 0;
        } catch (Exception $e) {
            $this->error('Ошибка импорта AI-описаний продуктов: ' . $e->getMessage());
            return 1;
        }
    }

    protected function initializeOptions(): void
    {
        $this->chunkSize = (int) $this->option('chunk-size');
        $this->dryRun = (bool) $this->option('dry-run');

        // Валидация параметров
        if ($this->chunkSize <= 0 || $this->chunkSize > 10000) {
            throw new Exception('Размер chunk должен быть от 1 до 10000');
        }
    }

    private function importProductDescriptions()
    {
        $this->info('Импорт AI-описаний продуктов из descriptions → product_descriptions');

        $remote = DB::connection('ai_products');
        $local = DB::connection();

        // Поля из descriptions
        $select = [
            'd.product_id as ind_product_id',
            'd.description as description',
        ];

        $totalProcessed = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $totalSkipped = 0;
        $now = now();

        // Отключаем FK проверки на время импорта
        $local->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $remote->table('descriptions as d')
                ->select($select)
                ->orderBy('d.product_id')
                ->chunk($this->chunkSize, function ($rows) use ($local, $now, &$totalProcessed, &$totalInserted, &$totalUpdated, &$totalSkipped) {
                    if ($this->dryRun) {
                        $totalProcessed += count($rows);
                        $this->info("AI-описания товаров: [ТЕСТ] обработано {$totalProcessed}");
                        return;
                    }

                    // Собираем все ind_product_id из текущего чанка
                    $indProductIds = collect($rows)->pluck('ind_product_id')->unique()->all();
                    
                    // Получаем соответствие ind_product_id -> id из локальной таблицы products
                    $productMapping = $local->table('products')
                        ->whereIn('ind_product_id', $indProductIds)
                        ->pluck('id', 'ind_product_id')
                        ->all();

                    $prepared = [];
                    $localProductIds = [];
                    
                    foreach ($rows as $row) {
                        $indProductId = (int) $row->ind_product_id;
                        
                        // Проверяем, есть ли соответствующий продукт в локальной БД
                        if (!isset($productMapping[$indProductId])) {
                            $totalSkipped++;
                            continue;
                        }
                        
                        $localProductId = $productMapping[$indProductId];
                        
                        $prepared[] = [
                            'product_id' => $localProductId,
                            'description' => $row->description,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                        $localProductIds[] = $localProductId;
                    }

                    if (empty($prepared)) {
                        $totalProcessed += count($rows);
                        $this->info("AI-описания товаров: обработано {$totalProcessed} (пропущено: {$totalSkipped})");
                        return;
                    }

                    // Используем upsert для обновления существующих записей или создания новых
                    $local->table('product_descriptions')->upsert(
                        $prepared,
                        ['product_id'], // уникальное поле
                        ['description', 'updated_at'] // поля для обновления
                    );

                    // Подсчитываем количество вставленных и обновленных записей
                    $existingIds = $local->table('product_descriptions')
                        ->whereIn('product_id', $localProductIds)
                        ->where('updated_at', '<', $now)
                        ->pluck('product_id')
                        ->all();

                    $updatedCount = count($existingIds);
                    $insertedCount = count($prepared) - $updatedCount;

                    $totalInserted += $insertedCount;
                    $totalUpdated += $updatedCount;
                    $totalProcessed += count($rows);

                    $this->info("AI-описания товаров: обработано {$totalProcessed} (вставлено: {$totalInserted}, обновлено: {$totalUpdated}, пропущено: {$totalSkipped})");
                });

            $this->info("Импорт AI-описаний товаров завершён. Обработано: {$totalProcessed}, вставлено: {$totalInserted}, обновлено: {$totalUpdated}, пропущено: {$totalSkipped}");
            $this->newLine();
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта AI-описаний товаров: '.$e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }


}
