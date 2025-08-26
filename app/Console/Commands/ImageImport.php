<?php

namespace App\Console\Commands;

use App\Models\ProductImage;
use App\Models\Category;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImageImport extends Command
{
    protected $signature = 'image_import';

    protected $description = 'Импорт изоюражений для продуктов';

    public function handle()
    {
        ini_set('memory_limit', '3G');

        echo "Импорт изображений продуктов из таблицы oc_product_image" . PHP_EOL;
        $count = 0;
        DB::connection('selectel')->table('oc_product_image')
            ->orderBy('product_image_id')
            ->chunk(10000, function ($images) use (&$count) {
                $batch = [];
                foreach ($images as $image) {
                    $batch[] = [
                        'id'         => $image->product_image_id,
                        'image'      => $image->image,
                        'sort_order' => $image->sort_order,
                        'product_id' => $image->product_id,
                    ];
                    $count++;
                }

                ProductImage::upsert($batch,
                    ['id'],
                    ['image', 'sort_order', 'product_id', 'updated_at']);
                unset($batch);
                echo "Выполнено: {$count}" . PHP_EOL;
            });

        echo "Импорт изображений завершен. Кол-во изображений: " . $count . PHP_EOL;

        // Импорт изображений категорий
        $this->importCategoryImages();

        echo "Конец скрипта";
    }

    /**
     * Импорт изображений категорий из matrix_categories
     */
    private function importCategoryImages(): void
    {
        echo "Импорт изображений категорий из таблицы matrix_categories" . PHP_EOL;
        
        $totalCount = 0;
        $totalUpdated = 0;
        
        // Обрабатываем категории батчами по 1000 записей
        Category::whereNotNull('external_category_id')
            ->chunk(1000, function ($categories) use (&$totalCount, &$totalUpdated) {
                $batchCount = 0;
                $batchUpdated = 0;
                $updateBatch = [];
                
                // Собираем все external_category_id для batch запроса
                $externalIds = $categories->pluck('external_category_id')->toArray();
                
                // Получаем все соответствующие записи из matrix_categories одним запросом
                $matrixCategories = DB::connection('cmspublicdb')
                    ->table('matrix_categories')
                    ->whereIn('external_category_id', $externalIds)
                    ->whereNotNull('image')
                    ->where('image', '!=', '')
                    ->get()
                    ->keyBy('external_category_id');
                
                // Подготавливаем данные для batch обновления
                foreach ($categories as $category) {
                    $batchCount++;
                    
                    if (isset($matrixCategories[$category->external_category_id])) {
                        $matrixCategory = $matrixCategories[$category->external_category_id];
                        
                        $updateBatch[] = [
                            'id' => $category->id,
                            'image' => $matrixCategory->image,
                            'updated_at' => now(),
                        ];
                        
                        $batchUpdated++;
                        echo "Подготовлена к обновлению категория ID: {$category->id}, external_category_id: {$category->external_category_id}, image: {$matrixCategory->image}" . PHP_EOL;
                    }
                }
                
                // Выполняем batch обновление
                if (!empty($updateBatch)) {
                    $ids = array_column($updateBatch, 'id');
                    $now = now();
                    
                    // Строим CASE WHEN для массового обновления
                    $imageCase = 'CASE id ';
                    foreach ($updateBatch as $update) {
                        $imageCase .= "WHEN {$update['id']} THEN '" . addslashes($update['image']) . "' ";
                    }
                    $imageCase .= 'END';
                    
                    DB::table('categories')
                        ->whereIn('id', $ids)
                        ->update([
                            'image' => DB::raw($imageCase),
                            'updated_at' => $now
                        ]);
                }
                
                $totalCount += $batchCount;
                $totalUpdated += $batchUpdated;
                
                echo "Обработан батч: {$batchCount} категорий, обновлено: {$batchUpdated}" . PHP_EOL;
                echo "Общий прогресс: обработано {$totalCount}, обновлено {$totalUpdated}" . PHP_EOL;
            });
        
        echo "Импорт изображений категорий завершен. Обработано: {$totalCount}, обновлено: {$totalUpdated}" . PHP_EOL;
    }
}
