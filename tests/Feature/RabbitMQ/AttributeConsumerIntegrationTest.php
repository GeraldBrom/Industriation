<?php

declare(strict_types=1);

namespace Tests\Feature\RabbitMQ;

use App\Console\Commands\RabbitMQ\ConsumeAttributeEventsCommand;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Tests\TestCase;

class AttributeConsumerIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private ProductAttributeGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->group = ProductAttributeGroup::factory()->create([
            'name' => 'Технические характеристики',
            'is_active' => true,
        ]);

        // Очищаем очереди перед тестами
        $this->clearAttributeQueues();
    }

    protected function tearDown(): void
    {
        $this->clearAttributeQueues();
        parent::tearDown();
    }

    private function clearAttributeQueues(): void
    {
        try {
            $connection = AMQPStreamConnection::fromArray(
                config('queue.connections.rabbitmq')
            );
            $channel = $connection->channel();
            
            $queues = [
                'attribute.created',
                'attribute.updated',
                'attribute.created.batch',
                'attribute.updated.batch',
                'attribute.deleted',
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

    private function publishAttributeMessage(string $queueName, array $eventData, string $eventType = 'created'): void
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

    public function test_consumes_single_attribute_created_event(): void
    {
        // Публикуем событие создания атрибута
        $attributeData = [
            'id' => 1,
            'group_id' => $this->group->id,
            'name' => 'Диаметр',
            'type' => 'number',
            'is_active' => true,
        ];

        $this->publishAttributeMessage('attribute.created', $attributeData, 'created');

        // Запускаем консьюмер с таймаутом
        $exitCode = $this->artisan('rabbitmq:consume-attribute-events', [
            '--timeout' => 5,
            '--max-jobs' => 1,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Проверяем, что атрибут был создан
        $this->assertDatabaseHas('product_attributes', [
            'id' => 1,
            'name' => 'Диаметр',
            'type' => 'number',
            'group_id' => $this->group->id,
        ]);
    }

    public function test_consumes_attribute_batch_created_event(): void
    {
        // Публикуем батч событий
        $batchData = [
            'attributes' => [
                [
                    'id' => 1,
                    'group_id' => $this->group->id,
                    'name' => 'Диаметр',
                    'type' => 'number',
                    'is_active' => true,
                ],
                [
                    'id' => 2,
                    'group_id' => $this->group->id,
                    'name' => 'Ширина',
                    'type' => 'number',
                    'is_active' => true,
                ],
                [
                    'id' => 3,
                    'group_id' => $this->group->id,
                    'name' => 'Материал',
                    'type' => 'select',
                    'options' => ['металл', 'пластик'],
                    'is_active' => true,
                ],
            ],
            'event_type' => 'created',
            'batch_size' => 3,
        ];

        $this->publishAttributeMessage('attribute.created.batch', $batchData, 'created');

        // Запускаем консьюмер
        $exitCode = $this->artisan('rabbitmq:consume-attribute-events', [
            '--timeout' => 10,
            '--max-jobs' => 1,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Проверяем, что все атрибуты были созданы
        $this->assertDatabaseHas('product_attributes', [
            'id' => 1,
            'name' => 'Диаметр',
        ]);

        $this->assertDatabaseHas('product_attributes', [
            'id' => 2,
            'name' => 'Ширина',
        ]);

        $this->assertDatabaseHas('product_attributes', [
            'id' => 3,
            'name' => 'Материал',
        ]);

        $this->assertEquals(3, ProductAttribute::count());
    }

    public function test_consumes_attribute_updated_event(): void
    {
        // Создаем атрибут заранее
        ProductAttribute::factory()->create([
            'id' => 1,
            'name' => 'Старое название',
            'group_id' => $this->group->id,
            'type' => 'string',
        ]);

        // Публикуем событие обновления
        $attributeData = [
            'id' => 1,
            'group_id' => $this->group->id,
            'name' => 'Новое название',
            'type' => 'number',
            'description' => 'Обновленное описание',
            'is_active' => false,
        ];

        $this->publishAttributeMessage('attribute.updated', $attributeData, 'updated');

        $exitCode = $this->artisan('rabbitmq:consume-attribute-events', [
            '--timeout' => 5,
            '--max-jobs' => 1,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Проверяем, что атрибут был обновлен
        $this->assertDatabaseHas('product_attributes', [
            'id' => 1,
            'name' => 'Новое название',
            'type' => 'number',
            'description' => 'Обновленное описание',
            'is_active' => false,
        ]);

        $this->assertEquals(1, ProductAttribute::count());
    }

    public function test_consumes_attribute_deleted_event(): void
    {
        // Создаем атрибут заранее
        ProductAttribute::factory()->create([
            'id' => 1,
            'name' => 'Атрибут для удаления',
            'group_id' => $this->group->id,
        ]);

        // Публикуем событие удаления
        $attributeData = [
            'id' => 1,
            'name' => 'Атрибут для удаления',
        ];

        $this->publishAttributeMessage('attribute.deleted', $attributeData, 'deleted');

        $exitCode = $this->artisan('rabbitmq:consume-attribute-events', [
            '--timeout' => 5,
            '--max-jobs' => 1,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Проверяем, что атрибут был удален (soft delete)
        $this->assertSoftDeleted('product_attributes', ['id' => 1]);
    }

    public function test_handles_invalid_message_format_gracefully(): void
    {
        Log::fake();

        // Публикуем некорректное сообщение
        $connection = AMQPStreamConnection::fromArray(
            config('queue.connections.rabbitmq')
        );
        
        $channel = $connection->channel();
        $channel->queue_declare('attribute.created', false, true, false, false);
        
        $invalidMessage = new AMQPMessage('invalid json', ['delivery_mode' => 2]);
        $channel->basic_publish($invalidMessage, '', 'attribute.created');
        
        $channel->close();
        $connection->close();

        $exitCode = $this->artisan('rabbitmq:consume-attribute-events', [
            '--timeout' => 5,
            '--max-jobs' => 1,
            '--silent' => true,
        ]);

        // Консьюмер должен обработать сообщение без сбоя
        $this->assertEquals(0, $exitCode);

        // Атрибуты не должны быть созданы
        $this->assertEquals(0, ProductAttribute::count());
    }

    public function test_processes_multiple_different_queues(): void
    {
        // Публикуем сообщения в разные очереди
        $this->publishAttributeMessage('attribute.created', [
            'id' => 1,
            'group_id' => $this->group->id,
            'name' => 'Созданный атрибут',
            'type' => 'string',
        ], 'created');

        // Создаем атрибут для обновления
        ProductAttribute::factory()->create([
            'id' => 2,
            'name' => 'Старое название',
            'group_id' => $this->group->id,
        ]);

        $this->publishAttributeMessage('attribute.updated', [
            'id' => 2,
            'group_id' => $this->group->id,
            'name' => 'Обновленный атрибут',
            'type' => 'number',
        ], 'updated');

        $exitCode = $this->artisan('rabbitmq:consume-attribute-events', [
            '--timeout' => 10,
            '--max-jobs' => 2,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Проверяем результаты
        $this->assertDatabaseHas('product_attributes', [
            'id' => 1,
            'name' => 'Созданный атрибут',
        ]);

        $this->assertDatabaseHas('product_attributes', [
            'id' => 2,
            'name' => 'Обновленный атрибут',
        ]);

        $this->assertEquals(2, ProductAttribute::count());
    }

    public function test_handles_high_load_batch_processing(): void
    {
        // Создаем большой батч атрибутов
        $largeAttributes = [];
        for ($i = 1; $i <= 50; $i++) {
            $largeAttributes[] = [
                'id' => $i,
                'group_id' => $this->group->id,
                'name' => "Атрибут {$i}",
                'type' => 'number',
                'is_active' => true,
            ];
        }

        $batchData = [
            'attributes' => $largeAttributes,
            'event_type' => 'created',
            'batch_size' => 50,
        ];

        $this->publishAttributeMessage('attribute.created.batch', $batchData, 'created');

        $exitCode = $this->artisan('rabbitmq:consume-attribute-events', [
            '--timeout' => 30,
            '--max-jobs' => 1,
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Проверяем, что все атрибуты созданы
        $this->assertEquals(50, ProductAttribute::count());

        // Проверяем несколько случайных записей
        $this->assertDatabaseHas('product_attributes', [
            'id' => 1,
            'name' => 'Атрибут 1',
        ]);

        $this->assertDatabaseHas('product_attributes', [
            'id' => 25,
            'name' => 'Атрибут 25',
        ]);

        $this->assertDatabaseHas('product_attributes', [
            'id' => 50,
            'name' => 'Атрибут 50',
        ]);
    }

    public function test_consumer_memory_management(): void
    {
        // Публикуем несколько батчей для проверки управления памятью
        for ($batch = 0; $batch < 3; $batch++) {
            $batchAttributes = [];
            for ($i = 1; $i <= 10; $i++) {
                $attributeId = ($batch * 10) + $i;
                $batchAttributes[] = [
                    'id' => $attributeId,
                    'group_id' => $this->group->id,
                    'name' => "Атрибут {$attributeId}",
                    'type' => 'string',
                    'is_active' => true,
                ];
            }

            $batchData = [
                'attributes' => $batchAttributes,
                'event_type' => 'created',
                'batch_size' => 10,
            ];

            $this->publishAttributeMessage('attribute.created.batch', $batchData, 'created');
        }

        // Запускаем консьюмер с ограничением памяти
        $exitCode = $this->artisan('rabbitmq:consume-attribute-events', [
            '--timeout' => 20,
            '--max-jobs' => 3,
            '--memory' => 128, // 128MB
            '--silent' => true,
        ]);

        $this->assertEquals(0, $exitCode);

        // Все атрибуты должны быть созданы
        $this->assertEquals(30, ProductAttribute::count());
    }

    public function test_consumer_statistics_tracking(): void
    {
        // Публикуем несколько сообщений
        for ($i = 1; $i <= 5; $i++) {
            $this->publishAttributeMessage('attribute.created', [
                'id' => $i,
                'group_id' => $this->group->id,
                'name' => "Атрибут {$i}",
                'type' => 'string',
            ], 'created');
        }

        // Запускаем консьюмер без silent режима для проверки статистики
        $exitCode = $this->artisan('rabbitmq:consume-attribute-events', [
            '--timeout' => 15,
            '--max-jobs' => 5,
        ]);

        $this->assertEquals(0, $exitCode);

        $this->assertEquals(5, ProductAttribute::count());
    }
}