<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs\RabbitMQ;

use App\Jobs\RabbitMQ\ProcessAttributeGroupsBatchJob;
use App\Models\ProductAttributeGroup;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ProcessAttributeGroupsBatchJobTest extends TestCase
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
    }

    private function getValidGroupsData(): array
    {
        return [
            [
                'id' => 1,
                'category_id' => $this->category->id,
                'name' => 'Основные характеристики',
                'description' => 'Основные технические параметры',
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
                'name' => 'Габаритные размеры',
                'description' => 'Размеры и масса',
                'order_index' => 3,
                'is_active' => false,
            ],
        ];
    }

    public function test_processes_batch_of_attribute_groups_successfully(): void
    {
        $groupsData = $this->getValidGroupsData();

        $job = new ProcessAttributeGroupsBatchJob($groupsData, 'created', true, true);
        $job->handle();

        foreach ($groupsData as $data) {
            $this->assertDatabaseHas('product_attribute_groups', [
                'id' => $data['id'],
                'name' => $data['name'],
                'description' => $data['description'],
                'category_id' => $this->category->id,
                'order_index' => $data['order_index'],
                'is_active' => $data['is_active'],
            ]);
        }

        $this->assertEquals(3, ProductAttributeGroup::count());
    }

    public function test_handles_mixed_operations_in_batch(): void
    {
        // Создаем одну группу заранее для update операции
        ProductAttributeGroup::factory()->create([
            'id' => 1,
            'name' => 'Старое название',
            'category_id' => $this->category->id,
        ]);

        $groupsData = [
            [
                'id' => 1,
                'category_id' => $this->category->id,
                'name' => 'Обновленное название', // Будет обновлено
                'description' => 'Новое описание',
                'is_active' => true,
            ],
            [
                'id' => 2,
                'category_id' => $this->category->id,
                'name' => 'Новая группа', // Будет создана
                'description' => 'Описание новой группы',
                'is_active' => true,
            ],
        ];

        $job = new ProcessAttributeGroupsBatchJob($groupsData, 'created', true, true);
        $job->handle();

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Обновленное название',
        ]);

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 2,
            'name' => 'Новая группа',
        ]);

        $this->assertEquals(2, ProductAttributeGroup::count());
    }

    public function test_processes_update_batch_successfully(): void
    {
        // Создаем группы заранее
        foreach ($this->getValidGroupsData() as $data) {
            ProductAttributeGroup::factory()->create([
                'id' => $data['id'],
                'name' => 'Старое название ' . $data['id'],
                'category_id' => $this->category->id,
            ]);
        }

        $groupsData = $this->getValidGroupsData();

        $job = new ProcessAttributeGroupsBatchJob($groupsData, 'updated', true, true);
        $job->handle();

        foreach ($groupsData as $data) {
            $this->assertDatabaseHas('product_attribute_groups', [
                'id' => $data['id'],
                'name' => $data['name'], // Новое название
                'description' => $data['description'],
            ]);
        }
    }

    public function test_handles_errors_in_individual_groups_gracefully(): void
    {
        $groupsData = [
            [
                'id' => 1,
                'category_id' => $this->category->id,
                'name' => 'Валидная группа',
                'is_active' => true,
            ],
            [
                'id' => null, // Некорректные данные
                'name' => null,
            ],
            [
                'id' => 3,
                'category_id' => $this->category->id,
                'name' => 'Еще одна валидная группа',
                'is_active' => true,
            ],
        ];

        Log::shouldReceive('error')
            ->once()
            ->with('Batch attribute group processing error', \Mockery::any());

        $job = new ProcessAttributeGroupsBatchJob($groupsData, 'created', true, true);
        $job->handle();

        // Валидные группы должны быть созданы
        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Валидная группа',
        ]);

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 3,
            'name' => 'Еще одна валидная группа',
        ]);

        // Всего должно быть 2 группы (невалидная не создалась)
        $this->assertEquals(2, ProductAttributeGroup::count());
    }

    public function test_logs_processing_summary_when_not_quiet(): void
    {
        $groupsData = $this->getValidGroupsData();

        Log::shouldReceive('info')
            ->once()
            ->with('Batch attribute groups processing completed', [
                'processed' => 3,
                'errors' => 0,
                'total' => 3
            ]);

        $job = new ProcessAttributeGroupsBatchJob($groupsData, 'created', false, true);
        $job->handle();
    }

    public function test_does_not_log_when_quiet(): void
    {
        $groupsData = $this->getValidGroupsData();

        Log::shouldNotReceive('info');

        $job = new ProcessAttributeGroupsBatchJob($groupsData, 'created', true, true);
        $job->handle();

        $this->assertEquals(3, ProductAttributeGroup::count());
    }

    public function test_handles_empty_batch(): void
    {
        $job = new ProcessAttributeGroupsBatchJob([], 'created', false, true);
        $job->handle();

        $this->assertEquals(0, ProductAttributeGroup::count());

        Log::shouldReceive('info')
            ->once()
            ->with('Batch attribute groups processing completed', [
                'processed' => 0,
                'errors' => 0,
                'total' => 0
            ]);

        // Повторный запуск с логированием
        $job = new ProcessAttributeGroupsBatchJob([], 'created', false, true);
        $job->handle();
    }

    public function test_tracks_processing_statistics_correctly(): void
    {
        $groupsData = [
            [
                'id' => 1,
                'category_id' => $this->category->id,
                'name' => 'Успешная группа 1',
            ],
            [
                'id' => null, // Ошибка
                'name' => null,
            ],
            [
                'id' => 3,
                'category_id' => $this->category->id,
                'name' => 'Успешная группа 2',
            ],
            [
                'id' => null, // Еще одна ошибка
                'name' => null,
            ],
        ];

        Log::shouldReceive('error')->twice(); // Две ошибки

        Log::shouldReceive('info')
            ->once()
            ->with('Batch attribute groups processing completed', [
                'processed' => 2,
                'errors' => 2,
                'total' => 4
            ]);

        $job = new ProcessAttributeGroupsBatchJob($groupsData, 'created', false, true);
        $job->handle();

        $this->assertEquals(2, ProductAttributeGroup::count());
    }

    public function test_handles_different_event_types(): void
    {
        $groupsData = $this->getValidGroupsData();

        // Тестируем created
        $job = new ProcessAttributeGroupsBatchJob($groupsData, 'created', true, true);
        $job->handle();
        $this->assertEquals(3, ProductAttributeGroup::count());

        // Тестируем updated
        $job = new ProcessAttributeGroupsBatchJob($groupsData, 'updated', true, true);
        $job->handle();
        $this->assertEquals(3, ProductAttributeGroup::count()); // Те же группы

        // Тестируем deleted
        $job = new ProcessAttributeGroupsBatchJob([['id' => 1, 'name' => 'Test']], 'deleted', true, true);
        $job->handle();
        $this->assertEquals(2, ProductAttributeGroup::count()); // Одна удалена
    }

    public function test_handles_groups_without_category(): void
    {
        $groupsData = [
            [
                'id' => 1,
                'name' => 'Группа без категории',
                'description' => 'Описание группы',
                'is_active' => true,
            ],
        ];

        $job = new ProcessAttributeGroupsBatchJob($groupsData, 'created', true, true);
        $job->handle();

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Группа без категории',
            'category_id' => null,
        ]);
    }

    public function test_preserves_group_data_integrity(): void
    {
        $complexData = [
            [
                'id' => 1,
                'category_id' => $this->category->id,
                'name' => 'Сложная группа',
                'description' => 'Детальное описание группы атрибутов',
                'order_index' => 99,
                'is_active' => false,
                'created_at' => '2024-01-01 10:00:00',
                'updated_at' => '2024-01-01 11:00:00',
            ]
        ];

        $job = new ProcessAttributeGroupsBatchJob($complexData, 'created', true, true);
        $job->handle();

        $group = ProductAttributeGroup::find(1);
        $this->assertEquals('Сложная группа', $group->name);
        $this->assertEquals('Детальное описание группы атрибутов', $group->description);
        $this->assertEquals($this->category->id, $group->category_id);
        $this->assertEquals(99, $group->order_index);
        $this->assertFalse($group->is_active);
    }

    public function test_handles_large_batch_efficiently(): void
    {
        // Создаем большой батч из 100 групп
        $largeGroupsData = [];
        for ($i = 1; $i <= 100; $i++) {
            $largeGroupsData[] = [
                'id' => $i,
                'category_id' => $this->category->id,
                'name' => "Группа {$i}",
                'description' => "Описание группы {$i}",
                'order_index' => $i,
                'is_active' => true,
            ];
        }

        $job = new ProcessAttributeGroupsBatchJob($largeGroupsData, 'created', true, true);
        $job->handle();

        $this->assertEquals(100, ProductAttributeGroup::count());

        // Проверяем несколько случайных записей
        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Группа 1',
        ]);

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 50,
            'name' => 'Группа 50',
        ]);

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 100,
            'name' => 'Группа 100',
        ]);
    }
}