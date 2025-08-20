<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs\RabbitMQ;

use App\Jobs\RabbitMQ\ProcessAttributeJob;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ProcessAttributeJobTest extends TestCase
{
    use RefreshDatabase;

    private array $validAttributeData;
    private ProductAttributeGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->group = ProductAttributeGroup::factory()->create([
            'name' => 'Технические характеристики',
            'is_active' => true,
        ]);

        $this->validAttributeData = [
            'id' => 1,
            'group_id' => $this->group->id,
            'name' => 'Диаметр',
            'display_name' => 'Диаметр отверстия',
            'alias' => 'diameter',
            'type' => 'number',
            'description' => 'Диаметр отверстия в мм',
            'unit' => 'мм',
            'options' => null,
            'is_required' => false,
            'is_filterable' => true,
            'is_range' => false,
            'order_index' => 1,
            'priority' => 1,
            'annotations' => ['min' => 0, 'max' => 1000],
            'is_active' => true,
            'metric_id' => null,
            'value_class' => null,
            'created_at' => '2024-01-01 12:00:00',
            'updated_at' => '2024-01-01 12:00:00',
        ];
    }

    public function test_validates_event_data(): void
    {
        Log::shouldReceive('warning')->once();

        $invalidData = ['name' => 'Test']; // Missing required 'id' field
        $job = new ProcessAttributeJob($invalidData, 'created', true);
        $job->handle();

        $this->assertDatabaseMissing('product_attributes', ['name' => 'Test']);
    }

    public function test_handles_attribute_created_successfully(): void
    {
        $job = new ProcessAttributeJob($this->validAttributeData, 'created', true);
        $job->handle();

        $this->assertDatabaseHas('product_attributes', [
            'id' => 1,
            'name' => 'Диаметр',
            'display_name' => 'Диаметр отверстия',
            'alias' => 'diameter',
            'type' => 'number',
            'group_id' => $this->group->id,
            'is_active' => true,
        ]);
    }

    public function test_handles_attribute_created_with_existing_id(): void
    {
        // Создаем атрибут с тем же ID
        ProductAttribute::factory()->create([
            'id' => 1,
            'name' => 'Старое имя',
            'group_id' => $this->group->id,
        ]);

        Log::shouldReceive('info')->once()
            ->with('Attribute already exists, updating instead', ['id' => 1]);

        $job = new ProcessAttributeJob($this->validAttributeData, 'created', false);
        $job->handle();

        // Проверяем, что атрибут был обновлен, а не создан новый
        $this->assertDatabaseHas('product_attributes', [
            'id' => 1,
            'name' => 'Диаметр', // Новое имя
        ]);

        $this->assertEquals(1, ProductAttribute::count());
    }

    public function test_handles_attribute_updated_successfully(): void
    {
        ProductAttribute::factory()->create([
            'id' => 1,
            'name' => 'Старое имя',
            'group_id' => $this->group->id,
        ]);

        $job = new ProcessAttributeJob($this->validAttributeData, 'updated', true);
        $job->handle();

        $this->assertDatabaseHas('product_attributes', [
            'id' => 1,
            'name' => 'Диаметр',
            'display_name' => 'Диаметр отверстия',
        ]);
    }

    public function test_handles_attribute_updated_with_non_existing_id(): void
    {
        Log::shouldReceive('info')->once()
            ->with('Attribute not found, creating new one', ['id' => 1]);

        $job = new ProcessAttributeJob($this->validAttributeData, 'updated', false);
        $job->handle();

        $this->assertDatabaseHas('product_attributes', [
            'id' => 1,
            'name' => 'Диаметр',
        ]);
    }

    public function test_handles_attribute_deleted_successfully(): void
    {
        $attribute = ProductAttribute::factory()->create([
            'id' => 1,
            'name' => 'Диаметр',
            'group_id' => $this->group->id,
        ]);

        $job = new ProcessAttributeJob(['id' => 1, 'name' => 'Диаметр'], 'deleted', true);
        $job->handle();

        $this->assertSoftDeleted('product_attributes', ['id' => 1]);
    }

    public function test_handles_attribute_deleted_with_non_existing_id(): void
    {
        Log::shouldReceive('info')->once()
            ->with('Attribute not found for deletion', ['id' => 999]);

        $job = new ProcessAttributeJob(['id' => 999, 'name' => 'Test'], 'deleted', false);
        $job->handle();

        // Никаких изменений в БД не должно быть
        $this->assertEquals(0, ProductAttribute::count());
    }

    public function test_handles_unknown_event_type(): void
    {
        Log::shouldReceive('warning')->once()
            ->with('Unknown attribute event type', [
                'event_type' => 'unknown',
                'data' => $this->validAttributeData
            ]);

        $job = new ProcessAttributeJob($this->validAttributeData, 'unknown', false);
        $job->handle();

        $this->assertDatabaseMissing('product_attributes', ['name' => 'Диаметр']);
    }

    public function test_fills_all_attribute_data_correctly(): void
    {
        $fullData = [
            'id' => 2,
            'group_id' => $this->group->id,
            'name' => 'Ширина',
            'display_name' => 'Ширина изделия',
            'alias' => 'width',
            'type' => 'select',
            'description' => 'Ширина в мм',
            'unit' => 'мм',
            'options' => ['10', '20', '30'],
            'is_required' => true,
            'is_filterable' => true,
            'is_range' => true,
            'order_index' => 5,
            'priority' => 10,
            'annotations' => ['validation' => 'required'],
            'is_active' => false,
            'metric_id' => 123,
            'value_class' => 'App\\Models\\SomeModel',
            'created_at' => '2024-02-01 10:00:00',
            'updated_at' => '2024-02-01 11:00:00',
        ];

        $job = new ProcessAttributeJob($fullData, 'created', true);
        $job->handle();

        $attribute = ProductAttribute::find(2);
        $this->assertNotNull($attribute);
        $this->assertEquals('Ширина', $attribute->name);
        $this->assertEquals('Ширина изделия', $attribute->display_name);
        $this->assertEquals('width', $attribute->alias);
        $this->assertEquals('select', $attribute->type);
        $this->assertEquals('Ширина в мм', $attribute->description);
        $this->assertEquals('мм', $attribute->unit);
        $this->assertEquals(['10', '20', '30'], $attribute->options);
        $this->assertTrue($attribute->is_required);
        $this->assertTrue($attribute->is_filterable);
        $this->assertTrue($attribute->is_range);
        $this->assertEquals(5, $attribute->order_index);
        $this->assertEquals(10, $attribute->priority);
        $this->assertEquals(['validation' => 'required'], $attribute->annotations);
        $this->assertFalse($attribute->is_active);
        $this->assertEquals(123, $attribute->metric_id);
        $this->assertEquals('App\\Models\\SomeModel', $attribute->value_class);
    }

    public function test_handles_json_strings_in_options_and_annotations(): void
    {
        $dataWithJsonStrings = [
            'id' => 3,
            'name' => 'Test Attribute',
            'group_id' => $this->group->id,
            'options' => '["option1", "option2", "option3"]',
            'annotations' => '{"rule": "required", "max": 100}',
        ];

        $job = new ProcessAttributeJob($dataWithJsonStrings, 'created', true);
        $job->handle();

        $attribute = ProductAttribute::find(3);
        $this->assertEquals(['option1', 'option2', 'option3'], $attribute->options);
        $this->assertEquals(['rule' => 'required', 'max' => 100], $attribute->annotations);
    }

    public function test_logs_errors_and_rethrows_exceptions(): void
    {
        Log::shouldReceive('error')->once();

        // Принуждаем к ошибке, используя неправильные данные
        $this->expectException(\Exception::class);

        $job = new ProcessAttributeJob(['id' => null, 'name' => null], 'created', true);
        $job->handle();
    }
}