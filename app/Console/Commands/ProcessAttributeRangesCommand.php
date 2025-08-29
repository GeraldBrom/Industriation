<?php

namespace App\Console\Commands;

use App\Models\ProductAttributeValue;
use Illuminate\Console\Command;

class ProcessAttributeRangesCommand extends Command
{
    protected $signature = 'attributes:process-ranges 
                            {--dry-run : Показать что будет изменено без выполнения}
                            {--limit=100 : Количество записей для обработки за раз}';

    protected $description = 'Разбивает рэнжовые значения атрибутов на value_from, value_to и извлекает единицы измерений';

    public function handle()
    {
        $this->info('🔧 Обработка рэнжовых значений атрибутов...');
        $this->newLine();

        $isDryRun = $this->option('dry-run');
        $limit = (int) $this->option('limit');

        if ($isDryRun) {
            $this->warn('⚠️  РЕЖИМ ПРЕДВАРИТЕЛЬНОГО ПРОСМОТРА - изменения НЕ будут сохранены');
            $this->newLine();
        }

        // Общая статистика до обработки
        $totalWithUnits = \App\Models\ProductAttributeValue::whereRaw("
            `value` REGEXP '^[Оо][Тт][[:space:]]*[+-]?[[:space:]]*[0-9]+[[:space:]]*[Дд][Оо][[:space:]]*[+-]?[[:space:]]*[0-9]+[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
        ")->where(function ($q) {
            $q->whereNull('value_to')->whereNull('unit');
        })->count();

        $totalWithoutUnits = \App\Models\ProductAttributeValue::whereRaw("
            `value` REGEXP '^[Оо][Тт][[:space:]]*[+-]?[[:space:]]*[0-9]+[[:space:]]*[Дд][Оо][[:space:]]*[+-]?[[:space:]]*[0-9]+[[:space:]]*$'
        ")->where(function ($q) {
            $q->whereNull('value_to')->whereNull('unit');
        })->count();

        $totalRecords = $totalWithUnits + $totalWithoutUnits;

        if ($totalRecords === 0) {
            $this->info('✅ Нет записей для обработки');
            return 0;
        }

        $this->info("📈 Статистика обработки:");
        $this->info("   • С единицами измерения: {$totalWithUnits}");
        $this->info("   • Без единиц измерения: {$totalWithoutUnits}");
        $this->info("   • Размер чанка: {$limit}");
        $this->newLine();

        // Обрабатываем рэнжи с единицами измерения
        if ($totalWithUnits > 0) {
            $this->info('🔄 Обработка рэнжей с единицами измерения...');
            $processedWithUnits = $this->processRangesWithUnits($isDryRun, $limit);
        } else {
            $processedWithUnits = ['processed' => 0, 'updated' => 0, 'errors' => 0];
        }

        // Обрабатываем рэнжи без единиц измерения  
        if ($totalWithoutUnits > 0) {
            $this->info('🔄 Обработка рэнжей без единиц измерения...');
            $processedWithoutUnits = $this->processRangesWithoutUnits($isDryRun, $limit);
        } else {
            $processedWithoutUnits = ['processed' => 0, 'updated' => 0, 'errors' => 0];
        }

        $this->info("🎯 Итоговые результаты:");
        $this->info("   • С единицами измерения: {$processedWithUnits['updated']} из {$processedWithUnits['processed']}");
        $this->info("   • Без единиц измерения: {$processedWithoutUnits['updated']} из {$processedWithoutUnits['processed']}");
        $this->info("   • Всего ошибок: " . ($processedWithUnits['errors'] + $processedWithoutUnits['errors']));
        
        $totalProcessed = $processedWithUnits['processed'] + $processedWithoutUnits['processed'];
        $totalUpdated = $processedWithUnits['updated'] + $processedWithoutUnits['updated'];
        
        if ($totalProcessed > 0) {
            $successRate = round(($totalUpdated / $totalProcessed) * 100, 2);
            $this->info("   • Успешность: {$successRate}%");
            
            // Показываем примеры обработанных записей, если обработка была успешной
            if ($totalUpdated > 0 && !$isDryRun) {
                $this->showProcessedExamples();
            }
        }

        if ($isDryRun && ($processedWithUnits['updated'] > 0 || $processedWithoutUnits['updated'] > 0)) {
            $this->newLine();
            $this->info('💡 Для выполнения изменений запустите команду без флага --dry-run');
        }

        return 0;
    }

    /**
     * Обрабатывает рэнжовые значения с единицами измерения
     */
    protected function processRangesWithUnits(bool $isDryRun, int $limit): array
    {
        // Ищем рэнжи с единицами измерения: "От 1 до 5 A", "От -20 до +120 C", "От 2480 до 2840 об/мин"
        $query = ProductAttributeValue::whereRaw("
            `value` REGEXP '^[Оо][Тт][[:space:]]*[+-]?[[:space:]]*[0-9]+[[:space:]]*[Дд][Оо][[:space:]]*[+-]?[[:space:]]*[0-9]+[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
        ")->where(function ($q) {
            // Не обрабатываем записи где уже установлен value_to или unit
            $q->whereNull('value_to')->whereNull('unit');
        });

        return $this->processQuery($query, $limit, $isDryRun, true);
    }

    /**
     * Обрабатывает рэнжовые значения без единиц измерения
     */
    protected function processRangesWithoutUnits(bool $isDryRun, int $limit): array
    {
        // Ищем рэнжи без единиц измерения: "От 1 до 5", "От -20 до 120", "От - 20 до + 120"
        $query = ProductAttributeValue::whereRaw("
            `value` REGEXP '^[Оо][Тт][[:space:]]*[+-]?[[:space:]]*[0-9]+[[:space:]]*[Дд][Оо][[:space:]]*[+-]?[[:space:]]*[0-9]+[[:space:]]*$'
        ")->where(function ($q) {
            // Не обрабатываем записи где уже установлен value_to или unit
            $q->whereNull('value_to')->whereNull('unit');
        });

        return $this->processQuery($query, $limit, $isDryRun, false);
    }

    /**
     * Обрабатывает запрос с записями
     */
    protected function processQuery($query, int $limit, bool $isDryRun, bool $withUnits): array
    {
        $totalCount = $query->count();
        $this->info("📊 Найдено записей для обработки: {$totalCount}");

        if ($totalCount === 0) {
            $this->info('✅ Нет записей для обработки');
            return ['processed' => 0, 'updated' => 0, 'errors' => 0];
        }

        // Получаем все ID записей для обработки ДО начала обработки
        // Это предотвращает проблему с исчезающими записями из-за обновления полей
        $recordIds = $query->pluck('id')->toArray();
        $actualTotal = count($recordIds);
        
        $this->info("🔒 Зафиксировано {$actualTotal} ID записей для обработки");

        $processed = 0;
        $updated = 0;
        $errors = 0;

        // Создаем прогресс-бар с кастомным форматом
        $progressBar = $this->output->createProgressBar($actualTotal);
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s% %memory:6s% | %message%');
        $progressBar->setMessage('Инициализация...');
        
        $this->newLine();
        $progressBar->start();

        $lastExample = null;
        $successCount = 0;
        $lastReportTime = time();

        // Обрабатываем записи по ID порциями
        $chunks = array_chunk($recordIds, $limit);
        
        foreach ($chunks as $chunkIds) {
            $values = ProductAttributeValue::whereIn('id', $chunkIds)->get();
            
            foreach ($values as $value) {
                $processed++;
                
                try {
                    $parseResult = $this->parseRangeValue($value->value, $withUnits);
                    
                    if ($parseResult) {
                        // Сохраняем последний успешный пример
                        $updateInfo = "from:{$parseResult['value_from']} to:{$parseResult['value_to']}";
                        if (!empty($parseResult['unit'])) {
                            $updateInfo .= " unit:{$parseResult['unit']}";
                        }
                        $lastExample = "ID:{$value->id} {$updateInfo}";
                        
                        if (!$isDryRun) {
                            // Подготавливаем данные для обновления
                            $updateData = [
                                'value_from' => $parseResult['value_from'],
                                'value_to' => $parseResult['value_to']
                            ];
                            
                            if (!empty($parseResult['unit'])) {
                                $updateData['unit'] = $parseResult['unit'];
                            }
                            
                            $value->update($updateData);
                        }
                        
                        $updated++;
                        $successCount++;
                    } else {
                        // Запись не подходит под паттерн
                        $lastExample = "⚠️  SKIP ID:{$value->id}";
                    }
                } catch (\Exception $e) {
                    $errors++;
                    // Показываем критические ошибки без нарушения прогресс-бара
                    $lastExample = "❌ ERROR ID:{$value->id}";
                }
                
                // Обновляем сообщение прогресс-бара
                if ($lastExample) {
                    $progressBar->setMessage($lastExample);
                }
                
                // Показываем промежуточную статистику каждые 30 секунд
                if (time() - $lastReportTime >= 30 && $successCount > 0) {
                    $progressBar->clear();
                    $this->line("📊 Промежуточная статистика: {$successCount} успешно обработано, {$errors} ошибок");
                    $lastReportTime = time();
                    $progressBar->display();
                }
                
                $progressBar->advance();
            }
            
            // Очищаем память каждые 1000 записей
            if ($processed % 1000 === 0) {
                gc_collect_cycles();
            }
        }

        $progressBar->setMessage('Завершено!');
        $progressBar->finish();
        $this->newLine(2);

        return ['processed' => $processed, 'updated' => $updated, 'errors' => $errors];
    }

    /**
     * Парсит рэнжовое значение и извлекает from, to и единицу измерения
     */
    protected function parseRangeValue(string $value, bool $withUnits): ?array
    {
        if ($withUnits) {
            // Паттерн для рэнжей с единицами: "От 1 до 5 A", "От -20 до +120 C", "От 2480 до 2840 об/мин"
            if (preg_match('/^[Оо][Тт]\s*([+-]?)\s*(\d+(?:\.\d+)?)\s*[Дд][Оо]\s*([+-]?)\s*(\d+(?:\.\d+)?)\s*([а-яА-Яa-zA-Z\/\*\(\)°]{1,6})$/ui', $value, $matches)) {
                $fromValue = $matches[1] . $matches[2]; // Знак + значение
                $toValue = $matches[3] . $matches[4];   // Знак + значение
                
                return [
                    'value_from' => $fromValue,
                    'value_to' => $toValue,
                    'unit' => trim($matches[5])
                ];
            }
        } else {
            // Паттерн для рэнжей без единиц: "От 1 до 5", "От -20 до 120", "От - 20 до + 120"
            if (preg_match('/^[Оо][Тт]\s*([+-]?)\s*(\d+(?:\.\d+)?)\s*[Дд][Оо]\s*([+-]?)\s*(\d+(?:\.\d+)?)$/ui', $value, $matches)) {
                $fromValue = $matches[1] . $matches[2]; // Знак + значение
                $toValue = $matches[3] . $matches[4];   // Знак + значение
                
                return [
                    'value_from' => $fromValue,
                    'value_to' => $toValue,
                    'unit' => null
                ];
            }
        }

        return null;
    }

    /**
     * Показывает примеры записей для обработки
     */
    protected function showExamples(): void
    {
        $this->info('📋 Примеры записей, которые будут обработаны:');
        $this->newLine();
        
        $this->info('🔹 Рэнжи с единицами измерения:');
        $examplesWithUnits = ProductAttributeValue::whereRaw("
            `value` REGEXP '^[Оо][Тт][[:space:]]*[+-]?[[:space:]]*[0-9]+[[:space:]]*[Дд][Оо][[:space:]]*[+-]?[[:space:]]*[0-9]+[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
        ")->whereNull('value_to')->whereNull('unit')->limit(3)->get(['id', 'value']);

        foreach ($examplesWithUnits as $example) {
            $parsed = $this->parseRangeValue($example->value, true);
            if ($parsed) {
                $this->line("   • ID: {$example->id}: '{$example->value}' → from: {$parsed['value_from']}, to: {$parsed['value_to']}, unit: '{$parsed['unit']}'");
            }
        }
        
        $this->newLine();
        $this->info('🔹 Рэнжи без единиц измерения:');
        $examplesWithoutUnits = ProductAttributeValue::whereRaw("
            `value` REGEXP '^[Оо][Тт][[:space:]]*[+-]?[[:space:]]*[0-9]+[[:space:]]*[Дд][Оо][[:space:]]*[+-]?[[:space:]]*[0-9]+[[:space:]]*$'
        ")->whereNull('value_to')->whereNull('unit')->limit(3)->get(['id', 'value']);

        foreach ($examplesWithoutUnits as $example) {
            $parsed = $this->parseRangeValue($example->value, false);
            if ($parsed) {
                $this->line("   • ID: {$example->id}: '{$example->value}' → from: {$parsed['value_from']}, to: {$parsed['value_to']}");
            }
        }
        
        $this->newLine();
    }

    /**
     * Показывает примеры обработанных записей
     */
    protected function showProcessedExamples(): void
    {
        $this->newLine();
        $this->info('📝 Примеры обработанных записей:');
        
        // Показываем примеры с единицами измерения
        $withUnitsExamples = ProductAttributeValue::whereNotNull('unit')
            ->whereNotNull('value_from')
            ->whereNotNull('value_to')
            ->limit(3)
            ->get(['id', 'value', 'value_from', 'value_to', 'unit']);
            
        if ($withUnitsExamples->count() > 0) {
            $this->line('🔹 С единицами измерения:');
            foreach ($withUnitsExamples as $example) {
                $this->line("   ✅ ID {$example->id}: '{$example->value}' → from: {$example->value_from}, to: {$example->value_to}, unit: {$example->unit}");
            }
        }
        
        // Показываем примеры без единиц измерения
        $withoutUnitsExamples = ProductAttributeValue::whereNull('unit')
            ->whereNotNull('value_from')
            ->whereNotNull('value_to')
            ->limit(3)
            ->get(['id', 'value', 'value_from', 'value_to']);
            
        if ($withoutUnitsExamples->count() > 0) {
            $this->line('🔹 Без единиц измерения:');
            foreach ($withoutUnitsExamples as $example) {
                $this->line("   ✅ ID {$example->id}: '{$example->value}' → from: {$example->value_from}, to: {$example->value_to}");
            }
        }
    }
}
