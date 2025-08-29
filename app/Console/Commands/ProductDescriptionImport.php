<?php

namespace App\Console\Commands;

use App\Models\ProductDescription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProductDescriptionImport extends Command
{
    protected $signature = 'product_descriptions_import';

    protected $description = 'Импорт описаний товаров из базы Selectel (oc_product_description) в локальную таблицу product_descriptions';

    public function handle()
    {
        $this->info('Старт импорта описаний товаров из удалённой БД (selectel)');
        $this->newLine();

        $this->importProductDescriptions();

        return self::SUCCESS;
    }

    private function importProductDescriptions()
    {
        $this->info('Импорт описаний товаров из oc_product_description → product_descriptions');

        $remote = DB::connection('selectel');
        $local = DB::connection();

        // Поля из oc_product_description
        $select = [
            'pd.product_id as ind_product_id',
            'pd.description as description',
        ];

        $chunkSize = 2000; // Уменьшаем размер чанка для оптимизации
        $totalProcessed = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $totalSkipped = 0;
        $now = now();

        // Отключаем FK проверки на время импорта
        $local->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $remote->table('oc_product_description as pd')
                ->select($select)
                ->orderBy('pd.product_id')
                ->chunk($chunkSize, function ($rows) use ($local, $now, &$totalProcessed, &$totalInserted, &$totalUpdated, &$totalSkipped) {
                    // Собираем все ind_product_id из текущего чанка
                    $indProductIds = collect($rows)->pluck('ind_product_id')->toArray();
                    
                    // Получаем маппинг ind_product_id -> id из локальной таблицы products
                    $productMapping = $local->table('products')
                        ->whereIn('ind_product_id', $indProductIds)
                        ->pluck('id', 'ind_product_id')
                        ->toArray();

                    $prepared = [];
                    $localProductIds = [];
                    
                    foreach ($rows as $row) {
                        $indProductId = (int) $row->ind_product_id;
                        
                        // Проверяем, есть ли соответствующий продукт в локальной таблице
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

                    if (!empty($prepared)) {
                        // Получаем существующие записи для подсчета обновлений
                        $existingIds = $local->table('product_descriptions')
                            ->whereIn('product_id', $localProductIds)
                            ->pluck('product_id')
                            ->toArray();

                        // Используем upsert для обновления существующих записей или создания новых
                        $local->table('product_descriptions')->upsert(
                            $prepared,
                            ['product_id'], // уникальное поле
                            ['description', 'updated_at'] // поля для обновления
                        );

                        $updatedCount = count(array_intersect($localProductIds, $existingIds));
                        $insertedCount = count($prepared) - $updatedCount;

                        $totalInserted += $insertedCount;
                        $totalUpdated += $updatedCount;
                    }

                    $totalProcessed += count($rows);

                    $this->info("Описания товаров: обработано {$totalProcessed} (вставлено: {$totalInserted}, обновлено: {$totalUpdated}, пропущено: {$totalSkipped})");
                });

            $this->info("Импорт описаний товаров завершён. Обработано: {$totalProcessed}, вставлено: {$totalInserted}, обновлено: {$totalUpdated}, пропущено: {$totalSkipped}");
            $this->newLine();
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта описаний товаров: '.$e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
}
