<?php

declare(strict_types=1);

namespace Tests\Feature\RabbitMQ;

use App\Console\Commands\RabbitMQ\ConsumeAttributeGroupEventsCommand;
use App\Models\ProductAttributeGroup;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Tests\TestCase;

class AttributeGroupConsumerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::factory()->create([
            'name' => 'Электродвигатели',
            'is_active' => true,
        ]);

        // Очищаем очереди перед тестами
        $this->clearAttributeGroupQueues();
    }

    protected function tearDown(): void
    {
        $this->clearAttributeGroupQueues();
        parent::tearDown();
    }

    private function clearAttributeGroupQueues(): void
    {
        try {
            $connection = AMQPStreamConnection::fromArray(
                config('queue.connections.rabbitmq')
            );
            $channel = $connection->channel();
            
            $queues = [
                'attribute-group.created',
                'attribute-group.updated',
                'attribute-group.created.batch',
                'attribute-group.updated.batch',
                'attribute-group.deleted',
            ];

            foreach ($queues as $queueName) {
                try {
                    $channel->queue_purge($queueName);
                } catch (\Exception $e) {
                    // Игнорируем ошибки очистки очередей
                }
            }

            $channel->close();
            $connection->close();
        } catch (\Exception $e) {
            // Игнорируем ошибки подключения в тестах
        }
    }

    private function publishAttributeGroupMessage(string $queueName, array $eventData, string $eventType = 'created'): void
    {
        $connection = AMQPStreamConnection::fromArray(
            config('queue.connections.rabbitmq')
        );
        
        $channel = $connection->channel();
        
        // Объявляем очередь
        $channel->queue_declare(
            $queueName,
            false,
            true,
            false,
            false
        );

        // Подготавливаем сообщение
        $messageBody = json_encode([
            'data' => $eventData,
            'event_type' => $eventType
        ]);

        $message = new AMQPMessage($messageBody, ['delivery_mode' => 2]);

        // Публикуем сообщение
        $channel->basic_publish($message, '', $queueName);

        $channel->close();
        $connection->close();
    }

    public function test_consumes_single_attribute_group_created_event(): void
    {
        // Публикуем событие создания группы атрибутов
        $groupData = [
            'id' => 1,
            'category_id' => $this->category->id,
            'name' => 'Основные характеристики',
            'description' => 'Основные технические параметры',
            'order_index' => 1,
            'is_active' => true,
        ];

        $this->publishAttributeGroupMessage('attribute-group.created', $groupData, 'created');

        // Запускаем консьюмер с таймаутом
        $exitCode = $this->artisan('rabbitmq:consume-attribute-group-events', [
            '--timeout' => 5,
            '--max-jobs' => 1,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Проверяем, что группа была создана
        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Основные характеристики',
            'description' => 'Основные технические параметры',
            'category_id' => $this->category->id,
            'order_index' => 1,
            'is_active' => true,
        ]);
    }

    public function test_consumes_attribute_group_batch_created_event(): void
    {
        // Публикуем батч событий
        $batchData = [
            'attribute_groups' => [
                [
                    'id' => 1,
                    'category_id' => $this->category->id,
                    'name' => 'Основные характеристики',
                    'description' => 'Основные параметры',
                    'order_index' => 1,
                    'is_active' => true,
                ],
                [
                    'id' => 2,
                    'category_id' => $this->category->id,
                    'name' => 'Дополнительные характеристики',
                    'description' => 'Дополнительные параметры',
                    'order_index' => 2,
                    'is_active' => true,
                ],
                [
                    'id' => 3,
                    'category_id' => $this->category->id,
                    'name' => 'Габариты',
                    'description' => 'Габаритные размеры',
                    'order_index' => 3,
                    'is_active' => false,
                ],
            ],
            'event_type' => 'created',
            'batch_size' => 3,
        ];

        $this->publishAttributeGroupMessage('attribute-group.created.batch', $batchData, 'created');

        // Запускаем консьюмер
        $exitCode = $this->artisan('rabbitmq:consume-attribute-group-events', [
            '--timeout' => 10,
            '--max-jobs' => 1,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Проверяем, что все группы были созданы
        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Основные характеристики',
        ]);

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 2,
            'name' => 'Дополнительные характеристики',
        ]);

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 3,
            'name' => 'Габариты',
            'is_active' => false,
        ]);

        $this->assertEquals(3, ProductAttributeGroup::count());
    }

    public function test_consumes_attribute_group_updated_event(): void
    {
        // Создаем группу заранее
        ProductAttributeGroup::factory()->create([
            'id' => 1,
            'name' => 'Старое название',
            'category_id' => $this->category->id,
        ]);

        // Публикуем событие обновления
        $groupData = [
            'id' => 1,
            'category_id' => $this->category->id,
            'name' => 'Новое название',
            'description' => 'Обновленное описание',
            'order_index' => 5,
            'is_active' => false,
        ];

        $this->publishAttributeGroupMessage('attribute-group.updated', $groupData, 'updated');

        $exitCode = $this->artisan('rabbitmq:consume-attribute-group-events', [
            '--timeout' => 5,
            '--max-jobs' => 1,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Проверяем, что группа была обновлена
        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Новое название',
            'description' => 'Обновленное описание',
            'order_index' => 5,
            'is_active' => false,
        ]);

        $this->assertEquals(1, ProductAttributeGroup::count());
    }

    public function test_consumes_attribute_group_deleted_event(): void
    {
        // Создаем группу заранее
        ProductAttributeGroup::factory()->create([
            'id' => 1,
            'name' => 'Группа для удаления',
            'category_id' => $this->category->id,
        ]);

        // Публикуем событие удаления
        $groupData = [
            'id' => 1,
            'name' => 'Группа для удаления',
        ];

        $this->publishAttributeGroupMessage('attribute-group.deleted', $groupData, 'deleted');

        $exitCode = $this->artisan('rabbitmq:consume-attribute-group-events', [
            '--timeout' => 5,
            '--max-jobs' => 1,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Проверяем, что группа была удалена (soft delete)
        $this->assertSoftDeleted('product_attribute_groups', ['id' => 1]);
    }

    public function test_handles_groups_without_category(): void
    {
        // Публикуем группу без категории
        $groupData = [
            'id' => 1,
            'name' => 'Группа без категории',
            'description' => 'Описание группы',
            'is_active' => true,
        ];

        $this->publishAttributeGroupMessage('attribute-group.created', $groupData, 'created');

        $exitCode = $this->artisan('rabbitmq:consume-attribute-group-events', [
            '--timeout' => 5,
            '--max-jobs' => 1,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Проверяем, что группа была создана без категории
        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Группа без категории',
            'category_id' => null,
        ]);
    }

    public function test_handles_invalid_message_format_gracefully(): void
    {
        Log::fake();

        // Публикуем некорректное сообщение
        $connection = AMQPStreamConnection::fromArray(
            config('queue.connections.rabbitmq')
        );
        
        $channel = $connection->channel();
        $channel->queue_declare('attribute-group.created', false, true, false, false);
        
        $invalidMessage = new AMQPMessage('invalid json', ['delivery_mode' => 2]);
        $channel->basic_publish($invalidMessage, '', 'attribute-group.created');
        
        $channel->close();
        $connection->close();

        $exitCode = $this->artisan('rabbitmq:consume-attribute-group-events', [
            '--timeout' => 5,
            '--max-jobs' => 1,
            '--silent' => true,
        ]);

        // Консьюмер должен обработать сообщение без сбоя
        $this->assertEquals(0, $exitCode);

        // Группы не должны быть созданы
        $this->assertEquals(0, ProductAttributeGroup::count());
    }

    public function test_processes_multiple_different_queues(): void
    {
        // Публикуем сообщения в разные очереди
        $this->publishAttributeGroupMessage('attribute-group.created', [
            'id' => 1,
            'category_id' => $this->category->id,
            'name' => 'Созданная группа',
        ], 'created');

        // Создаем группу для обновления
        ProductAttributeGroup::factory()->create([
            'id' => 2,
            'name' => 'Старое название',
            'category_id' => $this->category->id,
        ]);

        $this->publishAttributeGroupMessage('attribute-group.updated', [
            'id' => 2,
            'category_id' => $this->category->id,
            'name' => 'Обновленная группа',
            'description' => 'Новое описание',
        ], 'updated');

        $exitCode = $this->artisan('rabbitmq:consume-attribute-group-events', [
            '--timeout' => 10,
            '--max-jobs' => 2,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Проверяем результаты
        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Созданная группа',
        ]);

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 2,
            'name' => 'Обновленная группа',
            'description' => 'Новое описание',
        ]);

        $this->assertEquals(2, ProductAttributeGroup::count());
    }

    public function test_handles_high_load_batch_processing(): void
    {
        // Создаем большой батч групп
        $largeGroups = [];
        for ($i = 1; $i <= 30; $i++) {
            $largeGroups[] = [
                'id' => $i,
                'category_id' => $this->category->id,
                'name' => "Группа {$i}",
                'description' => "Описание группы {$i}",
                'order_index' => $i,
                'is_active' => true,
            ];
        }

        $batchData = [
            'attribute_groups' => $largeGroups,
            'event_type' => 'created',
            'batch_size' => 30,
        ];

        $this->publishAttributeGroupMessage('attribute-group.created.batch', $batchData, 'created');

        $exitCode = $this->artisan('rabbitmq:consume-attribute-group-events', [
            '--timeout' => 30,
            '--max-jobs' => 1,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Проверяем, что все группы созданы
        $this->assertEquals(30, ProductAttributeGroup::count());

        // Проверяем несколько случайных записей
        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Группа 1',
        ]);

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 15,
            'name' => 'Группа 15',
        ]);

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 30,
            'name' => 'Группа 30',
        ]);
    }

    public function test_consumer_batch_size_configuration(): void
    {
        // Публикуем несколько отдельных сообщений
        for ($i = 1; $i <= 8; $i++) {
            $this->publishAttributeGroupMessage('attribute-group.created', [
                'id' => $i,
                'category_id' => $this->category->id,
                'name' => "Группа {$i}",
                'is_active' => true,
            ], 'created');
        }

        // Запускаем консьюмер с конфигурацией размера батча
        $exitCode = $this->artisan('rabbitmq:consume-attribute-group-events', [
            '--timeout' => 15,
            '--max-jobs' => 8,
            '--batch-size' => 3, // Обрабатываем по 3 сообщения за раз
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        $this->assertEquals(8, ProductAttributeGroup::count());
    }

    public function test_consumer_memory_management(): void
    {
        // Публикуем несколько батчей для проверки управления памятью
        for ($batch = 0; $batch < 2; $batch++) {
            $batchGroups = [];
            for ($i = 1; $i <= 15; $i++) {
                $groupId = ($batch * 15) + $i;
                $batchGroups[] = [
                    'id' => $groupId,
                    'category_id' => $this->category->id,
                    'name' => "Группа {$groupId}",
                    'description' => "Описание группы {$groupId}",
                    'is_active' => true,
                ];
            }

            $batchData = [
                'attribute_groups' => $batchGroups,
                'event_type' => 'created',
                'batch_size' => 15,
            ];

            $this->publishAttributeGroupMessage('attribute-group.created.batch', $batchData, 'created');
        }

        // Запускаем консьюмер с ограничением памяти
        $exitCode = $this->artisan('rabbitmq:consume-attribute-group-events', [
            '--timeout' => 20,
            '--max-jobs' => 2,
            '--memory' => 128, // 128MB
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Все группы должны быть созданы
        $this->assertEquals(30, ProductAttributeGroup::count());
    }

    public function test_consumer_statistics_tracking(): void
    {
        // Публикуем несколько сообщений
        for ($i = 1; $i <= 5; $i++) {
            $this->publishAttributeGroupMessage('attribute-group.created', [
                'id' => $i,
                'category_id' => $this->category->id,
                'name' => "Группа {$i}",
            ], 'created');
        }

        // Запускаем консьюмер без silent режима для проверки статистики
        $exitCode = $this->artisan('rabbitmq:consume-attribute-group-events', [
            '--timeout' => 15,
            '--max-jobs' => 5,
        ]);

        $this->assertEquals(0, $exitCode);

        $this->assertEquals(5, ProductAttributeGroup::count());
    }

    public function test_handles_mixed_batch_and_single_events(): void
    {
        // Публикуем одиночное событие
        $this->publishAttributeGroupMessage('attribute-group.created', [
            'id' => 1,
            'category_id' => $this->category->id,
            'name' => 'Одиночная группа',
        ], 'created');

        // Публикуем батч событий
        $batchData = [
            'attribute_groups' => [
                [
                    'id' => 2,
                    'category_id' => $this->category->id,
                    'name' => 'Батчевая группа 1',
                ],
                [
                    'id' => 3,
                    'category_id' => $this->category->id,
                    'name' => 'Батчевая группа 2',
                ],
            ],
            'event_type' => 'created',
            'batch_size' => 2,
        ];

        $this->publishAttributeGroupMessage('attribute-group.created.batch', $batchData, 'created');

        $exitCode = $this->artisan('rabbitmq:consume-attribute-group-events', [
            '--timeout' => 10,
            '--max-jobs' => 2,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Все группы должны быть созданы
        $this->assertEquals(3, ProductAttributeGroup::count());

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Одиночная группа',
        ]);

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 2,
            'name' => 'Батчевая группа 1',
        ]);

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 3,
            'name' => 'Батчевая группа 2',
        ]);
    }
}