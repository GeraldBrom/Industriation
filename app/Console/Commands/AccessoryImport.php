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
        $this->importProductAccessories();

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

    private function importProductAccessories()
    {
        $this->info('Импорт связей продуктов с аксессуарами из oc_product_accessories → product_accessory');

        $remote = DB::connection('selectel');
        $local = DB::connection();

        // Поля из oc_product_accessories
        $select = [
            'accessories_id',
            'product_id',
            'products', // JSON массив с ID продуктов-аксессуаров
        ];

        $chunkSize = 2000;
        $totalProcessed = 0;
        $now = now();

        // Отключаем FK проверки на время импорта
        $local->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            // Сначала проверим количество записей
            $count = $remote->table('oc_product_accessories')->count();
            $this->info("Найдено записей в oc_product_accessories: {$count}");
            
            if ($count == 0) {
                $this->info("Таблица oc_product_accessories пустая, пропускаем импорт");
                return;
            }

            $remote->table('oc_product_accessories')
                ->select($select)
                ->orderBy('accessories_id')
                ->chunk($chunkSize, function ($rows) use ($local, $now, &$totalProcessed) {
                    if ($rows->isEmpty()) {
                        return false;
                    }

                    $prepared = [];
                    foreach ($rows as $row) {
                        // Декодируем JSON массив с ID продуктов-аксессуаров
                        $productIds = json_decode($row->products, true);
                        
                        // Если JSON некорректный, пропускаем запись
                        if (!is_array($productIds)) {
                            continue;
                        }

                        $prepared[] = [
                            'accessory_id' => (int) $row->accessories_id,
                            'product_id' => (int) $row->product_id,
                            'products' => json_encode($productIds), // Сохраняем как JSON строку
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if (!empty($prepared)) {
                        // Используем upsert для вставки/обновления
                        $local->table('product_accessory')->upsert(
                            $prepared,
                            ['accessory_id', 'product_id'], // уникальные поля
                            ['products', 'updated_at'] // поля для обновления
                        );
                    }

                    $totalProcessed += count($rows);
                    $this->info("Связи продуктов с аксессуарами: обработано {$totalProcessed}");
                });

            $this->info("Импорт связей продуктов с аксессуарами завершён. Обработано: {$totalProcessed}");
            $this->newLine();
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта связей продуктов с аксессуарами: '.$e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

}
