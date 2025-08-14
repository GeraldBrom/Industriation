<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class ProductImport extends Command
{
    protected $signature = 'product_import';

    protected $description = 'Command description';

    public function handle()
    {
        $this->info('Старт импорта стран, производителей, серий и продуктов из удалённой БД (selectel)');
        
        // Сначала импортируем страны
        $this->importCountries();
        
        // Затем импортируем производителей
        $this->importManufacturers();
        
        // Затем импортируем серии
        $this->importSeries();
        
        // Затем импортируем продукты
        $this->importProducts();
        
        return self::SUCCESS;
    }
    
    private function importCountries()
    {
        $this->info('Импорт стран из oc_manufacturer_country → countries');
        
        $remote = DB::connection('selectel');
        $local = DB::connection();
        
        // Поля и маппинг из oc_manufacturer_country → countries
        $select = [
            'mc.manufacturer_country_id as manufacturer_country_id',
            'mc.country as country',
            'mc.flag as flag',
        ];
        
        $chunkSize = 1000;
        $totalProcessed = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $now = now();
        
        // Отключаем FK проверки на время импорта
        $local->statement('SET FOREIGN_KEY_CHECKS=0');
        
        try {
            $lastId = 0;
            while (true) {
                $rows = $remote->table('oc_manufacturer_country as mc')
                    ->select($select)
                    ->where('mc.manufacturer_country_id', '>', $lastId)
                    ->orderBy('mc.manufacturer_country_id')
                    ->limit($chunkSize)
                    ->get();
                
                if ($rows->isEmpty()) {
                    break;
                }
                
                $prepared = [];
                $ids = [];
                foreach ($rows as $row) {
                    $prepared[] = [
                        'id' => (int) $row->manufacturer_country_id,
                        'name' => (string) $row->country,
                        'flag_image' => $row->flag !== null ? (string) $row->flag : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $ids[] = (int) $row->manufacturer_country_id;
                }
                
                $existingIds = $local->table('countries')->whereIn('id', $ids)->pluck('id')->all();
                $existingSet = array_flip($existingIds);
                
                $toInsert = [];
                $toUpdate = [];
                foreach ($prepared as $item) {
                    if (isset($existingSet[$item['id']])) {
                        $toUpdate[] = [
                            'id' => $item['id'],
                            'name' => $item['name'],
                            'flag_image' => $item['flag_image'],
                            'updated_at' => $item['updated_at'],
                        ];
                    } else {
                        $toInsert[] = $item;
                    }
                }
                
                $local->table('countries')->upsert(
                    array_merge($toInsert, $toUpdate),
                    ['id']
                );
                
                $totalInserted += count($toInsert);
                $totalUpdated += count($toUpdate);
                $totalProcessed += count($rows);
                $this->info("Страны: обработано {$totalProcessed} (вставлено: {$totalInserted}, обновлено: {$totalUpdated})");
                
                $lastId = max(array_column($rows->toArray(), 'manufacturer_country_id'));
            }
            
            $this->info("Импорт стран завершён. Обработано: {$totalProcessed}, вставлено: {$totalInserted}, обновлено: {$totalUpdated}");
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта стран: ' . $e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
    
    private function importManufacturers()
    {
        $this->info('Импорт производителей из oc_manufacturer → manufacturers');
        
        $remote = DB::connection('selectel');
        $local = DB::connection();
        
        $languageId = (int) env('DB_SELECTEL_LANGUAGE_ID', 1);
        
        // Поля и маппинг из oc_manufacturer → manufacturers
        $select = [
            'm.manufacturer_id as manufacturer_id',
            'm.name as name',
            'md.description as description',
            'm.image as image',
            'm.status as status',
            'm.sort_order as sort_order',
            'm.manufacturer_country_id as country_id',
        ];
        
        $chunkSize = 1000;
        $totalProcessed = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $now = now();
        
        // Отключаем FK проверки на время импорта
        $local->statement('SET FOREIGN_KEY_CHECKS=0');
        
        try {
            $lastId = 0;
            while (true) {
                $rows = $remote->table('oc_manufacturer as m')
                    ->leftJoin('oc_manufacturer_description as md', function ($join) use ($languageId) {
                        $join->on('md.manufacturer_id', '=', 'm.manufacturer_id')
                            ->where('md.language_id', '=', $languageId);
                    })
                    ->select($select)
                    ->where('m.manufacturer_id', '>', $lastId)
                    ->orderBy('m.manufacturer_id')
                    ->limit($chunkSize)
                    ->get();
                
                if ($rows->isEmpty()) {
                    break;
                }
                
                $prepared = [];
                $ids = [];
                foreach ($rows as $row) {
                    $prepared[] = [
                        'id' => (int) $row->manufacturer_id,
                        'name' => (string) $row->name,
                        'description' => $row->description !== null ? (string) $row->description : null,
                        'image' => $row->image !== null ? (string) $row->image : null,
                        'status' => (bool) $row->status,
                        'sort_order' => (int) ($row->sort_order ?? 0),
                        'country_id' => $row->country_id !== null ? (int) $row->country_id : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $ids[] = (int) $row->manufacturer_id;
                }
                
                $existingIds = $local->table('manufacturers')->whereIn('id', $ids)->pluck('id')->all();
                $existingSet = array_flip($existingIds);
                
                $toInsert = [];
                $toUpdate = [];
                foreach ($prepared as $item) {
                    if (isset($existingSet[$item['id']])) {
                        $toUpdate[] = [
                            'id' => $item['id'],
                            'name' => $item['name'],
                            'description' => $item['description'],
                            'image' => $item['image'],
                            'status' => $item['status'],
                            'sort_order' => $item['sort_order'],
                            'country_id' => $item['country_id'],
                            'updated_at' => $item['updated_at'],
                        ];
                    } else {
                        $toInsert[] = $item;
                    }
                }
                
                $local->table('manufacturers')->upsert(
                    array_merge($toInsert, $toUpdate),
                    ['id'],
                    [
                        'name', 'description', 'image', 'status', 'sort_order', 'country_id', 'updated_at',
                    ]
                );
                
                $totalInserted += count($toInsert);
                $totalUpdated += count($toUpdate);
                $totalProcessed += count($rows);
                $this->info("Производители: обработано {$totalProcessed} (вставлено: {$totalInserted}, обновлено: {$totalUpdated})");
                
                $lastId = max(array_column($rows->toArray(), 'manufacturer_id'));
            }
            
            $this->info("Импорт производителей завершён. Обработано: {$totalProcessed}, вставлено: {$totalInserted}, обновлено: {$totalUpdated}");
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта производителей: ' . $e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
    
    private function importSeries()
    {
        $this->info('Импорт серий из oc_series_group → series');
        
        $remote = DB::connection('selectel');
        $local = DB::connection();
        
        // Поля и маппинг из oc_series_group → series
        $select = [
            'sg.series_group_id as series_group_id',
            'sg.name as name',
            'sg.image as image',
            'sg.sort_order as sort_order',
            'sg.manufacturer_id as manufacturer_id',
        ];
        
        $chunkSize = 1000;
        $totalProcessed = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $now = now();
        
        // Отключаем FK проверки на время импорта
        $local->statement('SET FOREIGN_KEY_CHECKS=0');
        
        try {
            $lastId = 0;
            while (true) {
                $rows = $remote->table('oc_series_group as sg')
                    ->select($select)
                    ->where('sg.series_group_id', '>', $lastId)
                    ->orderBy('sg.series_group_id')
                    ->limit($chunkSize)
                    ->get();
                
                if ($rows->isEmpty()) {
                    break;
                }
                
                $prepared = [];
                $ids = [];
                foreach ($rows as $row) {
                    $prepared[] = [
                        'id' => (int) $row->series_group_id,
                        'name' => (string) $row->name,
                        'image' => $row->image !== null ? (string) $row->image : null,
                        'status' => true, // По умолчанию активная
                        'sort_order' => (int) ($row->sort_order ?? 0),
                        'manufacturer_id' => $row->manufacturer_id !== null ? (int) $row->manufacturer_id : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $ids[] = (int) $row->series_group_id;
                }
                
                $existingIds = $local->table('series')->whereIn('id', $ids)->pluck('id')->all();
                $existingSet = array_flip($existingIds);
                
                $toInsert = [];
                $toUpdate = [];
                foreach ($prepared as $item) {
                    if (isset($existingSet[$item['id']])) {
                        $toUpdate[] = [
                            'id' => $item['id'],
                            'name' => $item['name'],
                            'image' => $item['image'],
                            'status' => $item['status'],
                            'sort_order' => $item['sort_order'],
                            'manufacturer_id' => $item['manufacturer_id'],
                            'updated_at' => $item['updated_at'],
                        ];
                    } else {
                        $toInsert[] = $item;
                    }
                }
                
                $local->table('series')->upsert(
                    array_merge($toInsert, $toUpdate),
                    ['id'],
                    [
                        'name', 'image', 'status', 'sort_order', 'manufacturer_id', 'updated_at',
                    ]
                );
                
                $totalInserted += count($toInsert);
                $totalUpdated += count($toUpdate);
                $totalProcessed += count($rows);
                $this->info("Серии: обработано {$totalProcessed} (вставлено: {$totalInserted}, обновлено: {$totalUpdated})");
                
                $lastId = max(array_column($rows->toArray(), 'series_group_id'));
            }
            
            $this->info("Импорт серий завершён. Обработано: {$totalProcessed}, вставлено: {$totalInserted}, обновлено: {$totalUpdated}");
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта серий: ' . $e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
    
    private function importProducts()
    {
        $this->info('Импорт продуктов из удалённой БД (selectel) → локальную products');

        $remote = DB::connection('selectel');
        $local = DB::connection();

        // Поля и маппинг из oc_product → products (+ имя из oc_product_description по language_id)
        $languageId = (int) env('DB_SELECTEL_LANGUAGE_ID', 1);
        $select = [
            'p.product_id as product_id',
            'p.model as sku',
            'p.sku as sku_org',
            'pd.name as name',
            'p.upc as upc',
            'p.price as price',
            'p.image as main_image',
            'p.quantity_store as quantity',
            'p.remote_store as quantity_remote',
            'p.remote_store_days as quantity_days',
            'p.manufacturer_id as manufacturer_id',
            'p.series_group_id as series_id',
        ];

        $chunkSize = 2000;
        $totalProcessed = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $totalIgnored = 0;
        $now = now();

        // Отключаем FK проверки на время импорта (MySQL)
        $local->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $lastId = 0;
            while (true) {
                $rows = $remote->table('oc_product as p')
                    ->leftJoin('oc_product_description as pd', function ($join) use ($languageId) {
                        $join->on('pd.product_id', '=', 'p.product_id')
                            ->where('pd.language_id', '=', $languageId);
                    })
                    ->select($select)
                    ->where('p.product_id', '>', $lastId)
                    ->orderBy('p.product_id')
                    ->limit($chunkSize)
                    ->get();

                if ($rows->isEmpty()) {
                    break;
                }

                $prepared = [];
                $ids = [];
                foreach ($rows as $row) {
                    $prepared[] = [
                        'id' => (int) $row->product_id,
                        'name' => $row->name !== null ? (string) $row->name : null,
                        'sku' => (string) $row->sku,
                        'sku_org' => (string) $row->sku_org,
                        'upc' => $row->upc !== null ? (string) $row->upc : null,
                        'vat_rate' => 0.2,
                        'price' => $row->price,
                        'main_image' => $row->main_image !== null ? (string) $row->main_image : null,
                        'quantity' => (int) ($row->quantity ?? 0),
                        'quantity_remote' => (int) ($row->quantity_remote ?? 0),
                        'quantity_days' => $row->quantity_days !== null ? (int) $row->quantity_days : null,
                        'manufacturer_id' => $row->manufacturer_id !== null ? (int) $row->manufacturer_id : null,
                        'series_id' => $row->series_id !== null ? (int) $row->series_id : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $ids[] = (int) $row->product_id;
                }

                $existingIds = $local->table('products')->whereIn('id', $ids)->pluck('id')->all();
                $existingSet = array_flip($existingIds);

                $toInsert = [];
                $toUpdate = [];
                foreach ($prepared as $item) {
                    if (isset($existingSet[$item['id']])) {
                        $toUpdate[] = [
                            'id' => $item['id'],
                            'sku' => $item['sku'],
                            'sku_org' => $item['sku_org'],
                            'upc' => $item['upc'],
                            'vat_rate' => $item['vat_rate'],
                            'price' => $item['price'],
                            'main_image' => $item['main_image'],
                            'quantity' => $item['quantity'],
                            'quantity_remote' => $item['quantity_remote'],
                            'quantity_days' => $item['quantity_days'],
                            'manufacturer_id' => $item['manufacturer_id'],
                            'series_id' => $item['series_id'],
                            'updated_at' => $item['updated_at'],
                            'name' => $item['name'],
                        ];
                    } else {
                        $toInsert[] = $item;
                    }
                }

                $local->table('products')->upsert(
                    array_merge($toInsert, $toUpdate),
                    ['id'],
                    [
                        'name', 'sku', 'sku_org', 'upc', 'vat_rate', 'price', 'main_image',
                        'quantity', 'quantity_remote', 'quantity_days',
                        'manufacturer_id', 'series_id', 'updated_at',
                    ]
                );

                $totalInserted += count($toInsert);
                $totalUpdated += count($toUpdate);
                $totalProcessed += count($rows);
                $this->info("Обработано: {$totalProcessed} (вставлено: {$totalInserted}, обновлено: {$totalUpdated})");
                
                $lastId = max(array_column($rows->toArray(), 'product_id'));
            }

            $this->info("Импорт продуктов завершён. Обработано: {$totalProcessed}, вставлено: {$totalInserted}, обновлено: {$totalUpdated}");
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта продуктов: ' . $e->getMessage());
            report($e);
            throw $e;
        }
    }
}
