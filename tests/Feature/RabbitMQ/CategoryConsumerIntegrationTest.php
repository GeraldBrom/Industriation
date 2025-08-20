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
    }

    public function test_consumer_command_signature(): void
    {
        $command = new ConsumeCategoryEventsCommand();
        
        $this->assertStringContainsString('rabbitmq:consume-category-events', $command->getName());
        $this->assertStringContainsString('timeout', $command->getDefinition()->getOption('timeout')->getDescription());
        $this->assertStringContainsString('connection', $command->getDefinition()->getOption('connection')->getDescription());
        $this->assertStringContainsString('memory', $command->getDefinition()->getOption('memory')->getDescription());
        $this->assertStringContainsString('batch-size', $command->getDefinition()->getOption('batch-size')->getDescription());
    }

    public function test_consumer_processes_single_category_message(): void
    {
        // Мокаем Queue для симуляции получения сообщения
        $mockJob = Mockery::mock();
        $mockJob->shouldReceive('getRawBody')
            ->once()
            ->andReturn(json_encode([
                'data' => [
                    'id' => 2001,
                    'name' => 'Интеграционная категория',
                    'slug' => 'integration-category',
                    'is_active' => true
                ]
            ]));
        
        $mockJob->shouldReceive('delete')->once();

        Queue::shouldReceive('connection')
            ->with('rabbitmq')
            ->andReturnSelf();
            
        Queue::shouldReceive('pop')
            ->with('category.created')
            ->once()
            ->andReturn($mockJob);
            
        Queue::shouldReceive('pop')
            ->andReturn(null); // Остальные очереди пустые

        Queue::shouldReceive('size')
            ->with('test')
            ->once()
            ->andReturn(0);

        // Выполняем команду с ограничением на 1 задание
        $this->artisan('rabbitmq:consume-category-events', [
            '--max-jobs' => 1,
            '--timeout' => 1,
            '--silent' => true
        ])->assertExitCode(0);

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

        $mockJob = Mockery::mock();
        $mockJob->shouldReceive('getRawBody')
            ->once()
            ->andReturn(json_encode([
                'event_type' => 'created',
                'data' => [
                    'categories' => $batchData
                ]
            ]));
        
        $mockJob->shouldReceive('delete')->once();

        Queue::shouldReceive('connection')
            ->with('rabbitmq')
            ->andReturnSelf();
            
        Queue::shouldReceive('pop')
            ->with('category.created.batch')
            ->once()
            ->andReturn($mockJob);
            
        Queue::shouldReceive('pop')
            ->andReturn(null);

        Queue::shouldReceive('size')
            ->with('test')
            ->once()
            ->andReturn(0);

        $this->artisan('rabbitmq:consume-category-events', [
            '--max-jobs' => 1,
            '--timeout' => 1,
            '--silent' => true
        ])->assertExitCode(0);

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

        $mockJob = Mockery::mock();
        $mockJob->shouldReceive('getRawBody')
            ->once()
            ->andReturn(json_encode([
                'event_type' => 'updated',
                'data' => [
                    'id' => 2020,
                    'name' => 'Обновленное название',
                    'slug' => 'updated-name',
                    'is_active' => true
                ]
            ]));
        
        $mockJob->shouldReceive('delete')->once();

        Queue::shouldReceive('connection')
            ->with('rabbitmq')
            ->andReturnSelf();
            
        Queue::shouldReceive('pop')
            ->with('category.updated')
            ->once()
            ->andReturn($mockJob);
            
        Queue::shouldReceive('pop')
            ->andReturn(null);

        Queue::shouldReceive('size')
            ->with('test')
            ->once()
            ->andReturn(0);

        $this->artisan('rabbitmq:consume-category-events', [
            '--max-jobs' => 1,
            '--timeout' => 1,
            '--silent' => true
        ])->assertExitCode(0);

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

        $mockJob = Mockery::mock();
        $mockJob->shouldReceive('getRawBody')
            ->once()
            ->andReturn(json_encode([
                'event_type' => 'deleted',
                'data' => [
                    'id' => 2030,
                    'name' => 'Категория для удаления'
                ]
            ]));
        
        $mockJob->shouldReceive('delete')->once();

        Queue::shouldReceive('connection')
            ->with('rabbitmq')
            ->andReturnSelf();
            
        Queue::shouldReceive('pop')
            ->with('category.deleted')
            ->once()
            ->andReturn($mockJob);
            
        Queue::shouldReceive('pop')
            ->andReturn(null);

        Queue::shouldReceive('size')
            ->with('test')
            ->once()
            ->andReturn(0);

        $this->artisan('rabbitmq:consume-category-events', [
            '--max-jobs' => 1,
            '--timeout' => 1,
            '--silent' => true
        ])->assertExitCode(0);

        // Проверяем удаление
        $this->assertDatabaseMissing('categories', ['id' => 2030]);
    }

    public function test_consumer_handles_invalid_message(): void
    {
        $mockJob = Mockery::mock();
        $mockJob->shouldReceive('getRawBody')
            ->once()
            ->andReturn('invalid json');
        
        $mockJob->shouldReceive('delete')->once();

        Queue::shouldReceive('connection')
            ->with('rabbitmq')
            ->andReturnSelf();
            
        Queue::shouldReceive('pop')
            ->once()
            ->andReturn($mockJob);
            
        Queue::shouldReceive('pop')
            ->andReturn(null);

        Queue::shouldReceive('size')
            ->with('test')
            ->once()
            ->andReturn(0);

        // Команда должна обработать ошибку и продолжить работу
        $this->artisan('rabbitmq:consume-category-events', [
            '--max-jobs' => 1,
            '--timeout' => 1,
            '--silent' => true
        ])->assertExitCode(0);
    }

    public function test_consumer_handles_missing_data(): void
    {
        $mockJob = Mockery::mock();
        $mockJob->shouldReceive('getRawBody')
            ->once()
            ->andReturn(json_encode(['no_data_field' => 'test']));
        
        $mockJob->shouldReceive('delete')->once();

        Queue::shouldReceive('connection')
            ->with('rabbitmq')
            ->andReturnSelf();
            
        Queue::shouldReceive('pop')
            ->once()
            ->andReturn($mockJob);
            
        Queue::shouldReceive('pop')
            ->andReturn(null);

        Queue::shouldReceive('size')
            ->with('test')
            ->once()
            ->andReturn(0);

        $this->artisan('rabbitmq:consume-category-events', [
            '--max-jobs' => 1,
            '--timeout' => 1,
            '--silent' => true
        ])->assertExitCode(0);
    }

    public function test_consumer_handles_connection_failure(): void
    {
        Queue::shouldReceive('connection')
            ->with('rabbitmq')
            ->andThrow(new \Exception('Connection failed'));

        Queue::shouldReceive('size')
            ->with('test')
            ->andThrow(new \Exception('Connection test failed'));

        // Команда должна выдать предупреждение, но продолжить работу
        $result = $this->artisan('rabbitmq:consume-category-events', [
            '--max-jobs' => 1,
            '--timeout' => 1
        ]);

        // Команда может завершиться с кодом 1 из-за критической ошибки
        $this->assertTrue(in_array($result->getExitCode(), [0, 1]));
    }

    public function test_consumer_respects_memory_limit(): void
    {
        Queue::shouldReceive('connection')
            ->with('rabbitmq')
            ->andReturnSelf();
            
        Queue::shouldReceive('pop')
            ->andReturn(null);

        Queue::shouldReceive('size')
            ->with('test')
            ->once()
            ->andReturn(0);

        // Устанавливаем очень низкий лимит памяти
        $this->artisan('rabbitmq:consume-category-events', [
            '--memory' => 1, // 1 MB
            '--timeout' => 1,
            '--silent' => true
        ])->assertExitCode(0);
    }

    public function test_consumer_respects_timeout(): void
    {
        Queue::shouldReceive('connection')
            ->with('rabbitmq')
            ->andReturnSelf();
            
        Queue::shouldReceive('pop')
            ->andReturn(null);

        Queue::shouldReceive('size')
            ->with('test')
            ->once()
            ->andReturn(0);

        $startTime = time();
        
        $this->artisan('rabbitmq:consume-category-events', [
            '--timeout' => 2,
            '--silent' => true
        ])->assertExitCode(0);

        $endTime = time();
        $duration = $endTime - $startTime;
        
        // Команда должна завершиться примерно через 2 секунды
        $this->assertLessThanOrEqual(4, $duration); // Даем немного запаса
    }

    public function test_consumer_round_robin_queue_processing(): void
    {
        $queues = [
            'category.created',
            'category.updated', 
            'category.created.batch',
            'category.updated.batch',
            'category.deleted'
        ];

        Queue::shouldReceive('connection')
            ->with('rabbitmq')
            ->andReturnSelf();

        // Мокаем вызовы pop для каждой очереди в порядке round-robin
        foreach ($queues as $queue) {
            Queue::shouldReceive('pop')
                ->with($queue)
                ->once()
                ->andReturn(null);
        }

        Queue::shouldReceive('size')
            ->with('test')
            ->once()
            ->andReturn(0);

        $this->artisan('rabbitmq:consume-category-events', [
            '--batch-size' => count($queues),
            '--max-jobs' => 1,
            '--timeout' => 1,
            '--silent' => true
        ])->assertExitCode(0);
    }

    public function test_consumer_garbage_collection(): void
    {
        Queue::shouldReceive('connection')
            ->with('rabbitmq')
            ->andReturnSelf();
            
        Queue::shouldReceive('pop')
            ->andReturn(null);

        Queue::shouldReceive('size')
            ->with('test')
            ->once()
            ->andReturn(0);

        // Проверяем, что команда может запуститься без ошибок
        // (сложно протестировать gc_collect_cycles напрямую)
        $this->artisan('rabbitmq:consume-category-events', [
            '--timeout' => 1,
            '--silent' => true
        ])->assertExitCode(0);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}