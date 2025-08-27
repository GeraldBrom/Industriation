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

            // Обрабатываем данные батчами
            DB::connection('selectel')
                ->table('oc_product_related')
                ->orderBy('product_id')
                ->chunk($batchSize, function ($relations) use (&$processedCount, &$importedCount, &$updatedCount, $progressBar) {
                    
                    $dataToUpsert = [];
                    
                    foreach ($relations as $relation) {
                        $dataToUpsert[] = [
                            'product_id' => $relation->product_id,
                            'analog_id' => $relation->related_id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                        
                        $processedCount++;
                        $progressBar->advance();
                    }

                    if (!empty($dataToUpsert)) {
                        // Используем upsert для обновления существующих записей или создания новых
                        $result = ProductAnalog::upsert(
                            $dataToUpsert,
                            ['product_id', 'analog_id'], // уникальные ключи
                            ['updated_at'] // поля для обновления
                        );

                        // Подсчитываем количество новых записей
                        $existingCount = ProductAnalog::whereIn('product_id', collect($dataToUpsert)->pluck('product_id'))
                            ->whereIn('analog_id', collect($dataToUpsert)->pluck('analog_id'))
                            ->count();
                        
                        $newRecords = count($dataToUpsert) - ($existingCount - count($dataToUpsert));
                        $importedCount += max(0, $newRecords);
                        $updatedCount += min($existingCount, count($dataToUpsert));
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
