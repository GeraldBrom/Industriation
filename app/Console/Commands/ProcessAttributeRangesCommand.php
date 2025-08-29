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
            `value` REGEXP '^от[[:space:]]*[0-9]+[[:space:]]*до[[:space:]]*[0-9]+[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
        ")->where(function ($q) {
            $q->whereNull('value_to')->whereNull('unit');
        })->count();

        $totalWithoutUnits = \App\Models\ProductAttributeValue::whereRaw("
            `value` REGEXP '^от[[:space:]]*[0-9]+[[:space:]]*до[[:space:]]*[0-9]+[[:space:]]*$'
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
        // Ищем рэнжи с единицами измерения: "От 1 до 5 A", "От 2480 до 2840 об/мин"
        $query = ProductAttributeValue::whereRaw("
            `value` REGEXP '^от[[:space:]]*[0-9]+[[:space:]]*до[[:space:]]*[0-9]+[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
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
        // Ищем рэнжи без единиц измерения: "От 1 до 5"
        $query = ProductAttributeValue::whereRaw("
            `value` REGEXP '^от[[:space:]]*[0-9]+[[:space:]]*до[[:space:]]*[0-9]+[[:space:]]*$'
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

        $processed = 0;
        $updated = 0;
        $errors = 0;

        // Создаем прогресс-бар
        $progressBar = $this->output->createProgressBar($totalCount);
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s% %memory:6s%');
        
        $this->newLine();
        $progressBar->start();

        // Обрабатываем записи порциями
        $query->chunk($limit, function ($values) use ($isDryRun, &$processed, &$updated, &$errors, $totalCount, $withUnits, $progressBar) {
            foreach ($values as $value) {
                $processed++;
                
                try {
                    $parseResult = $this->parseRangeValue($value->value, $withUnits);
                    
                    if ($parseResult) {
                        // Случайно показываем примеры обрабатываемых записей (1% вероятность)
                        if (rand(1, 100) === 1) {
                            $updateInfo = "value_from: '{$parseResult['value_from']}', value_to: '{$parseResult['value_to']}'";
                            if (!empty($parseResult['unit'])) {
                                $updateInfo .= ", unit: '{$parseResult['unit']}'";
                            }
                            
                            $progressBar->clear();
                            if ($isDryRun) {
                                $this->line("📝 ID: {$value->id} | '{$value->value}' → {$updateInfo}");
                            } else {
                                $this->line("✅ ID: {$value->id} | '{$value->value}' → {$updateInfo}");
                            }
                            $progressBar->display();
                        }
                        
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
                    } else {
                        // Показываем ошибки парсинга случайно (5% вероятность)
                        if (rand(1, 20) === 1) {
                            $progressBar->clear();
                            $this->line("⚠️  ID: {$value->id} | Не удалось разобрать: '{$value->value}'");
                            $progressBar->display();
                        }
                    }
                } catch (\Exception $e) {
                    $errors++;
                    // Всегда показываем ошибки
                    $progressBar->clear();
                    $this->error("❌ ID: {$value->id}, Ошибка: {$e->getMessage()}");
                    $progressBar->display();
                }
                
                $progressBar->advance();
            }
        });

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
            // Паттерн для рэнжей с единицами: "От 1 до 5 A", "От 2480 до 2840 об/мин"
            if (preg_match('/^от\s*(\d+(?:\.\d+)?)\s*до\s*(\d+(?:\.\d+)?)\s*([а-яА-Яa-zA-Z\/\*\(\)°]{1,6})$/ui', $value, $matches)) {
                return [
                    'value_from' => $matches[1],
                    'value_to' => $matches[2],
                    'unit' => trim($matches[3])
                ];
            }
        } else {
            // Паттерн для рэнжей без единиц: "От 1 до 5"
            if (preg_match('/^от\s*(\d+(?:\.\d+)?)\s*до\s*(\d+(?:\.\d+)?)$/ui', $value, $matches)) {
                return [
                    'value_from' => $matches[1],
                    'value_to' => $matches[2],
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
            `value` REGEXP '^от[[:space:]]*[0-9]+[[:space:]]*до[[:space:]]*[0-9]+[[:space:]]*[а-яА-Яa-zA-Z/\\*\\(\\)°]{1,6}$'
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
            `value` REGEXP '^от[[:space:]]*[0-9]+[[:space:]]*до[[:space:]]*[0-9]+[[:space:]]*$'
        ")->whereNull('value_to')->whereNull('unit')->limit(3)->get(['id', 'value']);

        foreach ($examplesWithoutUnits as $example) {
            $parsed = $this->parseRangeValue($example->value, false);
            if ($parsed) {
                $this->line("   • ID: {$example->id}: '{$example->value}' → from: {$parsed['value_from']}, to: {$parsed['value_to']}");
            }
        }
        
        $this->newLine();
    }
}
