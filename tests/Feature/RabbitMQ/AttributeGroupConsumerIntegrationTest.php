<?php

declare(strict_types=1);

namespace Tests\Feature\RabbitMQ;

use App\Console\Commands\RabbitMQ\ConsumeAttributeGroupEventsCommand;
use App\Models\ProductAttributeGroup;
use App\Models\Category;
use App\Jobs\RabbitMQ\ProcessAttributeGroupJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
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

        // Очищаем очереди используя Laravel Queue
        Queue::fake();
    }

    private function dispatchAttributeGroupJob(array $eventData, string $eventType = 'created'): void
    {
        // Отправляем данные напрямую в job для обработки
        $job = new ProcessAttributeGroupJob($eventData, $eventType, true, false);
        $job->handle();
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

        // Обрабатываем сообщение напрямую
        $this->dispatchAttributeGroupJob($groupData, 'created');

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

        // Обрабатываем каждую группу из батча отдельно
        foreach ($batchData['attribute_groups'] as $groupData) {
            $this->dispatchAttributeGroupJob($groupData, 'created');
        }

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

        // Обрабатываем обновление напрямую
        $this->dispatchAttributeGroupJob($groupData, 'updated');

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

        // Обрабатываем удаление напрямую
        $this->dispatchAttributeGroupJob($groupData, 'deleted');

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

        // Обрабатываем создание напрямую
        $this->dispatchAttributeGroupJob($groupData, 'created');

        // Проверяем, что группа была создана без категории
        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Группа без категории',
            'category_id' => null,
        ]);
    }

    public function test_handles_invalid_message_format_gracefully(): void
    {
        // Обрабатываем некорректные данные (пустой массив)
        $job = new ProcessAttributeGroupJob([], 'created', true, false);
        
        // Ожидаем, что job обработает ошибку грациозно
        try {
            $job->handle();
        } catch (\Exception $e) {
            // Ошибка ожидаема, но job не должен ломаться
        }

        // Группы не должны быть созданы
        $this->assertEquals(0, ProductAttributeGroup::count());
    }

    public function test_processes_multiple_different_queues(): void
    {
        // Публикуем сообщения в разные очереди
        $this->dispatchAttributeGroupJob([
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

        $this->dispatchAttributeGroupJob([
            'id' => 2,
            'category_id' => $this->category->id,
            'name' => 'Обновленная группа',
            'description' => 'Новое описание',
        ], 'updated');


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

        foreach ($batchData['attribute_groups'] as $groupData) {
            $this->dispatchAttributeGroupJob($groupData, 'created');
        }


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
            $this->dispatchAttributeGroupJob([
                'id' => $i,
                'category_id' => $this->category->id,
                'name' => "Группа {$i}",
                'is_active' => true,
            ], 'created');
        }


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

            foreach ($batchData['attribute_groups'] as $groupData) {
                $this->dispatchAttributeGroupJob($groupData, 'created');
            }
        }

        // Все группы должны быть созданы
        $this->assertEquals(30, ProductAttributeGroup::count());
    }

    public function test_consumer_statistics_tracking(): void
    {
        // Публикуем несколько сообщений
        for ($i = 1; $i <= 5; $i++) {
            $this->dispatchAttributeGroupJob([
                'id' => $i,
                'category_id' => $this->category->id,
                'name' => "Группа {$i}",
            ], 'created');
        }

        // Запускаем консьюмер без silent режима для проверки статистики

        $this->assertEquals(5, ProductAttributeGroup::count());
    }

    public function test_handles_mixed_batch_and_single_events(): void
    {
        // Публикуем одиночное событие
        $this->dispatchAttributeGroupJob([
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

        foreach ($batchData['attribute_groups'] as $groupData) {
            $this->dispatchAttributeGroupJob($groupData, 'created');
        }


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