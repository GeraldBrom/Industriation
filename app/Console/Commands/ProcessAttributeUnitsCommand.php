<?php

namespace App\Console\Commands;

use App\Models\ProductAttributeValue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessAttributeUnitsCommand extends Command
{
    protected $signature = 'attributes:process-units 
                            {--dry-run : Показать что будет изменено без выполнения}
                            {--limit=100 : Количество записей для обработки за раз}
                            {--show-examples : Показать примеры записей перед обработкой}';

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
        // Поддерживаем значения с плюсом и минусом: +40°C, -40°C, 25 кг, +40 °C и т.д.
        $query = ProductAttributeValue::whereRaw("
            `value` REGEXP '^[+-]?[0-9]+(\\\\.[0-9]+)?[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
        ")->where(function ($q) {
            $q->whereNull('unit')->orWhere('unit', '')->orWhere('unit', ' ');
        });

        $totalCount = $query->count();
        $this->info("📊 Найдено записей для обработки: {$totalCount}");

        if ($totalCount === 0) {
            $this->info('✅ Нет записей для обработки');
            return 0;
        }

        // Показываем примеры, если указан флаг
        if ($this->option('show-examples')) {
            $this->showExamples();
        }

        $processed = 0;
        $updated = 0;
        $errors = 0;
        $batchCount = 0;

        // Создаем прогрессбар без определенного максимума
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
            
            // Каждые 10 батчей пересчитываем оставшиеся записи для корректного прогрессбара
            if ($batchCount % 10 === 0) {
                $remaining = ProductAttributeValue::whereRaw("
                    `value` REGEXP '^[+-]?[0-9]+(\\\\.[0-9]+)?[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
                ")->where(function ($q) {
                    $q->whereNull('unit')->orWhere('unit', '')->orWhere('unit', ' ');
                })->count();
                
                // Обновляем максимум прогрессбара на основе фактически оставшихся + уже обработанных
                $progressBar->setMaxSteps($processed + $remaining);
            }

            foreach ($currentBatch as $value) {
                $processed++;
                $progressBar->advance();
                
                try {
                    $extractedUnit = $this->extractUnit($value->value);
                    
                    if ($extractedUnit) {
                        $cleanValue = $this->cleanValue($value->value, $extractedUnit);
                        
                        if (!$isDryRun) {
                            // Обновляем unit и записываем числовое значение в value_from
                            $value->update([
                                'unit' => $extractedUnit,
                                'value_from' => $cleanValue
                            ]);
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

            // Небольшая пауза между батчами для снижения нагрузки
            usleep(10000); // 10ms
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

        return 0;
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
}