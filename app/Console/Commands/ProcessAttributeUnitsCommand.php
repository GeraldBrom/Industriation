<?php

namespace App\Console\Commands;

use App\Models\ProductAttributeValue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessAttributeUnitsCommand extends Command
{
    protected $signature = 'attributes:process-units 
                            {--dry-run : Показать что будет изменено без выполнения}
                            {--limit=1000 : Количество записей для обработки за раз}
                            {--show-examples : Показать примеры записей перед обработкой}
                            {--clean-value-from : Очистить единицы измерения из поля value_from}';

    protected $description = 'Извлекает единицы измерений из значений атрибутов, заполняет поля unit и value_from, и очищает value_from от единиц измерения (только одиночные значения)';

    public function handle()
    {
        $this->info('🔧 Обработка единиц измерений для значений атрибутов...');
        $this->newLine();

        $isDryRun = $this->option('dry-run');
        $limit = (int) $this->option('limit');
        $cleanValueFrom = $this->option('clean-value-from');

        if ($isDryRun) {
            $this->warn('⚠️  РЕЖИМ ПРЕДВАРИТЕЛЬНОГО ПРОСМОТРА - изменения НЕ будут сохранены');
            $this->newLine();
        }

        // Отладочная информация
        $totalRecords = ProductAttributeValue::count();
        $withValue = ProductAttributeValue::whereNotNull('value')->where('value', '!=', '')->count();
        $withUnit = ProductAttributeValue::whereNotNull('unit')->where('unit', '!=', '')->count();
        $emptyUnit = ProductAttributeValue::where(function ($q) {
            $q->whereNull('unit')->orWhere('unit', '')->orWhere('unit', ' ');
        })->count();

        $this->info("🔍 Отладочная информация:");
        $this->info("   • Всего записей: {$totalRecords}");
        $this->info("   • С непустым value: {$withValue}");
        $this->info("   • С непустым unit: {$withUnit}");
        $this->info("   • С пустым unit: {$emptyUnit}");
        $this->newLine();

        // Получаем записи со значениями, содержащими единицы измерений, но без заполненного unit
        // Поддерживаем значения с плюсом и минусом: +40°C, -40°C, 25 кг, +40 °C и т.д.
        $query = ProductAttributeValue::whereRaw("
            `value` REGEXP '^[+-]?[0-9]+(\\\\.[0-9]+)?[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
        ")->where(function ($q) {
            $q->whereNull('unit')->orWhere('unit', '')->orWhere('unit', ' ');
        });

        $totalCount = $query->count();
        $this->info("📊 Найдено записей для обработки: {$totalCount}");

        if ($totalCount === 0) {
            $this->info('✅ Нет записей для обработки (первый этап)');
            
            // Показываем примеры существующих значений для анализа
            $this->newLine();
            $this->info('🔍 Примеры существующих значений value:');
            $examples = ProductAttributeValue::whereNotNull('value')->where('value', '!=', '')->limit(10)->get(['id', 'value', 'unit']);
            foreach ($examples as $example) {
                $this->line("   • ID: {$example->id}: value='{$example->value}', unit='{$example->unit}'");
            }
            
            $this->newLine();
            $this->info('🔍 Поиск значений с числами и единицами измерения...');
            
            // Ищем значения, которые могут содержать числа с единицами
            $numericExamples = ProductAttributeValue::whereRaw("
                `value` REGEXP '[0-9]'
            ")->whereRaw("
                `value` REGEXP '[а-яА-Яa-zA-Z°]'
            ")->where(function ($q) {
                $q->whereNull('unit')->orWhere('unit', '')->orWhere('unit', ' ');
            })->limit(10)->get(['id', 'value', 'unit']);
            
            if ($numericExamples->count() > 0) {
                $this->info('Найдены значения с числами и буквами:');
                foreach ($numericExamples as $example) {
                    $this->line("   • ID: {$example->id}: value='{$example->value}', unit='{$example->unit}'");
                }
            } else {
                $this->warn('Не найдено значений с числами и единицами измерения');
            }
        } else {
            // Выполняем первый этап только если есть записи для обработки
            $this->processFirstStage($isDryRun, $limit, $totalCount);
        }

        // Второй этап: очистка value_from от единиц измерения (только если указан флаг)
        if ($cleanValueFrom) {
            $this->newLine();
            $this->info('=' . str_repeat('=', 60));
            $this->newLine();

            $cleanValueFromUpdated = $this->processValueFromUnits($isDryRun, $limit);

            if ($isDryRun && $cleanValueFromUpdated > 0) {
                $this->newLine();
                $this->info('💡 Для выполнения изменений запустите команду без флага --dry-run');
            }
        }

        return 0;
    }

    /**
     * Выполняет первый этап обработки - извлечение единиц из value
     */
    protected function processFirstStage(bool $isDryRun, int $limit, int $totalCount): void
    {
        // Показываем примеры, если указан флаг
        if ($this->option('show-examples')) {
            $this->showExamples();
        }

        $processed = 0;
        $updated = 0;
        $errors = 0;
        $batchCount = 0;

        // Создаем прогрессбар
        $progressBar = $this->output->createProgressBar();
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s% %memory:6s%');
        $progressBar->setMaxSteps($totalCount);
        $progressBar->start();

        // Обрабатываем записи в цикле с пересчетом оставшихся
        while (true) {
            // Получаем свежий запрос для текущего батча
            $currentBatch = ProductAttributeValue::whereRaw("
                `value` REGEXP '^[+-]?[0-9]+(\\\\.[0-9]+)?[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
            ")->where(function ($q) {
                $q->whereNull('unit')->orWhere('unit', '')->orWhere('unit', ' ');
            })->limit($limit)
            ->get();

            // Если записей не осталось - завершаем
            if ($currentBatch->isEmpty()) {
                break;
            }

            $batchCount++;
            
            // Каждые 50 батчей пересчитываем оставшиеся записи для корректного прогрессбара
            if ($batchCount % 50 === 0) {
                $remaining = ProductAttributeValue::whereRaw("
                    `value` REGEXP '^[+-]?[0-9]+(\\\\.[0-9]+)?[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
                ")->where(function ($q) {
                    $q->whereNull('unit')->orWhere('unit', '')->orWhere('unit', ' ');
                })->count();
                
                // Обновляем максимум прогрессбара на основе фактически оставшихся + уже обработанных
                $progressBar->setMaxSteps($processed + $remaining);
            }

            // Подготавливаем массив для bulk update
            $bulkUpdates = [];

            foreach ($currentBatch as $value) {
                $processed++;
                $progressBar->advance();
                
                try {
                    $extractedUnit = $this->extractUnit($value->value);
                    
                    if ($extractedUnit) {
                        $cleanValue = $this->cleanValue($value->value, $extractedUnit);
                        
                        if (!$isDryRun) {
                            // Добавляем в массив для bulk update
                            $bulkUpdates[] = [
                                'id' => $value->id,
                                'unit' => $extractedUnit,
                                'value_from' => $cleanValue,
                                'updated_at' => now()
                            ];
                        }
                        $updated++;
                    }
                } catch (\Exception $e) {
                    $errors++;
                    // Логируем ошибку без прерывания прогрессбара
                    $this->newLine();
                    $this->error("❌ ID: {$value->id}, Ошибка: {$e->getMessage()}");
                    $progressBar->display();
                }
            }

            // Выполняем bulk update если есть данные
            if (!empty($bulkUpdates) && !$isDryRun) {
                $this->performBulkUpdate($bulkUpdates);
            }
        }

        // Завершаем прогрессбар на фактически обработанном количестве
        $progressBar->setProgress($processed);
        $progressBar->finish();
        $this->newLine();

        $this->newLine();
        $this->info("📈 Результаты обработки:");
        $this->info("   • Обработано записей: {$processed}");
        $this->info("   • Обновлено: {$updated}");
        $this->info("   • Ошибок: {$errors}");

        if ($isDryRun && $updated > 0) {
            $this->newLine();
            $this->info('💡 Для выполнения изменений запустите команду без флага --dry-run');
        }
    }

    /**
     * Выполняет bulk update для повышения производительности
     */
    protected function performBulkUpdate(array $updates): void
    {
        if (empty($updates)) {
            return;
        }

        // Группируем обновления по 500 записей для оптимальной производительности
        $chunks = array_chunk($updates, 500);
        
        foreach ($chunks as $chunk) {
            $cases = [];
            $ids = [];
            
            foreach ($chunk as $update) {
                $id = $update['id'];
                $unit = addslashes($update['unit']);
                $valueFrom = addslashes($update['value_from']);
                $updatedAt = $update['updated_at'];
                
                $cases['unit'][] = "WHEN {$id} THEN '{$unit}'";
                $cases['value_from'][] = "WHEN {$id} THEN '{$valueFrom}'";
                $cases['updated_at'][] = "WHEN {$id} THEN '{$updatedAt}'";
                $ids[] = $id;
            }
            
            $idsString = implode(',', $ids);
            $unitCases = implode(' ', $cases['unit']);
            $valueFromCases = implode(' ', $cases['value_from']);
            $updatedAtCases = implode(' ', $cases['updated_at']);
            
            $sql = "
                UPDATE product_attribute_values 
                SET 
                    unit = CASE id {$unitCases} END,
                    value_from = CASE id {$valueFromCases} END,
                    updated_at = CASE id {$updatedAtCases} END
                WHERE id IN ({$idsString})
            ";
            
            DB::statement($sql);
        }
    }

    /**
     * Обрабатывает поле value_from, очищая его от единиц измерения (только одиночные значения)
     */
    protected function processValueFromUnits(bool $isDryRun, int $limit): int
    {
        $this->info('🧹 Очистка единиц измерения из поля value_from (только одиночные значения)...');
        $this->newLine();

        // Получаем записи где value_from содержит СТРОГО одиночные значения: знак(опционально) + число + пробел(опционально) + единица измерения + конец строки
        // И где unit уже заполнен (после первого этапа обработки)
        $query = ProductAttributeValue::whereRaw("
            `value_from` REGEXP '^[+-]?[0-9]+(\\\\.[0-9]+)?[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
        ")->whereNotNull('value_from')->where('value_from', '!=', '');

        $totalCount = $query->count();
        $this->info("📊 Найдено записей для очистки value_from: {$totalCount}");

        if ($totalCount === 0) {
            $this->info('✅ Нет записей для очистки value_from');
            return 0;
        }

        // Показываем примеры, если указан флаг
        if ($this->option('show-examples')) {
            $this->showValueFromExamples();
        }

        $processed = 0;
        $updated = 0;
        $errors = 0;
        $batchCount = 0;

        // Создаем прогрессбар
        $progressBar = $this->output->createProgressBar();
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s% %memory:6s%');
        $progressBar->setMaxSteps($totalCount);
        $progressBar->start();

        // Обрабатываем записи в цикле с пересчетом оставшихся
        while (true) {
            // Получаем свежий запрос для текущего батча
            $currentBatch = ProductAttributeValue::whereRaw("
                `value_from` REGEXP '^[+-]?[0-9]+(\\\\.[0-9]+)?[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
            ")->whereNotNull('value_from')->where('value_from', '!=', '')
            ->whereNotNull('unit')->where('unit', '!=', '')->where('unit', '!=', ' ')->limit($limit)->get();

            // Если записей не осталось - завершаем
            if ($currentBatch->isEmpty()) {
                break;
            }

            $batchCount++;

            // Каждые 50 батчей пересчитываем оставшиеся записи для корректного прогрессбара
            if ($batchCount % 50 === 0) {
                $remaining = ProductAttributeValue::whereRaw("
                    `value_from` REGEXP '^[+-]?[0-9]+(\\\\.[0-9]+)?[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
                ")->whereNotNull('value_from')->where('value_from', '!=', '')
                ->whereNotNull('unit')->where('unit', '!=', '')->where('unit', '!=', ' ')->count();

                // Обновляем максимум прогрессбара на основе фактически оставшихся + уже обработанных
                $progressBar->setMaxSteps($processed + $remaining);
            }

            // Подготавливаем массив для bulk update
            $bulkUpdates = [];
            
            foreach ($currentBatch as $value) {
                $processed++;
                $progressBar->advance();

                try {
                    $extractedUnit = $this->extractUnit($value->value_from);

                    if ($extractedUnit) {
                        $cleanValue = $this->cleanValueFrom($value->value_from);

                        if (!$isDryRun) {
                            // Добавляем в массив для bulk update
                            $bulkUpdates[] = [
                                'id' => $value->id,
                                'value_from' => $cleanValue,
                                'updated_at' => now()
                            ];
                        }
                        $updated++;
                    }
                } catch (\Exception $e) {
                    $errors++;
                    // Логируем ошибку без прерывания прогрессбара
                    $this->newLine();
                    $this->error("❌ ID: {$value->id}, Ошибка: {$e->getMessage()}");
                    $progressBar->display();
                }
            }
            
            // Выполняем bulk update для value_from если есть данные
            if (!empty($bulkUpdates) && !$isDryRun) {
                $this->performBulkUpdateValueFrom($bulkUpdates);
            }
        }

        // Завершаем прогрессбар на фактически обработанном количестве
        $progressBar->setProgress($processed);
        $progressBar->finish();
        $this->newLine();

        $this->newLine();
        $this->info("📈 Результаты очистки value_from:");
        $this->info("   • Обработано записей: {$processed}");
        $this->info("   • Очищено: {$updated}");
        $this->info("   • Ошибок: {$errors}");

        return $updated;
    }

    /**
     * Выполняет bulk update для value_from
     */
    protected function performBulkUpdateValueFrom(array $updates): void
    {
        if (empty($updates)) {
            return;
        }

        // Группируем обновления по 500 записей для оптимальной производительности
        $chunks = array_chunk($updates, 500);
        
        foreach ($chunks as $chunk) {
            $cases = [];
            $ids = [];
            
            foreach ($chunk as $update) {
                $id = $update['id'];
                $valueFrom = addslashes($update['value_from']);
                $updatedAt = $update['updated_at'];
                
                $cases['value_from'][] = "WHEN {$id} THEN '{$valueFrom}'";
                $cases['updated_at'][] = "WHEN {$id} THEN '{$updatedAt}'";
                $ids[] = $id;
            }
            
            $idsString = implode(',', $ids);
            $valueFromCases = implode(' ', $cases['value_from']);
            $updatedAtCases = implode(' ', $cases['updated_at']);
            
            $sql = "
                UPDATE product_attribute_values 
                SET 
                    value_from = CASE id {$valueFromCases} END,
                    updated_at = CASE id {$updatedAtCases} END
                WHERE id IN ({$idsString})
            ";
            
            DB::statement($sql);
        }
    }

    /**
     * Извлекает единицу измерения из значения
     */
    protected function extractUnit(string $value): ?string
    {
        // Паттерн для поиска числа (с возможным знаком +/-) + необязательный пробел + единица измерения
        if (preg_match('/^([+-]?[0-9]+(?:\.[0-9]+)?)\s*([а-яА-Яa-zA-Z\/\*\(\)°]{1,6})$/u', $value, $matches)) {
            return trim($matches[2]);
        }

        return null;
    }

    /**
     * Очищает значение от единицы измерения, оставляя только число
     */
    protected function cleanValue(string $value, string $unit): string
    {
        // Используем регулярное выражение для точного извлечения числовой части
        if (preg_match('/^([+-]?[0-9]+(?:\.[0-9]+)?)\s*[а-яА-Яa-zA-Z\/\*\(\)°]{1,6}$/u', $value, $matches)) {
            return $matches[1];
        }
        
        // Fallback: удаляем единицу измерения и пробелы, оставляя только число
        $cleanValue = str_replace($unit, '', $value);
        return trim($cleanValue);
    }

    /**
     * Очищает value_from от единицы измерения, оставляя только число
     */
    protected function cleanValueFrom(string $valueFrom): string
    {
        // Используем регулярное выражение для точного извлечения числовой части из value_from
        if (preg_match('/^([+-]?[0-9]+(?:\.[0-9]+)?)\s*[а-яА-Яa-zA-Z\/\*\(\)°]{1,6}$/u', $valueFrom, $matches)) {
            return $matches[1];
        }

        // Fallback: если регулярное выражение не сработало, возвращаем оригинальное значение
        // (предполагаем, что оно уже очищено или не содержит единицу измерения)
        return $valueFrom;
    }

    /**
     * Показывает примеры записей для обработки
     */
    protected function showExamples(): void
    {
        $this->info('📋 Примеры записей, которые будут обработаны:');
        
        $examples = ProductAttributeValue::whereRaw("
            `value` REGEXP '^[+-]?[0-9]+(\\\\.[0-9]+)?[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
        ")->where(function ($q) {
            $q->whereNull('unit')->orWhere('unit', '')->orWhere('unit', ' ');
        })->limit(5)->get(['id', 'value']);

        foreach ($examples as $example) {
            $unit = $this->extractUnit($example->value);
            $cleanValue = $this->cleanValue($example->value, $unit);
            $this->line("   • ID: {$example->id}: '{$example->value}' → value_from: '{$cleanValue}', unit: '{$unit}'");
        }
        
        $this->newLine();
    }

    /**
     * Показывает примеры записей value_from для обработки (только одиночные значения)
     */
    protected function showValueFromExamples(): void
    {
        $this->info('📋 Примеры записей value_from с одиночными значениями, которые будут очищены:');

        $examples = ProductAttributeValue::whereRaw("
            `value_from` REGEXP '^[+-]?[0-9]+(\\\\.[0-9]+)?[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
        ")->whereNotNull('value_from')->where('value_from', '!=', '')
        ->whereNotNull('unit')->where('unit', '!=', '')->where('unit', '!=', ' ')->limit(5)->get(['id', 'value_from', 'unit']);

        foreach ($examples as $example) {
            $cleanValue = $this->cleanValueFrom($example->value_from);
            $this->line("   • ID: {$example->id}: '{$example->value_from}' (unit: '{$example->unit}') → value_from: '{$cleanValue}'");
        }
        
        $this->newLine();
    }
}