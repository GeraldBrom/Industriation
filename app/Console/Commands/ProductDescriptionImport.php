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
            'pd.product_id as product_id',
            'pd.description as description',
        ];

        $chunkSize = 5000;
        $totalProcessed = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $now = now();

        // Отключаем FK проверки на время импорта
        $local->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $remote->table('oc_product_description as pd')
                ->select($select)
                ->orderBy('pd.product_id')
                ->chunk($chunkSize, function ($rows) use ($local, $now, &$totalProcessed, &$totalInserted, &$totalUpdated) {
                    $prepared = [];
                    $productIds = [];
                    
                    foreach ($rows as $row) {
                        $prepared[] = [
                            'product_id' => (int) $row->product_id,
                            'description' => $row->description,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                        $productIds[] = (int) $row->product_id;
                    }

                    // Используем upsert для обновления существующих записей или создания новых
                    $local->table('product_descriptions')->upsert(
                        $prepared,
                        ['product_id'], // уникальное поле
                        ['description', 'updated_at'] // поля для обновления
                    );

                    // Подсчитываем количество вставленных и обновленных записей
                    $existingIds = $local->table('product_descriptions')
                        ->whereIn('product_id', $productIds)
                        ->where('updated_at', '<', $now)
                        ->pluck('product_id')
                        ->all();

                    $updatedCount = count($existingIds);
                    $insertedCount = count($prepared) - $updatedCount;

                    $totalInserted += $insertedCount;
                    $totalUpdated += $updatedCount;
                    $totalProcessed += count($rows);

                    $this->info("Описания товаров: обработано {$totalProcessed} (вставлено: {$totalInserted}, обновлено: {$totalUpdated})");
                });

            $this->info("Импорт описаний товаров завершён. Обработано: {$totalProcessed}, вставлено: {$totalInserted}, обновлено: {$totalUpdated}");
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
