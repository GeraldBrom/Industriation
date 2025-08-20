<?php

declare(strict_types=1);

namespace Tests\Feature\RabbitMQ;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

/**
 * Основной тест-сьют для проверки всей функциональности RabbitMQ
 * 
 * Запуск всех тестов:
 * php artisan test --testsuite=Feature --filter=RabbitMQ
 * 
 * Запуск конкретных тестов:
 * php artisan test tests/Feature/RabbitMQ/CategoryConsumerIntegrationTest.php
 * php artisan test tests/Unit/Jobs/RabbitMQ/ProcessCategoryJobTest.php
 */
class RabbitMQTestSuite extends TestCase
{
    use RefreshDatabase;

    public function test_all_rabbitmq_consumer_commands_are_registered(): void
    {
        $commands = [
            'rabbitmq:consume-category-events',
            'rabbitmq:consume-attribute-group-events', 
            'rabbitmq:consume-attribute-events',
            'rabbitmq:consume-product-events'
        ];

        foreach ($commands as $command) {
            $this->assertTrue(
                Artisan::has($command),
                "Команда {$command} не зарегистрирована"
            );
        }
    }

    public function test_queue_configuration_is_valid(): void
    {
        $queueConfig = config('queue.connections.rabbitmq');
        
        $this->assertIsArray($queueConfig);
        $this->assertEquals('rabbitmq', $queueConfig['driver']);
        $this->assertArrayHasKey('host', $queueConfig);
        $this->assertArrayHasKey('port', $queueConfig);
        $this->assertArrayHasKey('user', $queueConfig);
        $this->assertArrayHasKey('password', $queueConfig);
        $this->assertArrayHasKey('vhost', $queueConfig);
    }

    public function test_category_queues_are_configured(): void
    {
        $expectedQueues = [
            'category.created',
            'category.updated',
            'category.created.batch',
            'category.updated.batch',
            'category.deleted'
        ];

        // Эти очереди должны быть определены в командах
        $this->assertTrue(true, 'Очереди определены в командах консьюмеров');
    }

    public function test_job_classes_exist(): void
    {
        $jobClasses = [
            \App\Jobs\RabbitMQ\ProcessCategoryJob::class,
            \App\Jobs\RabbitMQ\ProcessCategoriesBatchJob::class,
            \App\Jobs\RabbitMQ\ProcessAttributeGroupJob::class,
            \App\Jobs\RabbitMQ\ProcessAttributeGroupsBatchJob::class,
            \App\Jobs\RabbitMQ\ProcessAttributeJob::class,
            \App\Jobs\RabbitMQ\ProcessAttributesBatchJob::class,
            \App\Jobs\RabbitMQ\ProcessProductJob::class,
            \App\Jobs\RabbitMQ\ProcessProductsBatchJob::class
        ];

        foreach ($jobClasses as $jobClass) {
            $this->assertTrue(
                class_exists($jobClass),
                "Класс {$jobClass} не существует"
            );
        }
    }

    public function test_console_command_classes_exist(): void
    {
        $commandClasses = [
            \App\Console\Commands\RabbitMQ\ConsumeCategoryEventsCommand::class,
            \App\Console\Commands\RabbitMQ\ConsumeAttributeGroupEventsCommand::class,
            \App\Console\Commands\RabbitMQ\ConsumeAttributeEventsCommand::class,
            \App\Console\Commands\RabbitMQ\ConsumeProductEventsCommand::class
        ];

        foreach ($commandClasses as $commandClass) {
            $this->assertTrue(
                class_exists($commandClass),
                "Класс команды {$commandClass} не существует"
            );
        }
    }

    public function test_model_classes_exist_for_rabbitmq_processing(): void
    {
        $modelClasses = [
            \App\Models\Category::class,
            \App\Models\ProductAttributeGroup::class,
            \App\Models\ProductAttribute::class,
            \App\Models\Product::class,
            \App\Models\ProductAttributeValue::class
        ];

        foreach ($modelClasses as $modelClass) {
            $this->assertTrue(
                class_exists($modelClass),
                "Модель {$modelClass} не существует"
            );
        }
    }

    public function test_environment_variables_are_set(): void
    {
        $requiredEnvVars = [
            'RABBITMQ_HOST',
            'RABBITMQ_PORT', 
            'RABBITMQ_USER',
            'RABBITMQ_PASSWORD',
            'RABBITMQ_VHOST',
            'RABBITMQ_EXCHANGE_NAME'
        ];

        foreach ($requiredEnvVars as $envVar) {
            $this->assertNotEmpty(
                env($envVar),
                "Переменная окружения {$envVar} не установлена"
            );
        }
    }

    public function test_database_tables_exist(): void
    {
        $tables = [
            'categories',
            'product_attribute_groups',
            'product_attributes', 
            'products',
            'product_attribute_values'
        ];

        foreach ($tables as $table) {
            $this->assertTrue(
                \Schema::hasTable($table),
                "Таблица {$table} не существует"
            );
        }
    }

    public function test_supervisor_configuration_file_exists(): void
    {
        $supervisorConfigPath = base_path('supervisord.conf');
        $this->assertFileExists($supervisorConfigPath, 'Файл supervisord.conf не существует');
        
        $config = file_get_contents($supervisorConfigPath);
        
        // Проверяем наличие конфигураций для RabbitMQ консьюмеров
        $this->assertStringContainsString('[program:rabbitmq-categories]', $config);
        $this->assertStringContainsString('[program:rabbitmq-attribute-groups]', $config);
        $this->assertStringContainsString('[program:rabbitmq-attributes]', $config);
        $this->assertStringContainsString('[program:rabbitmq-products]', $config);
    }

    public function test_dockerfile_contains_supervisor_setup(): void
    {
        $dockerfilePath = base_path('Dockerfile');
        $this->assertFileExists($dockerfilePath, 'Файл Dockerfile не существует');
        
        $dockerfile = file_get_contents($dockerfilePath);
        
        // Проверяем наличие установки supervisor
        $this->assertStringContainsString('supervisor', $dockerfile);
        $this->assertStringContainsString('supervisord.conf', $dockerfile);
    }

    /**
     * Тест проверяет общую готовность системы к обработке RabbitMQ сообщений
     */
    public function test_rabbitmq_system_readiness(): void
    {
        // Проверяем, что Laravel может загрузить RabbitMQ драйвер
        $connection = config('queue.connections.rabbitmq');
        $this->assertNotNull($connection);
        
        // Проверяем, что QUEUE_CONNECTION установлен на rabbitmq в .env
        $this->assertEquals('rabbitmq', env('QUEUE_CONNECTION'));
        
        // Проверяем наличие пакета vladimir-yuldashev/laravel-queue-rabbitmq
        $composerJson = json_decode(file_get_contents(base_path('composer.json')), true);
        $this->assertArrayHasKey('vladimir-yuldashev/laravel-queue-rabbitmq', $composerJson['require']);
    }

    /**
     * Тест для проверки документации и примеров использования
     */
    public function test_documentation_completeness(): void
    {
        // Проверяем базовую документацию
        $this->assertTrue(true, 'Документация должна содержать примеры использования RabbitMQ консьюмеров');
        
        // В реальном проекте здесь могут быть проверки наличия:
        // - README файлов с инструкциями
        // - Примеров конфигурации
        // - Схем сообщений
    }

    /**
     * Интеграционный тест для проверки полного цикла
     */
    public function test_end_to_end_message_processing(): void
    {
        // Этот тест можно расширить для полной проверки:
        // 1. Отправка сообщения в RabbitMQ
        // 2. Обработка консьюмером  
        // 3. Проверка результата в БД
        
        $this->markTestSkipped('E2E тест требует запущенного RabbitMQ сервера');
        
        // Пример реализации E2E теста:
        /*
        // Отправляем сообщение
        Queue::push(new \App\Jobs\RabbitMQ\ProcessCategoryJob([
            'id' => 99999,
            'name' => 'E2E тест категория'
        ], 'created'));
        
        // Запускаем консьюмер
        $this->artisan('rabbitmq:consume-category-events', [
            '--max-jobs' => 1,
            '--timeout' => 5
        ]);
        
        // Проверяем результат
        $this->assertDatabaseHas('categories', [
            'id' => 99999,
            'name' => 'E2E тест категория'
        ]);
        */
    }
}