<?php

namespace Tests\Feature\RabbitMQ;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;
use App\Models\ProductAttributeGroup;
use App\Models\ProductAttribute;
use App\Models\Category;

class QueueIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Используем database очередь для тестов, чтобы избежать зависимости от RabbitMQ
        config(['queue.default' => 'database']);
    }

    /**
     * Проверяем, что нет ошибок "incomplete class" при обработке групп атрибутов
     */
    public function test_attribute_group_jobs_process_without_incomplete_class_errors(): void
    {
        $testData = [
            'id' => 1,
            'name' => 'Test Attribute Group',
            'category_id' => 1,
            'description' => 'Test Description',
            'order_index' => 1,
            'is_active' => true
        ];

        // Тестируем обычное событие
        $this->testJobProcessing(
            'App\Jobs\RabbitMQ\ProcessAttributeGroupJob',
            [$testData, 'created'],
            function() use ($testData) {
                $this->assertDatabaseHas('product_attribute_groups', [
                    'id' => $testData['id'],
                    'name' => $testData['name']
                ]);
            }
        );

        // Тестируем batch событие
        $batchData = [$testData, [
            'id' => 2,
            'name' => 'Test Batch Group',
            'category_id' => 1,
            'is_active' => true
        ]];

        $this->testJobProcessing(
            'App\Jobs\RabbitMQ\ProcessAttributeGroupsBatchJob',
            [$batchData, 'created'],
            function() {
                $this->assertDatabaseHas('product_attribute_groups', ['id' => 2]);
            }
        );

        // Тестируем Send* job (может использоваться в очередях)
        $this->testJobProcessing(
            'App\Jobs\SendAttributeGroupsBatchJob',
            [$batchData, 'created'],
            function() {
                // Проверяем, что данные обработались без ошибок
                $this->assertTrue(true);
            }
        );
    }

    /**
     * Проверяем, что нет ошибок "incomplete class" при обработке атрибутов
     */
    public function test_attribute_jobs_process_without_incomplete_class_errors(): void
    {
        // Создаем группу атрибутов для связи
        $group = ProductAttributeGroup::create([
            'name' => 'Test Group',
            'is_active' => true
        ]);

        $testData = [
            'id' => 1,
            'group_id' => $group->id,
            'name' => 'Test Attribute',
            'type' => 'string',
            'is_active' => true
        ];

        // Тестируем обычное событие атрибута
        $this->testJobProcessing(
            'App\Jobs\RabbitMQ\ProcessAttributeJob',
            [$testData, 'created'],
            function() use ($testData) {
                $this->assertDatabaseHas('product_attributes', [
                    'id' => $testData['id'],
                    'name' => $testData['name']
                ]);
            }
        );

        // Тестируем batch событие атрибутов
        $batchData = [$testData, [
            'id' => 2,
            'group_id' => $group->id,
            'name' => 'Test Batch Attribute',
            'type' => 'number',
            'is_active' => true
        ]];

        $this->testJobProcessing(
            'App\Jobs\RabbitMQ\ProcessAttributesBatchJob',
            [$batchData, 'created'],
            function() {
                $this->assertDatabaseHas('product_attributes', ['id' => 2]);
            }
        );

        // Тестируем Send* job
        $this->testJobProcessing(
            'App\Jobs\SendAttributesBatchJob',
            [$batchData, 'created'],
            function() {
                $this->assertTrue(true);
            }
        );
    }

    /**
     * Интеграционный тест consumer команд
     */
    public function test_consumer_commands_can_be_instantiated(): void
    {
        $consumerCommands = [
            'rabbitmq:consume-attribute-group-events',
            'rabbitmq:consume-attribute-events',
            'rabbitmq:consume-category-events',
            'rabbitmq:consume-product-events',
        ];

        foreach ($consumerCommands as $command) {
            try {
                // Проверяем, что команда может быть создана без ошибок
                $exitCode = Artisan::call($command, [
                    '--timeout' => 1, // Очень короткий timeout
                    '--silent' => true
                ]);
                
                // Команда должна завершиться корректно (timeout или no jobs)
                $this->assertContains($exitCode, [0, 1], "Команда {$command} завершилась с неожиданным кодом");
                
            } catch (\Throwable $e) {
                // Проверяем, что это не ошибка "incomplete class"
                $this->assertStringNotContainsString(
                    'incomplete class',
                    strtolower($e->getMessage()),
                    "Команда {$command} содержит ошибку incomplete class: " . $e->getMessage()
                );
                
                $this->assertStringNotContainsString(
                    '__php_incomplete_class',
                    strtolower($e->getMessage()),
                    "Команда {$command} содержит ошибку incomplete class: " . $e->getMessage()
                );
            }
        }
    }

    /**
     * Проверяем целостность связей между Job классами
     */
    public function test_job_class_dependencies_are_resolvable(): void
    {
        $jobDependencies = [
            'App\Jobs\SendAttributeGroupsBatchJob' => 'App\Jobs\RabbitMQ\ProcessAttributeGroupJob',
            'App\Jobs\SendAttributesBatchJob' => 'App\Jobs\RabbitMQ\ProcessAttributeJob',
            'App\Jobs\SendCategoriesBatchJob' => 'App\Jobs\RabbitMQ\ProcessCategoryJob',
        ];

        foreach ($jobDependencies as $sendJob => $processJob) {
            // Проверяем, что Send job может создать Process job
            $this->assertTrue(class_exists($sendJob), "Send job {$sendJob} не существует");
            $this->assertTrue(class_exists($processJob), "Process job {$processJob} не существует");
            
            // Пытаемся создать экземпляры
            try {
                $sendInstance = new $sendJob([], 'created');
                $this->assertInstanceOf($sendJob, $sendInstance);
                
                $processInstance = new $processJob([], 'created');
                $this->assertInstanceOf($processJob, $processInstance);
                
            } catch (\Throwable $e) {
                $this->fail("Не удалось создать экземпляр job классов {$sendJob} -> {$processJob}: " . $e->getMessage());
            }
        }
    }

    /**
     * Проверяем, что RabbitMQ команды используют правильные пространства имен
     */
    public function test_consumer_commands_use_correct_namespaces(): void
    {
        $commandFiles = [
            app_path('Console/Commands/RabbitMQ/ConsumeAttributeGroupEventsCommand.php'),
            app_path('Console/Commands/RabbitMQ/ConsumeAttributeEventsCommand.php'),
        ];

        foreach ($commandFiles as $file) {
            if (!file_exists($file)) {
                continue;
            }

            $content = file_get_contents($file);
            
            // Ищем создание новых job объектов
            preg_match_all('/new\s+([A-Za-z\\\\]+)Job\s*\(/', $content, $matches);
            
            foreach ($matches[1] as $jobClass) {
                $fullClassName = $jobClass . 'Job';
                
                // Если это не полное имя класса, добавляем пространство имен
                if (!str_contains($fullClassName, '\\')) {
                    // Проверяем, что есть соответствующий use statement
                    $this->assertStringContainsString(
                        "use App\\Jobs\\RabbitMQ\\{$fullClassName};",
                        $content,
                        "В файле {$file} используется {$fullClassName} без правильного импорта"
                    );
                } else {
                    // Проверяем, что полное имя класса существует
                    $className = str_replace('\\\\', '\\', $fullClassName);
                    $this->assertTrue(
                        class_exists($className),
                        "В файле {$file} ссылка на несуществующий класс: {$className}"
                    );
                }
            }
        }
    }

    /**
     * Вспомогательный метод для тестирования job'ов
     */
    private function testJobProcessing(string $jobClass, array $jobArgs, callable $assertion): void
    {
        try {
            // Создаем и выполняем job
            $job = new $jobClass(...$jobArgs);
            $job->handle();
            
            // Выполняем проверку
            $assertion();
            
        } catch (\Throwable $e) {
            // Проверяем, что это не ошибка incomplete class
            $this->assertStringNotContainsString(
                'incomplete class',
                strtolower($e->getMessage()),
                "Job {$jobClass} вызвал ошибку incomplete class: " . $e->getMessage()
            );
            
            $this->assertStringNotContainsString(
                '__php_incomplete_class',
                strtolower($e->getMessage()),
                "Job {$jobClass} вызвал ошибку incomplete class: " . $e->getMessage()
            );
            
            // Если это другая ошибка - перебрасываем
            throw $e;
        }
    }
}
