<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class NameSeparation extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'name_separation {--chunk=2000 : Размер порции для обработки} {--json : Экспорт в JSON} {--excel : Экспорт в Excel} {--csv : Экспорт в CSV}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Получение всех товаров из базы Selectel (oc_product + oc_product_description)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Получаем все товары сразу в коллекцию
        $selectel_products = DB::connection('selectel')
            ->table('oc_product as p')
            ->join('oc_product_description as pd', 'p.product_id', '=', 'pd.product_id')
            ->leftJoin('oc_manufacturer as m', 'p.manufacturer_id', '=', 'm.manufacturer_id')
            ->select([
                'p.product_id',
                'p.model',
                'pd.name',
                'm.name as manufacturer'
            ])
            ->where('p.status', 1)
            ->orderBy('p.product_id')
            ->get();
        
        // dd($selectel_products[0]);
        
        // Коллекции для товаров
        $matched_products = collect();
        $not_matched_products = collect();
        
        // Обрабатываем каждый товар
        $selectel_products->each(function ($product) use (&$matched_products, &$not_matched_products) {
            // Проверяем есть ли название и производитель
            if (empty(trim($product->name)) || empty($product->manufacturer)) {
                $not_matched_products->push($product);
                return;
            }
            
            $name = trim($product->name);
            $manufacturer = $product->manufacturer;
            
            // Создаем регулярное выражение с подстановкой производителя
            $pattern = '/^([а-яА-ЯёЁ\s,\/-]+?)\s*(' . preg_quote($manufacturer, '/') . ')\s*(.+?)(?:\s+((?:\d+[.,]?\d*[хxХX]){2}\d+[.,]?\d*.*))?$/u';
            
            // Проверяем соответствие регулярке
            if (preg_match($pattern, $name, $matches)) {
                // Добавляем поля для карманов
                $product->pocket_1 = isset($matches[1]) ? trim($matches[1]) : '';
                $product->pocket_2 = isset($matches[2]) ? trim($matches[2]) : '';
                $product->pocket_3 = isset($matches[3]) ? trim($matches[3]) : '';
                $product->pocket_4 = isset($matches[4]) ? trim($matches[4]) : '';
                
                // Добавляем товар в коллекцию найденных
                $matched_products->push($product);
            } else {
                // Добавляем товар в коллекцию ненайденных
                $not_matched_products->push($product);
            }
        });
        
        // Экспортируем данные в зависимости от опций
        $this->exportData($matched_products, $not_matched_products);
        
    }
    
    /**
     * Экспорт данных в различные форматы
     */
    protected function exportData(Collection $matched_products, Collection $not_matched_products): void
    {
        $timestamp = now()->format('Y-m-d_H-i-s');
        
        // Создаем структуру папок
        $this->createDirectories();
        
        // Подготавливаем данные для экспорта
        $matched_data = $this->prepareDataForExport($matched_products, true);
        $not_matched_data = $this->prepareDataForExport($not_matched_products, false);
        
        // Экспорт в JSON
        if ($this->option('json')) {
            $this->exportToJson($matched_data, $not_matched_data, $timestamp);
        }
        
        // Экспорт в CSV
        if ($this->option('csv')) {
            $this->exportToCsv($matched_data, $not_matched_data, $timestamp);
        }
        
        // Экспорт в Excel
        if ($this->option('excel')) {
            $this->exportToExcel($matched_data, $not_matched_data, $timestamp);
        }
        
        // Если не указаны опции экспорта, просто выводим статистику
        if (!$this->option('json') && !$this->option('csv') && !$this->option('excel')) {
            $this->info("Найдено товаров: " . $matched_products->count());
            $this->info("Не найдено товаров: " . $not_matched_products->count());
        }
    }
    
    /**
     * Создание структуры папок
     */
    protected function createDirectories(): void
    {
        $directories = ['json', 'csv', 'excel'];
        
        foreach ($directories as $dir) {
            Storage::disk('local')->makeDirectory("name_separation/{$dir}");
        }
    }
    
    /**
     * Подготовка данных для экспорта
     */
    protected function prepareDataForExport(Collection $products, bool $withPockets = false): array
    {
        return $products->map(function ($product) use ($withPockets) {
            $data = [
                'product_id' => $product->product_id,
                'model' => $product->model ?? '',
                'name' => $product->name ?? '',
            ];
            
            if ($withPockets) {
                $data['pocket_1'] = $product->pocket_1 ?? '';
                $data['pocket_2'] = $product->pocket_2 ?? '';
                $data['pocket_3'] = $product->pocket_3 ?? '';
                $data['pocket_4'] = $product->pocket_4 ?? '';
            } else {
                $data['pocket_1'] = '';
                $data['pocket_2'] = '';
                $data['pocket_3'] = '';
                $data['pocket_4'] = '';
            }
            
            return $data;
        })->toArray();
    }
    
    /**
     * Экспорт в JSON
     */
    protected function exportToJson(array $matched_data, array $not_matched_data, string $timestamp): void
    {
        // Найденные товары
        $matchedJson = json_encode($matched_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        Storage::disk('local')->put("name_separation/json/matched_products_{$timestamp}.json", $matchedJson);
        
        // Ненайденные товары
        $notMatchedJson = json_encode($not_matched_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        Storage::disk('local')->put("name_separation/json/not_matched_products_{$timestamp}.json", $notMatchedJson);
        
        $this->info("JSON файлы созданы в storage/app/name_separation/json/");
    }
    
    /**
     * Экспорт в CSV
     */
    protected function exportToCsv(array $matched_data, array $not_matched_data, string $timestamp): void
    {
        $headers = ['product_id', 'model', 'name', 'pocket_1', 'pocket_2', 'pocket_3', 'pocket_4'];
        
        // Найденные товары
        $matchedCsv = $this->arrayToCsv($matched_data, $headers);
        Storage::disk('local')->put("name_separation/csv/matched_products_{$timestamp}.csv", $matchedCsv);
        
        // Ненайденные товары
        $notMatchedCsv = $this->arrayToCsv($not_matched_data, $headers);
        Storage::disk('local')->put("name_separation/csv/not_matched_products_{$timestamp}.csv", $notMatchedCsv);
        
        $this->info("CSV файлы созданы в storage/app/name_separation/csv/");
    }
    
    /**
     * Экспорт в Excel (простой формат CSV с разделителем ;)
     */
    protected function exportToExcel(array $matched_data, array $not_matched_data, string $timestamp): void
    {
        $headers = ['product_id', 'model', 'name', 'pocket_1', 'pocket_2', 'pocket_3', 'pocket_4'];
        
        // Найденные товары
        $matchedExcel = $this->arrayToCsvWithBom($matched_data, $headers, ';');
        Storage::disk('local')->put("name_separation/excel/matched_products_{$timestamp}.csv", $matchedExcel);
        
        // Ненайденные товары
        $notMatchedExcel = $this->arrayToCsvWithBom($not_matched_data, $headers, ';');
        Storage::disk('local')->put("name_separation/excel/not_matched_products_{$timestamp}.csv", $notMatchedExcel);
        
        $this->info("Excel файлы созданы в storage/app/name_separation/excel/");
    }
    
    /**
     * Конвертация массива в CSV
     */
    protected function arrayToCsv(array $data, array $headers, string $delimiter = ','): string
    {
        $output = fopen('php://temp', 'r+');
        
        // Записываем заголовки
        fputcsv($output, $headers, $delimiter);
        
        // Записываем данные
        foreach ($data as $row) {
            fputcsv($output, $row, $delimiter);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return $csv;
    }
    
    /**
     * Конвертация массива в CSV с BOM для Excel
     */
    protected function arrayToCsvWithBom(array $data, array $headers, string $delimiter = ','): string
    {
        $output = fopen('php://temp', 'r+');
        
        // Добавляем BOM для корректного отображения UTF-8 в Excel
        fwrite($output, "\xEF\xBB\xBF");
        
        // Записываем заголовки
        fputcsv($output, $headers, $delimiter);
        
        // Записываем данные
        foreach ($data as $row) {
            fputcsv($output, $row, $delimiter);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return $csv;
    }

}
