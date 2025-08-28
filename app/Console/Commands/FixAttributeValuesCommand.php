<?php

namespace App\Console\Commands;

use App\Models\ProductAttributeValue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FixAttributeValuesCommand extends Command
{
    protected $signature = 'attributes:fix-values 
                            {--dry-run : Показать что будет изменено без выполнения}
                            {--limit=100 : Количество записей для обработки за раз}';

    protected $description = 'Исправляет заполненные атрибуты: меняет местами value_from и value для записей с unit';

    public function handle()
    {
        $this->info('🔧 Исправление неправильно заполненных атрибутов...');
        $this->newLine();

        $isDryRun = $this->option('dry-run');
        $limit = (int) $this->option('limit');

        if ($isDryRun) {
            $this->warn('⚠️  РЕЖИМ ПРЕДВАРИТЕЛЬНОГО ПРОСМОТРА - изменения НЕ будут сохранены');
            $this->newLine();
        }

        // Находим записи с заполненным unit, где в value_from находится полное значение с единицей
        $query = ProductAttributeValue::whereNotNull('unit')
            ->where('unit', '!=', '')
            ->where('unit', '!=', ' ')
            ->whereNotNull('value_from')
            ->where('value_from', '!=', '')
            ->whereRaw("value_from REGEXP '^[0-9]+(\\\\.[0-9]+)?[[:space:]][а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'");

        $totalCount = $query->count();
        $this->info("📊 Найдено записей для исправления: {$totalCount}");

        if ($totalCount === 0) {
            $this->info('✅ Нет записей для исправления');
            return 0;
        }

        $processed = 0;
        $fixed = 0;
        $errors = 0;

        // Обрабатываем записи порциями
        $query->chunk($limit, function ($values) use ($isDryRun, &$processed, &$fixed, &$errors, $totalCount) {
            foreach ($values as $value) {
                $processed++;
                
                // Показываем прогресс каждые 50 записей
                if ($processed % 50 === 0) {
                    $percentage = round(($processed / $totalCount) * 100, 1);
                    $this->info("📊 Обработано: {$processed}/{$totalCount} ({$percentage}%)");
                }
                
                try {
                    $originalValueFrom = $value->value_from;
                    $originalValue = $value->value;
                    
                    // Извлекаем чистое числовое значение из value_from
                    $cleanNumericValue = $this->extractNumericValue($originalValueFrom);
                    
                    if ($cleanNumericValue !== null) {
                        if ($isDryRun) {
                            $this->line("📝 ID: {$value->id} | Исправление:");
                            $this->line("     value_from: '{$originalValueFrom}' → '{$cleanNumericValue}'");
                            $this->line("     value: '{$originalValue}' → '{$originalValueFrom}'");
                            $this->line("     unit: '{$value->unit}' (без изменений)");
                        } else {
                            // Меняем местами и исправляем
                            $value->update([
                                'value_from' => $cleanNumericValue,  // Чистое числовое значение
                                'value' => $originalValueFrom        // Полное значение с единицей
                            ]);
                            
                            $this->line("✅ ID: {$value->id} | Исправлено:");
                            $this->line("     value_from: '{$originalValueFrom}' → '{$cleanNumericValue}'");
                            $this->line("     value: '{$originalValue}' → '{$originalValueFrom}'");
                        }
                        $fixed++;
                    } else {
                        $this->line("⚠️  ID: {$value->id} | Не удалось извлечь числовое значение из: '{$originalValueFrom}'");
                    }
                } catch (\Exception $e) {
                    $errors++;
                    $this->error("❌ ID: {$value->id}, Ошибка: {$e->getMessage()}");
                }
            }
        });

        $this->newLine();
        $this->info("📈 Результаты исправления:");
        $this->info("   • Обработано записей: {$processed}");
        $this->info("   • Исправлено: {$fixed}");
        $this->info("   • Ошибок: {$errors}");

        if ($isDryRun && $fixed > 0) {
            $this->newLine();
            $this->info('💡 Для выполнения изменений запустите команду без флага --dry-run');
        }

        return 0;
    }

    /**
     * Извлекает числовое значение из строки с единицей измерения
     */
    protected function extractNumericValue(string $value): ?string
    {
        // Паттерн для поиска числа + пробел + единица измерения
        if (preg_match('/^([0-9]+(?:\.[0-9]+)?)\s+[а-яА-Яa-zA-Z\/\*\(\)°]{1,6}$/u', $value, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }

    /**
     * Показывает примеры записей для исправления
     */
    protected function showExamples(): void
    {
        $this->info('📋 Примеры записей, которые будут исправлены:');
        
        $examples = ProductAttributeValue::whereNotNull('unit')
            ->where('unit', '!=', '')
            ->whereNotNull('value_from')
            ->where('value_from', '!=', '')
            ->whereRaw("value_from REGEXP '^[0-9]+(\\\\.[0-9]+)?[[:space:]][а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'")
            ->limit(5)
            ->get(['id', 'value', 'value_from', 'unit']);

        foreach ($examples as $example) {
            $cleanValue = $this->extractNumericValue($example->value_from);
            $this->line("   • ID: {$example->id}:");
            $this->line("     Текущее: value_from='{$example->value_from}', value='{$example->value}', unit='{$example->unit}'");
            $this->line("     Будет: value_from='{$cleanValue}', value='{$example->value_from}', unit='{$example->unit}'");
        }
        
        $this->newLine();
    }
}