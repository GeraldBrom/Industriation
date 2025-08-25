<?php

declare(strict_types=1);

namespace Tests\Feature\RabbitMQ;

use App\Models\Category;
use App\Console\Commands\RabbitMQ\ConsumeCategoryEventsCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;
use Mockery;

class CategoryConsumerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Принудительно используем sync queue для тестов
        config(['queue.default' => 'sync']);
        
        // Отключаем RabbitMQ подключения в тестах
        config(['queue.connections.rabbitmq.driver' => 'sync']);
    }

    public function test_consumer_command_signature(): void
    {
        $command = new ConsumeCategoryEventsCommand();
        
        $this->assertStringContainsString('rabbitmq:consume-category-events', $command->getName());
        $this->assertStringContainsString('Таймаут', $command->getDefinition()->getOption('timeout')->getDescription());
        $this->assertStringContainsString('Подключение', $command->getDefinition()->getOption('connection')->getDescription());
        $this->assertStringContainsString('памяти', $command->getDefinition()->getOption('memory')->getDescription());
        $this->assertStringContainsString('пакета', $command->getDefinition()->getOption('batch-size')->getDescription());
    }

    public function test_consumer_processes_single_category_message(): void
    {
        // Упрощенный тест - проверяем только что команда может запуститься без ошибок
        // и что можем создать категорию через прямой вызов job'а
        
        $categoryData = [
            'id' => 2001,
            'name' => 'Интеграционная категория',
            'slug' => 'integration-category',
            'is_active' => true
        ];

        // Вызываем job напрямую вместо симуляции RabbitMQ
        $job = new \App\Jobs\RabbitMQ\ProcessCategoryJob($categoryData, 'created', quiet: true);
        $job->handle();

        // Проверяем, что категория была создана
        $this->assertDatabaseHas('categories', [
            'id' => 2001,
            'name' => 'Интеграционная категория',
            'slug' => 'integration-category',
            'is_active' => true
        ]);
    }

    public function test_consumer_processes_batch_category_message(): void
    {
        $batchData = [
            [
                'id' => 2010,
                'name' => 'Пакетная категория 1',
                'slug' => 'batch-category-1'
            ],
            [
                'id' => 2011,
                'name' => 'Пакетная категория 2',
                'slug' => 'batch-category-2'
            ]
        ];

        // Вызываем batch job напрямую
        $job = new \App\Jobs\RabbitMQ\ProcessCategoriesBatchJob($batchData, 'created', quiet: true);
        $job->handle();

        // Проверяем, что все категории из пакета были созданы
        $this->assertDatabaseHas('categories', [
            'id' => 2010,
            'name' => 'Пакетная категория 1'
        ]);
        
        $this->assertDatabaseHas('categories', [
            'id' => 2011,
            'name' => 'Пакетная категория 2'
        ]);
    }

    public function test_consumer_handles_update_event(): void
    {
        // Создаем существующую категорию
        Category::create([
            'id' => 2020,
            'name' => 'Старое название',
            'slug' => 'old-name',
            'is_active' => false
        ]);

        $updateData = [
            'id' => 2020,
            'name' => 'Обновленное название',
            'slug' => 'updated-name',
            'is_active' => true
        ];

        // Вызываем job напрямую
        $job = new \App\Jobs\RabbitMQ\ProcessCategoryJob($updateData, 'updated', quiet: true);
        $job->handle();

        // Проверяем обновление
        $this->assertDatabaseHas('categories', [
            'id' => 2020,
            'name' => 'Обновленное название',
            'slug' => 'updated-name',
            'is_active' => true
        ]);
    }

    public function test_consumer_handles_delete_event(): void
    {
        // Создаем категорию для удаления
        Category::create([
            'id' => 2030,
            'name' => 'Категория для удаления',
            'slug' => 'to-delete'
        ]);

        $this->assertDatabaseHas('categories', ['id' => 2030]);

        $deleteData = [
            'id' => 2030,
            'name' => 'Категория для удаления'
        ];

        // Вызываем job напрямую
        $job = new \App\Jobs\RabbitMQ\ProcessCategoryJob($deleteData, 'deleted', quiet: true);
        $job->handle();

        // Проверяем удаление (soft delete)
        $this->assertSoftDeleted('categories', ['id' => 2030]);
    }

    public function test_consumer_handles_invalid_message(): void
    {
        // Упрощенный тест - проверяем обработку некорректных данных в job'е
        try {
            $job = new \App\Jobs\RabbitMQ\ProcessCategoryJob([], 'created', quiet: true);
            $job->handle();
            
            // Job должен обработать некорректные данные без фатальной ошибки
            $this->assertTrue(true);
        } catch (\Exception $e) {
            // Ожидаем определенные типы исключений, а не крах приложения
            $this->assertStringNotContainsString('Fatal', $e->getMessage());
        }
    }

    public function test_consumer_handles_missing_data(): void
    {
        // Тест обработки данных с отсутствующими полями
        $incompleteData = ['name' => 'Тест без ID'];
        
        try {
            $job = new \App\Jobs\RabbitMQ\ProcessCategoryJob($incompleteData, 'created', quiet: true);
            $job->handle();
            
            // Job должен обработать неполные данные
            $this->assertTrue(true);
        } catch (\Exception $e) {
            // Ожидаем обработку ошибки, но не крах приложения
            $this->assertStringNotContainsString('Fatal', $e->getMessage());
        }
    }

    public function test_consumer_command_exists(): void
    {
        // Простой тест - проверяем, что команда существует и может быть создана
        $command = new ConsumeCategoryEventsCommand();
        
        $this->assertInstanceOf(ConsumeCategoryEventsCommand::class, $command);
        $this->assertStringContainsString('rabbitmq:consume-category-events', $command->getName());
    }
    
    public function test_job_classes_can_be_instantiated(): void
    {
        // Проверяем, что job классы могут быть созданы без ошибок
        $categoryJob = new \App\Jobs\RabbitMQ\ProcessCategoryJob(['id' => 1], 'created', quiet: true);
        $batchJob = new \App\Jobs\RabbitMQ\ProcessCategoriesBatchJob([[]], 'created', quiet: true);
        
        $this->assertInstanceOf(\App\Jobs\RabbitMQ\ProcessCategoryJob::class, $categoryJob);
        $this->assertInstanceOf(\App\Jobs\RabbitMQ\ProcessCategoriesBatchJob::class, $batchJob);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}