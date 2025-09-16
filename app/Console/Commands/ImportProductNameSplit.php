<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Product;

class ImportProductNameSplit extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'product:import-name-split {file : Абсолютный путь к CSV файлу}
                            {--chunk=1000 : Размер порции для обработки}
                            {--dry-run : Тестовый запуск без сохранения}
                            {--delimiter=, : Разделитель CSV (по умолчанию запятая)}
                            {--encoding=UTF-8 : Кодировка файла}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Импорт разделенных названий товаров из CSV файла в поле name_split таблицы products';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $filePath = $this->argument('file');
        $chunkSize = (int) $this->option('chunk');
        $isDryRun = $this->option('dry-run');
        $delimiter = $this->option('delimiter');
        $encoding = $this->option('encoding');

        // Проверяем существование файла
        if (!file_exists($filePath)) {
            $this->error("❌ Файл не найден: {$filePath}");
            return 1;
        }

        // Проверяем размер файла
        $fileSize = filesize($filePath);
        $fileSizeMb = round($fileSize / 1024 / 1024, 2);
        $this->info("📁 Размер файла: {$fileSizeMb} MB");

        if ($isDryRun) {
            $this->warn("🧪 ТЕСТОВЫЙ РЕЖИМ - данные НЕ будут сохранены в базу данных");
        }

        $this->info("🚀 Начинаем импорт разделенных названий товаров...");
        $this->info("📂 Файл: {$filePath}");
        $this->info("📦 Размер порции: {$chunkSize}");
        $this->info("🔗 Разделитель: '{$delimiter}'");
        $this->info("📝 Кодировка: {$encoding}");

        $startTime = microtime(true);
        $totalProcessed = 0;
        $totalUpdated = 0;
        $totalErrors = 0;
        $totalNotFound = 0;

        try {
            // Открываем файл для чтения
            $handle = fopen($filePath, 'r');
            if (!$handle) {
                $this->error("❌ Не удалось открыть файл для чтения");
                return 1;
            }

            // Читаем заголовок CSV с учетом разделителя
            $header = fgetcsv($handle, 0, $delimiter);
            if (!$header) {
                $this->error("❌ Не удалось прочитать заголовок CSV файла");
                fclose($handle);
                return 1;
            }
            
            // Удаляем BOM из первого элемента заголовка, если он есть
            if (!empty($header[0])) {
                $header[0] = $this->removeBOM($header[0]);
            }

            // Проверяем наличие необходимых колонок
            $requiredColumns = ['product_id', 'model', 'name', 'pocket_1', 'pocket_2', 'pocket_3', 'pocket_4'];
            $missingColumns = array_diff($requiredColumns, $header);
            
            if (!empty($missingColumns)) {
                $this->error("❌ В CSV файле отсутствуют обязательные колонки: " . implode(', ', $missingColumns));
                $this->info("📋 Найденные колонки: " . implode(', ', $header));
                fclose($handle);
                return 1;
            }

            $this->info("✅ Структура CSV файла корректна");
            $this->info("📋 Колонки: " . implode(', ', $header));

            // Создаем индексы колонок для быстрого доступа
            $columnIndexes = array_flip($header);

            $batch = [];
            $lineNumber = 1; // Начинаем с 1, так как заголовок уже прочитан

            // Создаем прогресс бар
            $progressBar = $this->output->createProgressBar();
            $progressBar->setFormat(' %current% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s% %memory:6s%');

            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $lineNumber++;
                $totalProcessed++;

                try {
                    // Извлекаем данные из строки
                    $productId = trim($row[$columnIndexes['product_id']] ?? '');
                    $model = trim($row[$columnIndexes['model']] ?? '');
                    $name = trim($row[$columnIndexes['name']] ?? '');
                    $pocket1 = trim($row[$columnIndexes['pocket_1']] ?? '');
                    $pocket2 = trim($row[$columnIndexes['pocket_2']] ?? '');
                    $pocket3 = trim($row[$columnIndexes['pocket_3']] ?? '');
                    $pocket4 = trim($row[$columnIndexes['pocket_4']] ?? '');

                    // Проверяем обязательные поля
                    if (empty($productId)) {
                        $this->warn("⚠️ Строка {$lineNumber}: пустой product_id, пропускаем");
                        $totalErrors++;
                        continue;
                    }

                    // Формируем массив name_split из непустых значений
                    $nameSplit = array_filter([
                        $pocket1,
                        $pocket2,
                        $pocket3,
                        $pocket4
                    ], function($value) {
                        return !empty($value);
                    });

                    // Если все pocket пустые, пропускаем
                    if (empty($nameSplit)) {
                        $this->warn("⚠️ Строка {$lineNumber}: все pocket поля пустые для product_id {$productId}, пропускаем");
                        $totalErrors++;
                        continue;
                    }

                    // Добавляем в пакет
                    $batch[] = [
                        'product_id' => $productId,
                        'name_split' => $nameSplit,
                        'line_number' => $lineNumber
                    ];

                    // Обрабатываем пакет когда он заполнится
                    if (count($batch) >= $chunkSize) {
                        $result = $this->processBatch($batch, $isDryRun);
                        $totalUpdated += $result['updated'];
                        $totalNotFound += $result['not_found'];
                        $totalErrors += $result['errors'];
                        
                        $batch = [];
                        $progressBar->advance($chunkSize);
                    }

                } catch (\Exception $e) {
                    $this->error("❌ Ошибка обработки строки {$lineNumber}: " . $e->getMessage());
                    Log::error("ImportProductNameSplit: Ошибка строки {$lineNumber}", [
                        'error' => $e->getMessage(),
                        'line' => $lineNumber,
                        'row' => $row
                    ]);
                    $totalErrors++;
                }
            }

            // Обрабатываем оставшиеся записи в пакете
            if (!empty($batch)) {
                $result = $this->processBatch($batch, $isDryRun);
                $totalUpdated += $result['updated'];
                $totalNotFound += $result['not_found'];
                $totalErrors += $result['errors'];
                $progressBar->advance(count($batch));
            }

            fclose($handle);
            $progressBar->finish();

        } catch (\Exception $e) {
            $this->error("❌ Критическая ошибка: " . $e->getMessage());
            Log::error("ImportProductNameSplit: Критическая ошибка", [
                'error' => $e->getMessage(),
                'file' => $filePath
            ]);
            return 1;
        }

        $endTime = microtime(true);
        $executionTime = round($endTime - $startTime, 2);

        // Выводим статистику
        $this->newLine(2);
        $this->info("✅ Импорт завершен!");
        $this->info("📊 Статистика:");
        $this->line("   📝 Обработано строк: " . number_format($totalProcessed));
        $this->line("   ✅ Обновлено товаров: " . number_format($totalUpdated));
        $this->line("   ❓ Товаров не найдено: " . number_format($totalNotFound));
        $this->line("   ❌ Ошибок: " . number_format($totalErrors));
        $this->line("   ⏱️  Время выполнения: {$executionTime} сек");
        
        if ($totalProcessed > 0) {
            $avgTime = round($executionTime / $totalProcessed * 1000, 2);
            $this->line("   📈 Среднее время на запись: {$avgTime} мс");
        }

        if ($isDryRun) {
            $this->warn("🧪 Это был тестовый запуск - данные НЕ были сохранены в базу данных");
        }

        return 0;
    }

    /**
     * Обрабатывает пакет записей
     */
    private function processBatch(array $batch, bool $isDryRun): array
    {
        $updated = 0;
        $notFound = 0;
        $errors = 0;

        try {
            // Получаем все product_id из пакета
            $productIds = array_column($batch, 'product_id');
            
            // Находим существующие товары одним запросом
            $existingProducts = Product::whereIn('ind_product_id', $productIds)
                ->pluck('id', 'ind_product_id')
                ->toArray();

            // Подготавливаем данные для массового обновления
            $updateData = [];
            
            foreach ($batch as $item) {
                $productId = $item['product_id'];
                $nameSplit = $item['name_split'];
                $lineNumber = $item['line_number'];

                if (!isset($existingProducts[$productId])) {
                    $this->warn("⚠️ Строка {$lineNumber}: товар с ind_product_id '{$productId}' не найден");
                    $notFound++;
                    continue;
                }

                $dbProductId = $existingProducts[$productId];
                
                if (!$isDryRun) {
                    $updateData[] = [
                        'id' => $dbProductId,
                        'name_split' => json_encode($nameSplit, JSON_UNESCAPED_UNICODE)
                    ];
                }
                
                $updated++;
            }

            // Выполняем массовое обновление
            if (!$isDryRun && !empty($updateData)) {
                // Используем upsert для эффективного обновления
                $cases = [];
                $ids = [];
                
                foreach ($updateData as $data) {
                    $ids[] = $data['id'];
                    $cases[] = "WHEN {$data['id']} THEN '" . addslashes($data['name_split']) . "'";
                }
                
                if (!empty($cases)) {
                    $idsString = implode(',', $ids);
                    $casesString = implode(' ', $cases);
                    
                    DB::statement("
                        UPDATE products 
                        SET name_split = CASE id {$casesString} END,
                            updated_at = NOW()
                        WHERE id IN ({$idsString})
                    ");
                }
            }

        } catch (\Exception $e) {
            $this->error("❌ Ошибка обработки пакета: " . $e->getMessage());
            Log::error("ImportProductNameSplit: Ошибка обработки пакета", [
                'error' => $e->getMessage(),
                'batch_size' => count($batch)
            ]);
            $errors += count($batch);
        }

        return [
            'updated' => $updated,
            'not_found' => $notFound,
            'errors' => $errors
        ];
    }

    /**
     * Удаляет BOM (Byte Order Mark) из строки
     */
    private function removeBOM(string $text): string
    {
        // UTF-8 BOM
        if (substr($text, 0, 3) === "\xEF\xBB\xBF") {
            return substr($text, 3);
        }
        
        // UTF-16 BE BOM
        if (substr($text, 0, 2) === "\xFE\xFF") {
            return substr($text, 2);
        }
        
        // UTF-16 LE BOM
        if (substr($text, 0, 2) === "\xFF\xFE") {
            return substr($text, 2);
        }
        
        return $text;
    }
}
