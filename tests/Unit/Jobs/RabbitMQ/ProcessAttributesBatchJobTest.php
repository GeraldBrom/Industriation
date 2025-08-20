<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs\RabbitMQ;

use App\Jobs\RabbitMQ\ProcessAttributesBatchJob;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ProcessAttributesBatchJobTest extends TestCase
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
    }

    private function getValidAttributesData(): array
    {
        return [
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
                'options' => ['металл', 'пластик', 'дерево'],
                'is_active' => true,
            ],
        ];
    }

    public function test_processes_batch_of_attributes_successfully(): void
    {
        $attributesData = $this->getValidAttributesData();

        $job = new ProcessAttributesBatchJob($attributesData, 'created', true, true);
        $job->handle();

        foreach ($attributesData as $data) {
            $this->assertDatabaseHas('product_attributes', [
                'id' => $data['id'],
                'name' => $data['name'],
                'type' => $data['type'],
                'group_id' => $this->group->id,
            ]);
        }

        $this->assertEquals(3, ProductAttribute::count());
    }

    public function test_handles_mixed_operations_in_batch(): void
    {
        // Создаем один атрибут заранее для update операции
        ProductAttribute::factory()->create([
            'id' => 1,
            'name' => 'Старое название',
            'group_id' => $this->group->id,
        ]);

        $attributesData = [
            [
                'id' => 1,
                'group_id' => $this->group->id,
                'name' => 'Новое название', // Будет обновлено
                'type' => 'number',
                'is_active' => true,
            ],
            [
                'id' => 2,
                'group_id' => $this->group->id,
                'name' => 'Новый атрибут', // Будет создан
                'type' => 'string',
                'is_active' => true,
            ],
        ];

        $job = new ProcessAttributesBatchJob($attributesData, 'created', true, true);
        $job->handle();

        $this->assertDatabaseHas('product_attributes', [
            'id' => 1,
            'name' => 'Новое название',
        ]);

        $this->assertDatabaseHas('product_attributes', [
            'id' => 2,
            'name' => 'Новый атрибут',
        ]);

        $this->assertEquals(2, ProductAttribute::count());
    }

    public function test_processes_update_batch_successfully(): void
    {
        // Создаем атрибуты заранее
        foreach ($this->getValidAttributesData() as $data) {
            ProductAttribute::factory()->create([
                'id' => $data['id'],
                'name' => 'Старое название ' . $data['id'],
                'group_id' => $this->group->id,
            ]);
        }

        $attributesData = $this->getValidAttributesData();

        $job = new ProcessAttributesBatchJob($attributesData, 'updated', true, true);
        $job->handle();

        foreach ($attributesData as $data) {
            $this->assertDatabaseHas('product_attributes', [
                'id' => $data['id'],
                'name' => $data['name'], // Новое название
                'type' => $data['type'],
            ]);
        }
    }

    public function test_handles_errors_in_individual_attributes_gracefully(): void
    {
        $attributesData = [
            [
                'id' => 1,
                'group_id' => $this->group->id,
                'name' => 'Валидный атрибут',
                'type' => 'number',
                'is_active' => true,
            ],
            [
                'id' => null, // Некорректные данные
                'name' => null,
            ],
            [
                'id' => 3,
                'group_id' => $this->group->id,
                'name' => 'Еще один валидный атрибут',
                'type' => 'string',
                'is_active' => true,
            ],
        ];

        Log::shouldReceive('error')
            ->once()
            ->with('Batch attribute processing error', \Mockery::any());

        $job = new ProcessAttributesBatchJob($attributesData, 'created', true, true);
        $job->handle();

        // Валидные атрибуты должны быть созданы
        $this->assertDatabaseHas('product_attributes', [
            'id' => 1,
            'name' => 'Валидный атрибут',
        ]);

        $this->assertDatabaseHas('product_attributes', [
            'id' => 3,
            'name' => 'Еще один валидный атрибут',
        ]);

        // Всего должно быть 2 атрибута (невалидный не создался)
        $this->assertEquals(2, ProductAttribute::count());
    }

    public function test_logs_processing_summary_when_not_quiet(): void
    {
        $attributesData = $this->getValidAttributesData();

        Log::shouldReceive('info')
            ->once()
            ->with('Batch attributes processing completed', [
                'processed' => 3,
                'errors' => 0,
                'total' => 3
            ]);

        $job = new ProcessAttributesBatchJob($attributesData, 'created', false, true);
        $job->handle();
    }

    public function test_does_not_log_when_quiet(): void
    {
        $attributesData = $this->getValidAttributesData();

        Log::shouldNotReceive('info');

        $job = new ProcessAttributesBatchJob($attributesData, 'created', true, true);
        $job->handle();

        $this->assertEquals(3, ProductAttribute::count());
    }

    public function test_handles_empty_batch(): void
    {
        $job = new ProcessAttributesBatchJob([], 'created', false, true);
        $job->handle();

        $this->assertEquals(0, ProductAttribute::count());

        Log::shouldReceive('info')
            ->once()
            ->with('Batch attributes processing completed', [
                'processed' => 0,
                'errors' => 0,
                'total' => 0
            ]);

        // Повторный запуск с логированием
        $job = new ProcessAttributesBatchJob([], 'created', false, true);
        $job->handle();
    }

    public function test_tracks_processing_statistics_correctly(): void
    {
        $attributesData = [
            [
                'id' => 1,
                'group_id' => $this->group->id,
                'name' => 'Успешный атрибут 1',
                'type' => 'number',
            ],
            [
                'id' => null, // Ошибка
                'name' => null,
            ],
            [
                'id' => 3,
                'group_id' => $this->group->id,
                'name' => 'Успешный атрибут 2',
                'type' => 'string',
            ],
            [
                'id' => null, // Еще одна ошибка
                'name' => null,
            ],
        ];

        Log::shouldReceive('error')->twice(); // Две ошибки

        Log::shouldReceive('info')
            ->once()
            ->with('Batch attributes processing completed', [
                'processed' => 2,
                'errors' => 2,
                'total' => 4
            ]);

        $job = new ProcessAttributesBatchJob($attributesData, 'created', false, true);
        $job->handle();

        $this->assertEquals(2, ProductAttribute::count());
    }

    public function test_handles_different_event_types(): void
    {
        $attributesData = $this->getValidAttributesData();

        // Тестируем created
        $job = new ProcessAttributesBatchJob($attributesData, 'created', true, true);
        $job->handle();
        $this->assertEquals(3, ProductAttribute::count());

        // Тестируем updated
        $job = new ProcessAttributesBatchJob($attributesData, 'updated', true, true);
        $job->handle();
        $this->assertEquals(3, ProductAttribute::count()); // Те же атрибуты

        // Тестируем deleted
        $job = new ProcessAttributesBatchJob([['id' => 1, 'name' => 'Test']], 'deleted', true, true);
        $job->handle();
        $this->assertEquals(2, ProductAttribute::count()); // Один удален
    }

    public function test_preserves_attribute_data_integrity(): void
    {
        $complexData = [
            [
                'id' => 1,
                'group_id' => $this->group->id,
                'name' => 'Сложный атрибут',
                'display_name' => 'Отображаемое название',
                'type' => 'select',
                'options' => ['вариант1', 'вариант2', 'вариант3'],
                'is_required' => true,
                'is_filterable' => true,
                'priority' => 10,
                'annotations' => ['validation' => 'required', 'max_length' => 50],
            ]
        ];

        $job = new ProcessAttributesBatchJob($complexData, 'created', true, true);
        $job->handle();

        $attribute = ProductAttribute::find(1);
        $this->assertEquals('Сложный атрибут', $attribute->name);
        $this->assertEquals('Отображаемое название', $attribute->display_name);
        $this->assertEquals(['вариант1', 'вариант2', 'вариант3'], $attribute->options);
        $this->assertTrue($attribute->is_required);
        $this->assertTrue($attribute->is_filterable);
        $this->assertEquals(10, $attribute->priority);
        $this->assertEquals(['validation' => 'required', 'max_length' => 50], $attribute->annotations);
    }
}