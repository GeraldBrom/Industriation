<?php

namespace App\Console\Commands;

use App\Models\ProductAttributeValue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessAttributeUnitsCommand extends Command
{
    protected $signature = 'attributes:process-units 
                            {--dry-run : Показать что будет изменено без выполнения}
                            {--limit=100 : Количество записей для обработки за раз}';

    protected $description = 'Извлекает единицы измерений из значений атрибутов и заполняет поля unit и value_from';

    public function handle()
    {
        $this->info('🔧 Обработка единиц измерений для значений атрибутов...');
        $this->newLine();

        $isDryRun = $this->option('dry-run');
        $limit = (int) $this->option('limit');

        if ($isDryRun) {
            $this->warn('⚠️  РЕЖИМ ПРЕДВАРИТЕЛЬНОГО ПРОСМОТРА - изменения НЕ будут сохранены');
            $this->newLine();
        }

        // Получаем записи со значениями, содержащими единицы измерений, но без заполненного unit
        $query = ProductAttributeValue::whereRaw("
            `value` REGEXP '^[0-9]+(\\\\.[0-9]+)?[[:space:]][а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
        ")->where(function ($q) {
            $q->whereNull('unit')->orWhere('unit', '')->orWhere('unit', ' ');
        });

        $totalCount = $query->count();
        $this->info("📊 Найдено записей для обработки: {$totalCount}");

        if ($totalCount === 0) {
            $this->info('✅ Нет записей для обработки');
            return 0;
        }

        $processed = 0;
        $updated = 0;
        $errors = 0;

        // Обрабатываем записи порциями
        $query->chunk($limit, function ($values) use ($isDryRun, &$processed, &$updated, &$errors, $totalCount) {
            foreach ($values as $value) {
                $processed++;
                
                // Показываем прогресс каждые 50 записей
                if ($processed % 50 === 0) {
                    $percentage = round(($processed / $totalCount) * 100, 1);
                    $this->info("📊 Обработано: {$processed}/{$totalCount} ({$percentage}%)");
                }
                
                try {
                    $extractedUnit = $this->extractUnit($value->value);
                    
                    if ($extractedUnit) {
                        $cleanValue = $this->cleanValue($value->value, $extractedUnit);
                        
                        if ($isDryRun) {
                            $this->line("📝 ID: {$value->id} | '{$value->value}' → value_from: '{$cleanValue}', unit: '{$extractedUnit}'");
                        } else {
                            $originalValue = $value->value;
                            
                            // Обновляем unit и записываем числовое значение в value_from
                            $value->update([
                                'unit' => $extractedUnit,
                                'value_from' => $cleanValue
                            ]);
                            
                            $this->line("✅ ID: {$value->id} | '{$originalValue}' → value_from: '{$cleanValue}', unit: '{$extractedUnit}'");
                        }
                        $updated++;
                    } else {
                        $this->line("⚠️  ID: {$value->id} | Не удалось извлечь единицу: '{$value->value}'");
                    }
                } catch (\Exception $e) {
                    $errors++;
                    $this->error("❌ ID: {$value->id}, Ошибка: {$e->getMessage()}");
                }
            }
        });

        $this->newLine();
        $this->info("📈 Результаты обработки:");
        $this->info("   • Обработано записей: {$processed}");
        $this->info("   • Обновлено: {$updated}");
        $this->info("   • Ошибок: {$errors}");

        if ($isDryRun && $updated > 0) {
            $this->newLine();
            $this->info('💡 Для выполнения изменений запустите команду без флага --dry-run');
        }

        return 0;
    }

    /**
     * Извлекает единицу измерения из значения
     */
    protected function extractUnit(string $value): ?string
    {
        // Паттерн для поиска числа + пробел + единица измерения
        if (preg_match('/^([0-9]+(?:\.[0-9]+)?)\s+([а-яА-Яa-zA-Z\/\*\(\)°]{1,6})$/u', $value, $matches)) {
            return trim($matches[2]);
        }

        return null;
    }

    /**
     * Очищает значение от единицы измерения, оставляя только число
     */
    protected function cleanValue(string $value, string $unit): string
    {
        // Удаляем единицу измерения и пробелы, оставляя только число
        $cleanValue = str_replace($unit, '', $value);
        return trim($cleanValue);
    }

    /**
     * Показывает примеры записей для обработки
     */
    protected function showExamples(): void
    {
        $this->info('📋 Примеры записей, которые будут обработаны:');
        
        $examples = ProductAttributeValue::whereRaw("
            `value` REGEXP '^[0-9]+(\\\\.[0-9]+)?[[:space:]][а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
        ")->limit(5)->get(['id', 'value']);

        foreach ($examples as $example) {
            $unit = $this->extractUnit($example->value);
            $cleanValue = $this->cleanValue($example->value, $unit);
            $this->line("   • ID: {$example->id}: '{$example->value}' → value_from: '{$cleanValue}', unit: '{$unit}'");
        }
        
        $this->newLine();
    }
}