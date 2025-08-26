<?php

namespace App\Console\Commands;

use App\Models\ProductFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProductFileImport extends Command
{
    protected $signature = 'product_file_import';

    protected $description = 'Импорт файлов продуктов из таблицы oc_product_file';

    public function handle()
    {
        ini_set('memory_limit', '3G');

        $this->info('Импорт файлов продуктов из таблицы oc_product_file');

        $count = 0;
        DB::connection('selectel')->table('oc_product_file')
            ->orderBy('product_file_id')
            ->chunk(5000, function ($files) use (&$count) {
                $batch = [];
                foreach ($files as $file) {
                    $batch[] = [
                        'id'         => $file->product_file_id,
                        'product_id' => $file->product_id,
                        'name'       => $file->name,
                        'image'      => $file->image,
                        'file'       => $file->file,
                    ];
                    $count++;
                }

                ProductFile::upsert($batch,
                    ['id'],
                    ['product_id', 'name', 'image', 'file']);
                unset($batch);
                echo "Выполнено: {$count}" . PHP_EOL;
            });

        echo "Импорт изображений завершен. Кол-во изображений: " . $count . PHP_EOL;

        echo "Конец скрипта";
    }
}
