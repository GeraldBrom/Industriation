<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class ProductImport extends Command
{
    protected $signature = 'product_import';

    protected $description = 'Импорт стран, производителей, серий, продуктов, атрибутов продуктов, шаблонов продуктов, групп атрибутов продуктов, значений атрибутов продуктов и элементов шаблонов продуктов из удалённых баз данных';

    public function handle()
    {
        $this->info('Старт импорта стран, производителей, серий и продуктов из удалённой БД (selectel)');
        $this->newLine();
        
        // Сначала импортируем страны
        $this->importCountries();
        $this->newLine();
        
        // Затем импортируем производителей
        $this->importManufacturers();
        $this->newLine();
        
        // Затем импортируем серии
        $this->importSeries();
        $this->newLine();
        
        // Затем импортируем продукты
        // $this->importProducts();
        // $this->newLine();
        
        // Затем импортируем атрибуты продуктов
        $this->importProductAttributes();
        $this->newLine();
        
        // Затем импортируем шаблоны продуктов
        $this->importProductTemplates();
        $this->newLine();
        
        // Затем импортируем группы атрибутов продуктов
        $this->importProductAttributeGroups();
        $this->newLine();
        
        // Затем импортируем значения атрибутов продуктов
        // $this->importProductAttributeValues();
        // $this->newLine();
        
        // Затем импортируем элементы шаблонов продуктов
        $this->importProductTemplateItems();
        $this->newLine();
        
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
            $this->newLine();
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
            $this->newLine();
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
            $this->newLine();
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

        $chunkSize = 3000;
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
            $this->newLine();
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта продуктов: ' . $e->getMessage());
            report($e);
            throw $e;
        }
    }

    private function importProductAttributes()
    {
        $this->info('Импорт атрибутов продуктов из cmspublicdb → product_attributes');

        $remote = DB::connection('cmspublicdb');
        $local = DB::connection();

        // Поля и маппинг из product_attributes → product_attributes
        $select = [
            'pa.id as id',
            'pa.group_id as group_id',
            'pa.name as name',
            'pa.display_name as display_name',
            'pa.alias as alias',
            'pa.type as type',
            'pa.unit as unit',
            'pa.options as options',
            'pa.is_required as is_required',
            'pa.is_filterable as is_filterable',
            'pa.order_index as order_index',
            'pa.priority as priority',
            'pa.annotations as annotations',
            'pa.is_active as is_active',
            'pa.description as description',
            'pa.is_range as is_range',
            'pa.metric_id as metric_id',
            'pa.value_class as value_class',
        ];

        $chunkSize = 3000;
        $totalProcessed = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $now = now();

        // Отключаем FK проверки на время импорта (MySQL)
        $local->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $lastId = 0;
            while (true) {
                $rows = $remote->table('product_attributes as pa')
                    ->select($select)
                    ->where('pa.id', '>', $lastId)
                    ->orderBy('pa.id')
                    ->limit($chunkSize)
                    ->get();

                if ($rows->isEmpty()) {
                    break;
                }

                $prepared = [];
                $ids = [];
                foreach ($rows as $row) {
                    $prepared[] = [
                        'id' => (int) $row->id,
                        'group_id' => $row->group_id !== null ? (int) $row->group_id : null,
                        'name' => (string) $row->name,
                        'display_name' => $row->display_name !== null ? (string) $row->display_name : null,
                        'alias' => $row->alias !== null ? (string) $row->alias : null,
                        'type' => (string) $row->type,
                        'unit' => $row->unit !== null ? (string) $row->unit : null,
                        'options' => $row->options !== null ? $row->options : null,
                        'is_required' => (bool) $row->is_required,
                        'is_filterable' => (bool) $row->is_filterable,
                        'order_index' => (int) ($row->order_index ?? 0),
                        'priority' => (int) ($row->priority ?? 1),
                        'annotations' => $row->annotations !== null ? $row->annotations : null,
                        'is_active' => (bool) $row->is_active,
                        'description' => $row->description !== null ? (string) $row->description : null,
                        'is_range' => (int) ($row->is_range ?? 0),
                        'metric_id' => $row->metric_id !== null ? (int) $row->metric_id : null,
                        'value_class' => $row->value_class !== null ? (string) $row->value_class : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $ids[] = (int) $row->id;
                }

                $existingIds = $local->table('product_attributes')->whereIn('id', $ids)->pluck('id')->all();
                $existingSet = array_flip($existingIds);

                $toInsert = [];
                $toUpdate = [];
                foreach ($prepared as $item) {
                    if (isset($existingSet[$item['id']])) {
                        $toUpdate[] = [
                            'id' => $item['id'],
                            'group_id' => $item['group_id'],
                            'name' => $item['name'],
                            'display_name' => $item['display_name'],
                            'alias' => $item['alias'],
                            'type' => $item['type'],
                            'unit' => $item['unit'],
                            'options' => $item['options'],
                            'is_required' => $item['is_required'],
                            'is_filterable' => $item['is_filterable'],
                            'order_index' => $item['order_index'],
                            'priority' => $item['priority'],
                            'annotations' => $item['annotations'],
                            'is_active' => $item['is_active'],
                            'description' => $item['description'],
                            'is_range' => $item['is_range'],
                            'metric_id' => $item['metric_id'],
                            'value_class' => $item['value_class'],
                            'updated_at' => $item['updated_at'],
                        ];
                    } else {
                        $toInsert[] = $item;
                    }
                }

                $local->table('product_attributes')->upsert(
                    array_merge($toInsert, $toUpdate),
                    ['id'],
                    [
                        'group_id', 'name', 'display_name', 'alias', 'type', 'unit', 'options',
                        'is_required', 'is_filterable', 'order_index', 'priority', 'annotations',
                        'is_active', 'description', 'is_range', 'metric_id', 'value_class', 'updated_at',
                    ]
                );

                $totalInserted += count($toInsert);
                $totalUpdated += count($toUpdate);
                $totalProcessed += count($rows);
                $this->info("Атрибуты продуктов: обработано {$totalProcessed} (вставлено: {$totalInserted}, обновлено: {$totalUpdated})");
                
                $lastId = max(array_column($rows->toArray(), 'id'));
            }

            $this->info("Импорт атрибутов продуктов завершён. Обработано: {$totalProcessed}, вставлено: {$totalInserted}, обновлено: {$totalUpdated}");
            $this->newLine();
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта атрибутов продуктов: ' . $e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
    
    private function importProductTemplates()
    {
        $this->info('Импорт шаблонов продуктов из cmspublicdb → product_templates');

        $remote = DB::connection('cmspublicdb');
        $local = DB::connection();

        // Поля и маппинг из product_templates → product_templates
        $select = [
            'pt.id as id',
            'pt.template_id as template_id',
            'pt.category_id as category_id',
            'pt.type as type',
            'pt.type_value as type_value',
            'pt.values as values',
            'pt.is_active as is_active',
            'pt.last_sync_at as last_sync_at',
            'pt.name as name',
            'pt.user_id as user_id',
            'pt.import_status as import_status',
            'pt.import_error as import_error',
            'pt.import_rows as import_rows',
            'pt.transfer_status as transfer_status',
            'pt.transfer_error as transfer_error',
            'pt.transfer_rows as transfer_rows',
        ];

        $chunkSize = 1000;
        $totalProcessed = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $now = now();

        // Отключаем FK проверки на время импорта (MySQL)
        $local->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $lastId = 0;
            while (true) {
                $rows = $remote->table('product_templates as pt')
                    ->select($select)
                    ->where('pt.id', '>', $lastId)
                    ->orderBy('pt.id')
                    ->limit($chunkSize)
                    ->get();

                if ($rows->isEmpty()) {
                    break;
                }

                $prepared = [];
                $ids = [];
                foreach ($rows as $row) {
                    $prepared[] = [
                        'id' => (int) $row->id,
                        'template_id' => $row->template_id !== null ? (int) $row->template_id : null,
                        'category_id' => $row->category_id !== null ? (int) $row->category_id : null,
                        'type' => $row->type !== null ? (string) $row->type : null,
                        'type_value' => $row->type_value !== null ? (string) $row->type_value : null,
                        'values' => $row->values !== null ? $row->values : null,
                        'is_active' => (bool) $row->is_active,
                        'last_sync_at' => $row->last_sync_at !== null ? $row->last_sync_at : null,
                        'name' => (string) $row->name,
                        'user_id' => (int) $row->user_id,
                        'import_status' => $row->import_status !== null ? (bool) $row->import_status : null,
                        'import_error' => $row->import_error !== null ? (string) $row->import_error : null,
                        'import_rows' => $row->import_rows !== null ? (int) $row->import_rows : null,
                        'transfer_status' => $row->transfer_status !== null ? (bool) $row->transfer_status : null,
                        'transfer_error' => $row->transfer_error !== null ? (string) $row->transfer_error : null,
                        'transfer_rows' => $row->transfer_rows !== null ? (int) $row->transfer_rows : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $ids[] = (int) $row->id;
                }



                $existingIds = $local->table('product_templates')->whereIn('id', $ids)->pluck('id')->all();
                $existingSet = array_flip($existingIds);

                $toInsert = [];
                $toUpdate = [];
                foreach ($prepared as $item) {
                    if (isset($existingSet[$item['id']])) {
                        $toUpdate[] = [
                            'id' => $item['id'],
                            'template_id' => $item['template_id'],
                            'category_id' => $item['category_id'],
                            'type' => $item['type'],
                            'type_value' => $item['type_value'],
                            'values' => $item['values'],
                            'is_active' => $item['is_active'],
                            'last_sync_at' => $item['last_sync_at'],
                            'name' => $item['name'],
                            'user_id' => $item['user_id'],
                            'import_status' => $item['import_status'],
                            'import_error' => $item['import_error'],
                            'import_rows' => $item['import_rows'],
                            'transfer_status' => $item['transfer_status'],
                            'transfer_error' => $item['transfer_error'],
                            'transfer_rows' => $item['transfer_rows'],
                            'updated_at' => $item['updated_at'],
                        ];
                    } else {
                        $toInsert[] = $item;
                    }
                }

                $local->table('product_templates')->upsert(
                    array_merge($toInsert, $toUpdate),
                    ['id'],
                    [
                        'template_id', 'category_id', 'type', 'type_value', 'values', 'is_active', 'last_sync_at',
                        'name', 'user_id', 'import_status', 'import_error', 'import_rows',
                        'transfer_status', 'transfer_error', 'transfer_rows', 'updated_at',
                    ]
                );

                $totalInserted += count($toInsert);
                $totalUpdated += count($toUpdate);
                $totalProcessed += count($rows);
                $this->info("Шаблоны продуктов: обработано {$totalProcessed} (вставлено: {$totalInserted}, обновлено: {$totalUpdated})");
                
                $lastId = max(array_column($rows->toArray(), 'id'));
            }

            $this->info("Импорт шаблонов продуктов завершён. Обработано: {$totalProcessed}, вставлено: {$totalInserted}, обновлено: {$totalUpdated}");
            $this->newLine();
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта шаблонов продуктов: ' . $e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
    
    private function importProductAttributeGroups()
    {
        $this->info('Импорт групп атрибутов продуктов из cmspublicdb → product_attribute_groups');

        $remote = DB::connection('cmspublicdb');
        $local = DB::connection();

        // Поля и маппинг из product_attribute_groups → product_attribute_groups
        $select = [
            'pag.id as id',
            'pag.category_id as category_id',
            'pag.name as name',
            'pag.description as description',
            'pag.order_index as order_index',
            'pag.is_active as is_active',
        ];

        $chunkSize = 1000;
        $totalProcessed = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $now = now();

        // Отключаем FK проверки на время импорта (MySQL)
        $local->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $lastId = 0;
            while (true) {
                $rows = $remote->table('product_attribute_groups as pag')
                    ->select($select)
                    ->where('pag.id', '>', $lastId)
                    ->orderBy('pag.id')
                    ->limit($chunkSize)
                    ->get();

                if ($rows->isEmpty()) {
                    break;
                }

                $prepared = [];
                $ids = [];
                foreach ($rows as $row) {
                    $prepared[] = [
                        'id' => (int) $row->id,
                        'category_id' => $row->category_id !== null ? (int) $row->category_id : null,
                        'name' => (string) $row->name,
                        'description' => $row->description !== null ? (string) $row->description : null,
                        'order_index' => $row->order_index !== null ? (int) $row->order_index : null,
                        'is_active' => (bool) $row->is_active,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $ids[] = (int) $row->id;
                }

                $existingIds = $local->table('product_attribute_groups')->whereIn('id', $ids)->pluck('id')->all();
                $existingSet = array_flip($existingIds);

                $toInsert = [];
                $toUpdate = [];
                foreach ($prepared as $item) {
                    if (isset($existingSet[$item['id']])) {
                        $toUpdate[] = [
                            'id' => $item['id'],
                            'category_id' => $item['category_id'],
                            'name' => $item['name'],
                            'description' => $item['description'],
                            'order_index' => $item['order_index'],
                            'is_active' => $item['is_active'],
                            'updated_at' => $item['updated_at'],
                        ];
                    } else {
                        $toInsert[] = $item;
                    }
                }

                $local->table('product_attribute_groups')->upsert(
                    array_merge($toInsert, $toUpdate),
                    ['id'],
                    [
                        'category_id', 'name', 'description', 'order_index', 'is_active', 'updated_at',
                    ]
                );

                $totalInserted += count($toInsert);
                $totalUpdated += count($toUpdate);
                $totalProcessed += count($rows);
                $this->info("Группы атрибутов продуктов: обработано {$totalProcessed} (вставлено: {$totalInserted}, обновлено: {$totalUpdated})");
                
                $lastId = max(array_column($rows->toArray(), 'id'));
            }

            $this->info("Импорт групп атрибутов продуктов завершён. Обработано: {$totalProcessed}, вставлено: {$totalInserted}, обновлено: {$totalUpdated}");
            $this->newLine();
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта групп атрибутов продуктов: ' . $e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
    
    private function importProductAttributeValues()
    {
        $this->info('Импорт значений атрибутов продуктов из cmspublicdb → product_attribute_values');

        $remote = DB::connection('cmspublicdb');
        $local = DB::connection();

        // Поля и маппинг из product_attribute_values → product_attribute_values
        $select = [
            'pav.id as id',
            'pav.value_from as value_from',
            'pav.value_to as value_to',
            'pav.value_from_id as value_from_id',
            'pav.value_to_id as value_to_id',
            'pav.attribute_id as attribute_id',
            'pav.product_id as product_id',
        ];

        $chunkSize = 5000;
        $totalProcessed = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $now = now();

        // Отключаем FK проверки на время импорта (MySQL)
        $local->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $lastId = 0;
            while (true) {
                $rows = $remote->table('product_attribute_values as pav')
                    ->select($select)
                    ->where('pav.id', '>', $lastId)
                    ->orderBy('pav.id')
                    ->limit($chunkSize)
                    ->get();

                if ($rows->isEmpty()) {
                    break;
                }

                $prepared = [];
                $ids = [];
                foreach ($rows as $row) {
                    $prepared[] = [
                        'id' => (int) $row->id,
                        'value_from' => $row->value_from !== null ? (string) $row->value_from : null,
                        'value_to' => $row->value_to !== null ? (string) $row->value_to : null,
                        'value_from_id' => $row->value_from_id !== null ? (int) $row->value_from_id : null,
                        'value_to_id' => $row->value_to_id !== null ? (int) $row->value_to_id : null,
                        'attribute_id' => (int) $row->attribute_id,
                        'product_id' => (int) $row->product_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $ids[] = (int) $row->id;
                }

                $existingIds = $local->table('product_attribute_values')->whereIn('id', $ids)->pluck('id')->all();
                $existingSet = array_flip($existingIds);

                $toInsert = [];
                $toUpdate = [];
                foreach ($prepared as $item) {
                    if (isset($existingSet[$item['id']])) {
                        $toUpdate[] = [
                            'id' => $item['id'],
                            'value_from' => $item['value_from'],
                            'value_to' => $item['value_to'],
                            'value_from_id' => $item['value_from_id'],
                            'value_to_id' => $item['value_to_id'],
                            'attribute_id' => $item['attribute_id'],
                            'product_id' => $item['product_id'],
                            'updated_at' => $item['updated_at'],
                        ];
                    } else {
                        $toInsert[] = $item;
                    }
                }

                $local->table('product_attribute_values')->upsert(
                    array_merge($toInsert, $toUpdate),
                    ['id'],
                    [
                        'value_from', 'value_to', 'value_from_id', 'value_to_id', 'attribute_id', 'product_id', 'updated_at',
                    ]
                );

                $totalInserted += count($toInsert);
                $totalUpdated += count($toUpdate);
                $totalProcessed += count($rows);
                $this->info("Значения атрибутов продуктов: обработано {$totalProcessed} (вставлено: {$totalInserted}, обновлено: {$totalUpdated})");
                
                $lastId = max(array_column($rows->toArray(), 'id'));
            }

            $this->info("Импорт значений атрибутов продуктов завершён. Обработано: {$totalProcessed}, вставлено: {$totalInserted}, обновлено: {$totalUpdated}");
            $this->newLine();
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта значений атрибутов продуктов: ' . $e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
    
    private function importProductTemplateItems()
    {
        $this->info('Импорт элементов шаблонов продуктов из cmspublicdb → product_template_items');

        $remote = DB::connection('cmspublicdb');
        $local = DB::connection();

        // Поля и маппинг из product_template_items → product_template_items
        $select = [
            'pti.id as id',
            'pti.order as order',
            'pti.attribute_id as attribute_id',
            'pti.attribute_group_id as attribute_group_id',
            'pti.template_id as template_id',
            'pti.is_required as is_required',
            'pti.default_value as default_value',
        ];

        $chunkSize = 1000;
        $totalProcessed = 0;
        $totalInserted = 0;
        $totalUpdated = 0;
        $now = now();

        // Отключаем FK проверки на время импорта (MySQL)
        $local->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $lastId = 0;
            while (true) {
                $rows = $remote->table('product_template_items as pti')
                    ->select($select)
                    ->where('pti.id', '>', $lastId)
                    ->orderBy('pti.id')
                    ->limit($chunkSize)
                    ->get();

                if ($rows->isEmpty()) {
                    break;
                }

                $prepared = [];
                $ids = [];
                foreach ($rows as $row) {
                    $prepared[] = [
                        'id' => (int) $row->id,
                        'order' => $row->order !== null ? (int) $row->order : null,
                        'attribute_id' => (int) $row->attribute_id,
                        'attribute_group_id' => $row->attribute_group_id !== null ? (int) $row->attribute_group_id : null,
                        'template_id' => (int) $row->template_id,
                        'is_required' => (bool) $row->is_required,
                        'default_value' => $row->default_value !== null ? (string) $row->default_value : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    $ids[] = (int) $row->id;
                }

                $existingIds = $local->table('product_template_items')->whereIn('id', $ids)->pluck('id')->all();
                $existingSet = array_flip($existingIds);

                $toInsert = [];
                $toUpdate = [];
                foreach ($prepared as $item) {
                    if (isset($existingSet[$item['id']])) {
                        $toUpdate[] = [
                            'id' => $item['id'],
                            'order' => $item['order'],
                            'attribute_id' => $item['attribute_id'],
                            'attribute_group_id' => $item['attribute_group_id'],
                            'template_id' => $item['template_id'],
                            'is_required' => $item['is_required'],
                            'default_value' => $item['default_value'],
                            'updated_at' => $item['updated_at'],
                        ];
                    } else {
                        $toInsert[] = $item;
                    }
                }

                $local->table('product_template_items')->upsert(
                    array_merge($toInsert, $toUpdate),
                    ['id'],
                    [
                        'order', 'attribute_id', 'attribute_group_id', 'template_id', 'is_required', 'default_value', 'updated_at',
                    ]
                );

                $totalInserted += count($toInsert);
                $totalUpdated += count($toUpdate);
                $totalProcessed += count($rows);
                $this->info("Элементы шаблонов продуктов: обработано {$totalProcessed} (вставлено: {$totalInserted}, обновлено: {$totalUpdated})");
                
                $lastId = max(array_column($rows->toArray(), 'id'));
            }

            $this->info("Импорт элементов шаблонов продуктов завершён. Обработано: {$totalProcessed}, вставлено: {$totalInserted}, обновлено: {$totalUpdated}");
            $this->newLine();
        } catch (\Throwable $e) {
            $this->error('Ошибка импорта элементов шаблонов продуктов: ' . $e->getMessage());
            report($e);
            throw $e;
        } finally {
            // Включаем FK проверки обратно
            $local->statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
}
