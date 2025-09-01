<?php

namespace App\Console\Commands;

use App\Models\ProductAnalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProductAnalogsImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'product_analogs_import {--batch-size=2000 : Размер батча для обработки}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Импорт аналогов товаров из базы данных Selectel (таблица oc_product_related)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Начинаем импорт аналогов товаров из базы данных Selectel...');

        $batchSize = (int) $this->option('batch-size');
        
        try {
            // Получаем общее количество записей для прогресс-бара
            $totalCount = DB::connection('selectel')
                ->table('oc_product_related')
                ->count();

            if ($totalCount === 0) {
                $this->warn('В таблице oc_product_related нет данных для импорта.');
                return self::SUCCESS;
            }

            $this->info("Найдено записей для импорта: {$totalCount}");
            $this->info("Размер батча: {$batchSize}");

            $progressBar = $this->output->createProgressBar($totalCount);
            $progressBar->start();

            $processedCount = 0;
            $importedCount = 0;
            $updatedCount = 0;

            $skippedCount = 0;
            $now = now();

            // Обрабатываем данные батчами
            DB::connection('selectel')
                ->table('oc_product_related')
                ->orderBy('product_id')
                ->chunk($batchSize, function ($relations) use (&$processedCount, &$importedCount, &$updatedCount, &$skippedCount, $progressBar, $now) {
                    
                    // Собираем все ind_product_id из текущего чанка
                    $indProductIds = collect($relations)->pluck('product_id')->unique()
                        ->merge(collect($relations)->pluck('related_id')->unique())
                        ->unique()->all();
                    
                    // Получаем соответствие ind_product_id -> id из локальной таблицы products
                    $productMapping = DB::table('products')
                        ->whereIn('ind_product_id', $indProductIds)
                        ->pluck('id', 'ind_product_id')
                        ->all();

                    $dataToUpsert = [];
                    
                    foreach ($relations as $relation) {
                        $processedCount++;
                        $progressBar->advance();

                        // Проверяем, есть ли соответствующие продукты в локальной БД
                        if (!isset($productMapping[$relation->product_id]) || !isset($productMapping[$relation->related_id])) {
                            $skippedCount++;
                            continue;
                        }

                        $localProductId = $productMapping[$relation->product_id];
                        $localAnalogId = $productMapping[$relation->related_id];

                        $dataToUpsert[] = [
                            'product_id' => $localProductId,
                            'analog_id' => $localAnalogId,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if (!empty($dataToUpsert)) {
                        // Получаем существующие записи для подсчета
                        $existingRecords = ProductAnalog::whereIn('product_id', collect($dataToUpsert)->pluck('product_id'))
                            ->whereIn('analog_id', collect($dataToUpsert)->pluck('analog_id'))
                            ->get(['product_id', 'analog_id'])
                            ->map(function ($item) {
                                return $item->product_id . '_' . $item->analog_id;
                            })
                            ->toArray();

                        // Используем upsert для обновления существующих записей или создания новых
                        ProductAnalog::upsert(
                            $dataToUpsert,
                            ['product_id', 'analog_id'], // уникальные ключи
                            ['updated_at'] // поля для обновления
                        );

                        // Подсчитываем количество новых и обновленных записей
                        $currentRecords = collect($dataToUpsert)->map(function ($item) {
                            return $item['product_id'] . '_' . $item['analog_id'];
                        })->toArray();

                        $newRecordsCount = count(array_diff($currentRecords, $existingRecords));
                        $updatedRecordsCount = count(array_intersect($currentRecords, $existingRecords));

                        $importedCount += $newRecordsCount;
                        $updatedCount += $updatedRecordsCount;
                    }
                });

            $progressBar->finish();
            $this->newLine(2);

            $this->info("Импорт завершен успешно!");
            $this->table(
                ['Метрика', 'Значение'],
                [
                    ['Обработано записей', number_format($processedCount)],
                    ['Импортировано новых', number_format($importedCount)],
                    ['Обновлено существующих', number_format($updatedCount)],
                    ['Пропущено (товар не найден)', number_format($skippedCount)],
                ]
            );

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("Ошибка при импорте аналогов товаров: " . $e->getMessage());
            $this->error("Файл: " . $e->getFile() . " Строка: " . $e->getLine());
            
            return self::FAILURE;
        }
    }
}
