<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AccessoryImport extends Command
{
    protected $signature = 'accessory_import';

    protected $description = 'Импорт аксессуаров из удалённой БД (selectel) oc_accessories → accessories';

    public function handle()
    {
        // Устанавливаем ограничение памяти в 5GB
        ini_set('memory_limit', '5G');
        
        $this->info('Старт импорта аксессуаров из удалённой БД (selectel)');
        $this->newLine();

        $this->importAccessories();
        $this->importAccessoryProducts();

        return self::SUCCESS;
    }

    private function importAccessories()
    {
        $this->info('Импорт аксессуаров из oc_accessories → accessories');

        $remote = DB::connection('selectel');
        $local = DB::connection();

        // Поля и маппинг из oc_accessories → accessories
        $select = [
            'accessories_id',
            'name',
            'sort_order',
        ];

        $chunkSize = 2000;
        $totalProcessed = 0;
        $now = now();

        // Отключаем FK проверки на время импорта
        $local->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $remote->table('oc_accessories')
                ->select($select)
                ->orderBy('accessories_id')
                ->chunk($chunkSize, function ($rows) use ($local, $now, &$totalProcessed) {
                    if ($rows->isEmpty()) {
                        return false;
                    }

                    $prepared = [];
                    foreach ($rows as $row) {
                        $prepared[] = [
                            'id' => (int) $row->accessories_id,
                            'name' => $row->name,
                            'sort_order' => (int) ($row->sort_order ?? 0),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    // Используем upsert для вставки/обновления
                    $local->table('accessories')->upsert(
                        $prepared,
                        ['id'], // уникальное поле
                        ['name', 'sort_order', 'updated_at'] // поля для обновления
                    );

                    $totalProcessed += count($rows);
                    
                    $this->info("Аксессуары: обработано {$totalProcessed}");
                });

            $this->info("Импорт аксессуаров завершён. Обработано: {$totalProcessed}");
            $this->newLine();
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта аксессуаров: '.$e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function importAccessoryProducts()
    {
        $this->info('Импорт связей аксессуаров с продуктами из oc_product_accessories → accessory_product');

        $remote = DB::connection('selectel');
        $local = DB::connection();

        // Поля из oc_product_accessories
        $select = [
            'accessories_id',
            'product_id', 
            'products', // JSON массив с ID продуктов-аксессуаров
        ];

        $chunkSize = 6000;
        $totalProcessed = 0;
        $totalRecords = 0;
        $now = now();

        // Отключаем FK проверки на время импорта
        $local->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            // Очищаем таблицу перед импортом
            $local->table('accessory_product')->truncate();
            $this->info('Таблица accessory_product очищена');

            // Сначала проверим количество записей
            $count = $remote->table('oc_product_accessories')->count();
            $this->info("Найдено записей в oc_product_accessories: {$count}");
            
            if ($count == 0) {
                $this->info("Таблица oc_product_accessories пустая, пропускаем импорт");
                return;
            }

            $this->info("Начинаем обработку chunk'ами по {$chunkSize} записей...");
            
            $remote->table('oc_product_accessories')
                ->select($select)
                ->orderBy('accessories_id')
                ->chunk($chunkSize, function ($rows) use ($local, $now, &$totalProcessed, &$totalRecords, $chunkSize) {
                    $chunkStart = microtime(true);
                    $this->info("Загружен chunk с " . count($rows) . " записями. Начинаем обработку...");
                    
                    $prepared = [];
                    $rowsInChunk = 0;
                    $insertBatchSize = 13000; // Вставляем порциями по 13k записей
                    
                    foreach ($rows as $row) {
                        $rowsInChunk++;
                        
                        // Показываем прогресс каждые 1000 записей в chunk'е
                        if ($rowsInChunk % 1000 == 0) {
                            $this->info("  Обрабатываем запись {$rowsInChunk} из " . count($rows) . " в текущем chunk'е");
                        }
                        
                        // Декодируем JSON массив с ID продуктов-аксессуаров
                        $productIds = json_decode($row->products, true);
                        
                        if (is_array($productIds)) {
                            // Создаём отдельную запись для каждого продукта-аксессуара
                            foreach ($productIds as $accessoryProductId) {
                                $prepared[] = [
                                    'accessory_id' => (int) $row->accessories_id,
                                    'product_id' => (int) $row->product_id,
                                    'accessory_product_id' => (int) $accessoryProductId,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ];
                                $totalRecords++;
                                
                                // Вставляем порциями, чтобы не переполнить память
                                if (count($prepared) >= $insertBatchSize) {
                                    $insertStart = microtime(true);
                                    $local->table('accessory_product')->insertOrIgnore($prepared);
                                    $insertTime = round(microtime(true) - $insertStart, 2);
                                    $this->info("    Вставлено " . count($prepared) . " записей за {$insertTime} сек");
                                    $prepared = []; // Очищаем массив
                                }
                            }
                        }
                    }

                    // Вставляем оставшиеся данные
                    if (!empty($prepared)) {
                        $insertStart = microtime(true);
                        $local->table('accessory_product')->insertOrIgnore($prepared);
                        $insertTime = round(microtime(true) - $insertStart, 2);
                        $this->info("    Вставлено оставшихся " . count($prepared) . " записей за {$insertTime} сек");
                    }

                    $totalProcessed += count($rows);
                    $chunkTime = round(microtime(true) - $chunkStart, 2);
                    $progress = round(($totalProcessed / 621563) * 100, 2);
                    
                    $this->info("✓ Chunk завершён за {$chunkTime} сек. Прогресс: {$progress}% ({$totalProcessed}/621563). Создано записей: {$totalRecords}");
                    $this->newLine();
                });

            $this->info("Импорт связей аксессуаров завершён. Обработано строк: {$totalProcessed}, создано записей: {$totalRecords}");
            $this->newLine();
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта связей аксессуаров: '.$e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
}
