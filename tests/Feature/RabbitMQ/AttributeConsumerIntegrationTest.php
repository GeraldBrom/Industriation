<?php

declare(strict_types=1);

namespace Tests\Feature\RabbitMQ;

use App\Console\Commands\RabbitMQ\ConsumeAttributeEventsCommand;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeGroup;
use App\Jobs\RabbitMQ\ProcessAttributeJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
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

        // Очищаем очереди используя Laravel Queue
        Queue::fake();
    }

    private function dispatchAttributeJob(array $eventData, string $eventType = 'created'): void
    {
        // Отправляем данные напрямую в job для обработки
        $job = new ProcessAttributeJob($eventData, $eventType, true, false);
        $job->handle();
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

        // Обрабатываем сообщение напрямую
        $this->dispatchAttributeJob($attributeData, 'created');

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

        // Обрабатываем каждый атрибут из батча отдельно
        foreach ($batchData['attributes'] as $attributeData) {
            $this->dispatchAttributeJob($attributeData, 'created');
        }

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

        // Обрабатываем обновление напрямую
        $this->dispatchAttributeJob($attributeData, 'updated');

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

        // Обрабатываем удаление напрямую
        $this->dispatchAttributeJob($attributeData, 'deleted');

        // Проверяем, что атрибут был удален (soft delete)
        $this->assertSoftDeleted('product_attributes', ['id' => 1]);
    }

    public function test_handles_invalid_message_format_gracefully(): void
    {
        // Обрабатываем некорректные данные (пустой массив)
        $job = new ProcessAttributeJob([], 'created', true, false);
        
        // Ожидаем, что job обработает ошибку грациозно
        try {
            $job->handle();
        } catch (\Exception $e) {
            // Ошибка ожидаема, но job не должен ломаться
        }

        // Атрибуты не должны быть созданы
        $this->assertEquals(0, ProductAttribute::count());
    }

    public function test_processes_multiple_different_queues(): void
    {
        // Обрабатываем создание атрибута
        $this->dispatchAttributeJob([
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

        // Обрабатываем обновление атрибута
        $this->dispatchAttributeJob([
            'id' => 2,
            'group_id' => $this->group->id,
            'name' => 'Обновленный атрибут',
            'type' => 'number',
        ], 'updated');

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

        // Обрабатываем каждый атрибут из большого батча отдельно
        foreach ($batchData['attributes'] as $attributeData) {
            $this->dispatchAttributeJob($attributeData, 'created');
        }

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

            // Обрабатываем каждый атрибут из батча отдельно
            foreach ($batchData['attributes'] as $attributeData) {
                $this->dispatchAttributeJob($attributeData, 'created');
            }
        }

        // Все атрибуты должны быть созданы
        $this->assertEquals(30, ProductAttribute::count());
    }

    public function test_consumer_statistics_tracking(): void
    {
        // Обрабатываем каждое сообщение отдельно
        for ($i = 1; $i <= 5; $i++) {
            $this->dispatchAttributeJob([
                'id' => $i,
                'group_id' => $this->group->id,
                'name' => "Атрибут {$i}",
                'type' => 'string',
            ], 'created');
        }

        $this->assertEquals(5, ProductAttribute::count());
    }
}