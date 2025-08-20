<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs\RabbitMQ;

use App\Jobs\RabbitMQ\ProcessAttributeGroupJob;
use App\Models\ProductAttributeGroup;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ProcessAttributeGroupJobTest extends TestCase
{
    use RefreshDatabase;

    private array $validGroupData;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::factory()->create([
            'name' => 'Электродвигатели',
            'is_active' => true,
        ]);

        $this->validGroupData = [
            'id' => 1,
            'category_id' => $this->category->id,
            'name' => 'Основные характеристики',
            'description' => 'Основные технические характеристики',
            'order_index' => 1,
            'is_active' => true,
            'created_at' => '2024-01-01 12:00:00',
            'updated_at' => '2024-01-01 12:00:00',
        ];
    }

    public function test_validates_event_data(): void
    {
        Log::shouldReceive('warning')->once();

        $invalidData = ['name' => 'Test']; // Missing required 'id' field
        $job = new ProcessAttributeGroupJob($invalidData, 'created', true);
        $job->handle();

        $this->assertDatabaseMissing('product_attribute_groups', ['name' => 'Test']);
    }

    public function test_handles_attribute_group_created_successfully(): void
    {
        $job = new ProcessAttributeGroupJob($this->validGroupData, 'created', true);
        $job->handle();

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Основные характеристики',
            'description' => 'Основные технические характеристики',
            'category_id' => $this->category->id,
            'order_index' => 1,
            'is_active' => true,
        ]);
    }

    public function test_handles_attribute_group_created_with_existing_id(): void
    {
        // Создаем группу с тем же ID
        ProductAttributeGroup::factory()->create([
            'id' => 1,
            'name' => 'Старое название',
            'category_id' => $this->category->id,
        ]);

        Log::shouldReceive('info')->once()
            ->with('Attribute group already exists, updating instead', ['id' => 1]);

        $job = new ProcessAttributeGroupJob($this->validGroupData, 'created', false);
        $job->handle();

        // Проверяем, что группа была обновлена, а не создана новая
        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Основные характеристики', // Новое название
        ]);

        $this->assertEquals(1, ProductAttributeGroup::count());
    }

    public function test_handles_attribute_group_updated_successfully(): void
    {
        ProductAttributeGroup::factory()->create([
            'id' => 1,
            'name' => 'Старое название',
            'category_id' => $this->category->id,
        ]);

        $job = new ProcessAttributeGroupJob($this->validGroupData, 'updated', true);
        $job->handle();

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Основные характеристики',
            'description' => 'Основные технические характеристики',
        ]);
    }

    public function test_handles_attribute_group_updated_with_non_existing_id(): void
    {
        Log::shouldReceive('info')->once()
            ->with('Attribute group not found, creating new one', ['id' => 1]);

        $job = new ProcessAttributeGroupJob($this->validGroupData, 'updated', false);
        $job->handle();

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 1,
            'name' => 'Основные характеристики',
        ]);
    }

    public function test_handles_attribute_group_deleted_successfully(): void
    {
        $group = ProductAttributeGroup::factory()->create([
            'id' => 1,
            'name' => 'Основные характеристики',
            'category_id' => $this->category->id,
        ]);

        $job = new ProcessAttributeGroupJob(['id' => 1, 'name' => 'Основные характеристики'], 'deleted', true);
        $job->handle();

        $this->assertSoftDeleted('product_attribute_groups', ['id' => 1]);
    }

    public function test_handles_attribute_group_deleted_with_non_existing_id(): void
    {
        Log::shouldReceive('info')->once()
            ->with('Attribute group not found for deletion', ['id' => 999]);

        $job = new ProcessAttributeGroupJob(['id' => 999, 'name' => 'Test'], 'deleted', false);
        $job->handle();

        // Никаких изменений в БД не должно быть
        $this->assertEquals(0, ProductAttributeGroup::count());
    }

    public function test_handles_unknown_event_type(): void
    {
        Log::shouldReceive('warning')->once()
            ->with('Unknown attribute group event type', [
                'event_type' => 'unknown',
                'data' => $this->validGroupData
            ]);

        $job = new ProcessAttributeGroupJob($this->validGroupData, 'unknown', false);
        $job->handle();

        $this->assertDatabaseMissing('product_attribute_groups', ['name' => 'Основные характеристики']);
    }

    public function test_fills_all_attribute_group_data_correctly(): void
    {
        $fullData = [
            'id' => 2,
            'category_id' => $this->category->id,
            'name' => 'Дополнительные характеристики',
            'description' => 'Дополнительные технические параметры',
            'order_index' => 10,
            'is_active' => false,
            'created_at' => '2024-02-01 10:00:00',
            'updated_at' => '2024-02-01 11:00:00',
        ];

        $job = new ProcessAttributeGroupJob($fullData, 'created', true);
        $job->handle();

        $group = ProductAttributeGroup::find(2);
        $this->assertNotNull($group);
        $this->assertEquals('Дополнительные характеристики', $group->name);
        $this->assertEquals('Дополнительные технические параметры', $group->description);
        $this->assertEquals($this->category->id, $group->category_id);
        $this->assertEquals(10, $group->order_index);
        $this->assertFalse($group->is_active);
    }

    public function test_handles_minimal_data_successfully(): void
    {
        $minimalData = [
            'id' => 3,
            'name' => 'Минимальная группа',
        ];

        $job = new ProcessAttributeGroupJob($minimalData, 'created', true);
        $job->handle();

        $group = ProductAttributeGroup::find(3);
        $this->assertNotNull($group);
        $this->assertEquals('Минимальная группа', $group->name);
        $this->assertNull($group->category_id);
        $this->assertNull($group->description);
        $this->assertNull($group->order_index);
        $this->assertTrue($group->is_active); // Default value
    }

    public function test_handles_null_category_id(): void
    {
        $dataWithoutCategory = [
            'id' => 4,
            'name' => 'Группа без категории',
            'category_id' => null,
            'is_active' => true,
        ];

        $job = new ProcessAttributeGroupJob($dataWithoutCategory, 'created', true);
        $job->handle();

        $this->assertDatabaseHas('product_attribute_groups', [
            'id' => 4,
            'name' => 'Группа без категории',
            'category_id' => null,
        ]);
    }

    public function test_logs_info_messages_when_not_quiet(): void
    {
        Log::shouldReceive('info')->once()
            ->with('Attribute group created', [
                'id' => 1,
                'name' => 'Основные характеристики'
            ]);

        $job = new ProcessAttributeGroupJob($this->validGroupData, 'created', false, false);
        $job->handle();
    }

    public function test_does_not_log_info_messages_when_quiet(): void
    {
        Log::shouldNotReceive('info');

        $job = new ProcessAttributeGroupJob($this->validGroupData, 'created', true, false);
        $job->handle();

        $this->assertDatabaseHas('product_attribute_groups', ['id' => 1]);
    }

    public function test_logs_errors_and_rethrows_exceptions(): void
    {
        Log::shouldReceive('error')->once();

        // Принуждаем к ошибке, используя неправильные данные
        $this->expectException(\Exception::class);

        $job = new ProcessAttributeGroupJob(['id' => null, 'name' => null], 'created', true);
        $job->handle();
    }
}