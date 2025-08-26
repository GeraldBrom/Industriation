<?php

namespace App\Console\Commands;

use App\Models\ProductImage;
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

        echo "Конец скрипта";
    }
}
