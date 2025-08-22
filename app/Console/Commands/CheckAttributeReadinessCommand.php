<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeGroup;
use App\Models\ProductAttributeValue;
use App\Models\Product;

class CheckAttributeReadinessCommand extends Command
{
    protected $signature = 'check:attribute-readiness';
    protected $description = 'Проверка готовности системы к приёму значений атрибутов при синхронизации товаров';

    public function handle()
    {
        $this->info('🔍 Проверяем готовность industriation-back к приёму значений атрибутов...');
        $this->newLine();

        $allChecks = [
            'checkModels' => 'Проверка моделей атрибутов',
            'checkTables' => 'Проверка структуры таблиц',
            'checkProcessingJobs' => 'Проверка job\'ов для обработки',
            'checkConsumerCommand' => 'Проверка consumer команды',
            'checkValidation' => 'Проверка валидации',
            'checkSampleData' => 'Проверка тестовых данных'
        ];

        $results = [];
        $overallSuccess = true;

        foreach ($allChecks as $method => $description) {
            $this->info("📋 {$description}...");
            $result = $this->$method();
            $results[$method] = $result;
            
            if ($result['success']) {
                $this->info("   ✅ " . $result['message']);
            } else {
                $this->error("   ❌ " . $result['message']);
                $overallSuccess = false;
            }
            
            if (!empty($result['details'])) {
                foreach ($result['details'] as $detail) {
                    $this->line("      • {$detail}");
                }
            }
            $this->newLine();
        }

        // Итоговый результат
        if ($overallSuccess) {
            $this->info('🎉 industriation-back ГОТОВ к приёму значений атрибутов!');
            $this->info('🚀 Можно запускать синхронизацию с флагом --with-attributes из CMS Public');
        } else {
            $this->error('❌ industriation-back НЕ готов к приёму атрибутов.');
            $this->error('🛠️  Исправьте проблемы выше перед запуском синхронизации.');
        }

        return $overallSuccess ? 0 : 1;
    }

    protected function checkModels(): array
    {
        $requiredModels = [
            'App\\Models\\ProductAttribute' => ProductAttribute::class,
            'App\\Models\\ProductAttributeGroup' => ProductAttributeGroup::class,
            'App\\Models\\ProductAttributeValue' => ProductAttributeValue::class
        ];

        $missingModels = [];
        foreach ($requiredModels as $name => $class) {
            if (!class_exists($class)) {
                $missingModels[] = $name;
            }
        }

        if (empty($missingModels)) {
            return [
                'success' => true,
                'message' => 'Все модели атрибутов найдены',
                'details' => array_keys($requiredModels)
            ];
        }

        return [
            'success' => false,
            'message' => 'Отсутствуют модели: ' . implode(', ', $missingModels),
            'details' => []
        ];
    }

    protected function checkTables(): array
    {
        $requiredTables = [
            'product_attributes' => [
                'id', 'name', 'code', 'type', 'input_type', 'is_required', 
                'is_filterable', 'is_active', 'is_range'
            ],
            'product_attribute_groups' => [
                'id', 'name', 'is_active'
            ],
            'product_attribute_values' => [
                'id', 'product_id', 'attribute_id', 'value_from', 'value_to'
            ]
        ];

        $missingTables = [];
        $missingColumns = [];

        foreach ($requiredTables as $table => $columns) {
            if (!Schema::hasTable($table)) {
                $missingTables[] = $table;
                continue;
            }

            foreach ($columns as $column) {
                if (!Schema::hasColumn($table, $column)) {
                    $missingColumns[] = "{$table}.{$column}";
                }
            }
        }

        $issues = array_merge($missingTables, $missingColumns);
        
        if (empty($issues)) {
            return [
                'success' => true,
                'message' => 'Все необходимые таблицы и колонки существуют',
                'details' => array_keys($requiredTables)
            ];
        }

        return [
            'success' => false,
            'message' => 'Проблемы со структурой БД',
            'details' => $issues
        ];
    }

    protected function checkProcessingJobs(): array
    {
        $jobFiles = [
            'app/Jobs/RabbitMQ/ProcessProductJob.php',
            'app/Jobs/RabbitMQ/ProcessProductsBatchJob.php'
        ];

        $missingFiles = [];
        $methodsFound = [];

        foreach ($jobFiles as $file) {
            if (!file_exists(base_path($file))) {
                $missingFiles[] = $file;
                continue;
            }

            $content = file_get_contents(base_path($file));
            
            // Проверяем наличие ключевых методов для обработки атрибутов
            if (strpos($file, 'ProcessProductJob') !== false) {
                if (strpos($content, 'handleProductAttributes') !== false) {
                    $methodsFound[] = 'ProcessProductJob::handleProductAttributes()';
                }
                if (strpos($content, 'saveAttributeValue') !== false) {
                    $methodsFound[] = 'ProcessProductJob::saveAttributeValue()';
                }
                if (strpos($content, 'validateAttributeData') !== false) {
                    $methodsFound[] = 'ProcessProductJob::validateAttributeData()';
                }
            }

            if (strpos($file, 'ProcessProductsBatchJob') !== false) {
                if (strpos($content, 'handleBatchWithAttributes') !== false) {
                    $methodsFound[] = 'ProcessProductsBatchJob::handleBatchWithAttributes()';
                }
            }
        }

        $success = empty($missingFiles) && count($methodsFound) >= 4;

        return [
            'success' => $success,
            'message' => $success ? 'Job\'ы для обработки атрибутов настроены' : 'Проблемы с job\'ами обработки',
            'details' => $success ? $methodsFound : array_merge($missingFiles, ['Найдено методов: ' . count($methodsFound) . '/4'])
        ];
    }

    protected function checkConsumerCommand(): array
    {
        $consumerFile = 'app/Console/Commands/RabbitMQ/ConsumeProductEventsCommand.php';
        
        if (!file_exists(base_path($consumerFile))) {
            return [
                'success' => false,
                'message' => 'Consumer команда не найдена',
                'details' => [$consumerFile]
            ];
        }

        $content = file_get_contents(base_path($consumerFile));
        $features = [];
        
        // Проверяем поддержку очередей атрибутов
        if (strpos($content, 'product.attributes.created.batch') !== false) {
            $features[] = 'Поддержка очередей атрибутов';
        }
        
        if (strpos($content, 'validateBatchAttributes') !== false) {
            $features[] = 'Валидация атрибутов в consumer';
        }

        if (strpos($content, 'attributes_created') !== false) {
            $features[] = 'Распознавание событий атрибутов';
        }

        $success = count($features) >= 2;

        return [
            'success' => $success,
            'message' => $success ? 'Consumer готов к обработке атрибутов' : 'Consumer не полностью настроен',
            'details' => $features
        ];
    }

    protected function checkValidation(): array
    {
        // Проверяем наличие методов валидации
        $validationMethods = [];
        
        $jobFile = base_path('app/Jobs/RabbitMQ/ProcessProductJob.php');
        if (file_exists($jobFile)) {
            $content = file_get_contents($jobFile);
            if (strpos($content, 'validateAttributeData') !== false) {
                $validationMethods[] = 'Валидация данных атрибутов';
            }
            if (strpos($content, 'validateAttributeValueData') !== false) {
                $validationMethods[] = 'Валидация значений атрибутов';
            }
        }

        $consumerFile = base_path('app/Console/Commands/RabbitMQ/ConsumeProductEventsCommand.php');
        if (file_exists($consumerFile)) {
            $content = file_get_contents($consumerFile);
            if (strpos($content, 'validateSingleAttribute') !== false) {
                $validationMethods[] = 'Валидация в consumer';
            }
        }

        $success = count($validationMethods) >= 2;

        return [
            'success' => $success,
            'message' => $success ? 'Валидация атрибутов реализована' : 'Недостаточно методов валидации',
            'details' => $validationMethods
        ];
    }

    protected function checkSampleData(): array
    {
        $checks = [];
        
        // Проверяем есть ли продукты
        $productsCount = Product::count();
        $checks[] = "Продуктов в БД: {$productsCount}";

        // Проверяем есть ли атрибуты  
        $attributesCount = ProductAttribute::count();
        $checks[] = "Атрибутов в БД: {$attributesCount}";

        // Проверяем есть ли значения атрибутов
        $valuesCount = ProductAttributeValue::count();
        $checks[] = "Значений атрибутов в БД: {$valuesCount}";

        // Проверяем доступность тестовой команды
        $testCommandExists = file_exists(base_path('app/Console/Commands/TestAttributeProcessingCommand.php'));
        $checks[] = $testCommandExists ? 'Команда тестирования доступна' : 'Команда тестирования не найдена';

        $success = $productsCount > 0; // Минимум должны быть продукты

        return [
            'success' => $success,
            'message' => $success ? 'Базовые данные для тестирования есть' : 'Недостаточно данных для тестирования',
            'details' => $checks
        ];
    }
}
