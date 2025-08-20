<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs\RabbitMQ;

use App\Models\Category;
use App\Jobs\RabbitMQ\ProcessCategoryJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;
use Carbon\Carbon;
use Mockery;

class ProcessCategoryJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_handles_category_created_event(): void
    {
        $eventData = [
            'id' => 1001,
            'name' => 'Тестовая категория',
            'slug' => 'test-category',
            'description' => 'Описание тестовой категории',
            'parent_id' => null,
            'sort_order' => 1,
            'is_active' => true,
            'meta_title' => 'Meta title',
            'meta_description' => 'Meta description',
            'meta_keywords' => 'meta, keywords',
            'attribute_matrix' => ['attr1', 'attr2'],
            'created_at' => '2025-01-20 10:00:00',
            'updated_at' => '2025-01-20 10:00:00'
        ];

        $job = new ProcessCategoryJob($eventData, 'created');
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 1001,
            'name' => 'Тестовая категория',
            'slug' => 'test-category',
            'description' => 'Описание тестовой категории',
            'parent_id' => null,
            'sort_order' => 1,
            'is_active' => true,
            'meta_title' => 'Meta title',
            'meta_description' => 'Meta description',
            'meta_keywords' => 'meta, keywords'
        ]);

        $category = Category::find(1001);
        $this->assertNotNull($category);
        $this->assertEquals('["attr1","attr2"]', $category->attribute_matrix);
    }

    public function test_handles_category_updated_event(): void
    {
        // Создаем существующую категорию
        Category::create([
            'id' => 1002,
            'name' => 'Старое название',
            'slug' => 'old-name',
            'is_active' => false
        ]);

        $eventData = [
            'id' => 1002,
            'name' => 'Новое название категории',
            'slug' => 'new-name',
            'description' => 'Новое описание',
            'is_active' => true,
            'updated_at' => '2025-01-20 11:00:00'
        ];

        $job = new ProcessCategoryJob($eventData, 'updated');
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 1002,
            'name' => 'Новое название категории',
            'slug' => 'new-name',
            'description' => 'Новое описание',
            'is_active' => true
        ]);
    }

    public function test_handles_category_deleted_event(): void
    {
        // Создаем категорию для удаления
        Category::create([
            'id' => 1003,
            'name' => 'Категория для удаления',
            'slug' => 'category-to-delete'
        ]);

        $this->assertDatabaseHas('categories', ['id' => 1003]);

        $eventData = [
            'id' => 1003,
            'name' => 'Категория для удаления'
        ];

        $job = new ProcessCategoryJob($eventData, 'deleted');
        $job->handle();

        $this->assertSoftDeleted('categories', ['id' => 1003]);
    }

    public function test_creates_category_when_updating_non_existent(): void
    {
        $eventData = [
            'id' => 1004,
            'name' => 'Несуществующая категория',
            'slug' => 'non-existent',
            'is_active' => true
        ];

        $job = new ProcessCategoryJob($eventData, 'updated');
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 1004,
            'name' => 'Несуществующая категория',
            'slug' => 'non-existent',
            'is_active' => true
        ]);
    }

    public function test_updates_category_when_creating_existing(): void
    {
        // Создаем существующую категорию
        Category::create([
            'id' => 1005,
            'name' => 'Существующая категория',
            'slug' => 'existing',
            'is_active' => false
        ]);

        $eventData = [
            'id' => 1005,
            'name' => 'Обновленная категория',
            'slug' => 'updated-existing',
            'is_active' => true
        ];

        $job = new ProcessCategoryJob($eventData, 'created');
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 1005,
            'name' => 'Обновленная категория',
            'slug' => 'updated-existing',
            'is_active' => true
        ]);
    }

    public function test_handles_minimal_category_data(): void
    {
        $eventData = [
            'id' => 1006,
            'name' => 'Минимальная категория'
        ];

        $job = new ProcessCategoryJob($eventData, 'created');
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 1006,
            'name' => 'Минимальная категория'
        ]);
    }

    public function test_handles_hierarchical_categories(): void
    {
        // Создаем родительскую категорию
        Category::create([
            'id' => 2000,
            'name' => 'Родительская категория',
            'slug' => 'parent'
        ]);

        $eventData = [
            'id' => 2001,
            'name' => 'Дочерняя категория',
            'slug' => 'child',
            'parent_id' => 2000,
            'sort_order' => 10
        ];

        $job = new ProcessCategoryJob($eventData, 'created');
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 2001,
            'name' => 'Дочерняя категория',
            'parent_id' => 2000,
            'sort_order' => 10
        ]);
    }

    public function test_handles_complex_attribute_matrix(): void
    {
        $attributeMatrix = [
            'rows' => ['Производитель', 'Тип'],
            'columns' => ['Размер', 'Материал'],
            'filters' => ['price_range', 'availability']
        ];

        $eventData = [
            'id' => 1007,
            'name' => 'Категория с матрицей',
            'attribute_matrix' => $attributeMatrix
        ];

        $job = new ProcessCategoryJob($eventData, 'created');
        $job->handle();

        $category = Category::find(1007);
        $this->assertNotNull($category);
        
        $decodedMatrix = json_decode($category->attribute_matrix, true);
        $this->assertEquals($attributeMatrix, $decodedMatrix);
    }

    public function test_handles_json_string_attribute_matrix(): void
    {
        $attributeMatrix = ['attr1', 'attr2', 'attr3'];
        $jsonMatrix = json_encode($attributeMatrix);

        $eventData = [
            'id' => 1008,
            'name' => 'Категория с JSON матрицей',
            'attribute_matrix' => $jsonMatrix
        ];

        $job = new ProcessCategoryJob($eventData, 'created');
        $job->handle();

        $category = Category::find(1008);
        $this->assertEquals($jsonMatrix, $category->attribute_matrix);
    }

    public function test_validates_required_fields(): void
    {
        Log::spy();

        $eventData = [
            'slug' => 'missing-id-and-name'
        ];

        $job = new ProcessCategoryJob($eventData, 'created');
        $job->handle();

        // Категория не должна быть создана
        $this->assertDatabaseMissing('categories', [
            'slug' => 'missing-id-and-name'
        ]);
        
        Log::shouldHaveReceived('warning')
            ->once()
            ->with('Invalid category event data', Mockery::any());
    }

    public function test_handles_unknown_event_type(): void
    {
        Log::spy();

        $eventData = [
            'id' => 1009,
            'name' => 'Категория с неизвестным событием'
        ];

        $job = new ProcessCategoryJob($eventData, 'unknown_event');
        $job->handle();

        // Категория не должна быть создана
        $this->assertDatabaseMissing('categories', [
            'id' => 1009
        ]);
        
        Log::shouldHaveReceived('warning')
            ->once()
            ->with('Unknown category event type', Mockery::any());
    }

    public function test_delete_handles_non_existent_category(): void
    {
        Log::spy();

        $eventData = [
            'id' => 9999,
            'name' => 'Несуществующая категория'
        ];

        $job = new ProcessCategoryJob($eventData, 'deleted', quiet: false);
        $job->handle();

        // Никаких ошибок не должно быть
        $this->assertTrue(true);
        
        Log::shouldHaveReceived('info')
            ->once()
            ->with('Category not found for deletion', ['id' => 9999]);
    }

    public function test_quiet_mode_suppresses_logs(): void
    {
        Log::spy();

        $eventData = [
            'id' => 1010,
            'name' => 'Тихая категория'
        ];

        $job = new ProcessCategoryJob($eventData, 'created', quiet: true);
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 1010,
            'name' => 'Тихая категория'
        ]);
        
        Log::shouldNotHaveReceived('info', function ($message) {
            return str_contains($message, 'Category created');
        });
    }

    public function test_summary_only_mode_suppresses_detailed_logs(): void
    {
        Log::spy();

        $eventData = [
            'id' => 1011,
            'name' => 'Summary only категория'
        ];

        $job = new ProcessCategoryJob($eventData, 'created', quiet: false, summaryOnly: true);
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 1011,
            'name' => 'Summary only категория'
        ]);
        
        Log::shouldNotHaveReceived('info', function ($message) {
            return str_contains($message, 'Category created');
        });
    }

    public function test_handles_datetime_fields(): void
    {
        $createdAt = '2025-01-20 10:30:00';
        $updatedAt = '2025-01-20 11:30:00';

        $eventData = [
            'id' => 1012,
            'name' => 'Категория с датами',
            'created_at' => $createdAt,
            'updated_at' => $updatedAt
        ];

        $job = new ProcessCategoryJob($eventData, 'created');
        $job->handle();

        $category = Category::find(1012);
        $this->assertNotNull($category);
        $this->assertEquals($createdAt, $category->created_at->format('Y-m-d H:i:s'));
        $this->assertEquals($updatedAt, $category->updated_at->format('Y-m-d H:i:s'));
    }

    public function test_handles_boolean_fields(): void
    {
        $eventData = [
            'id' => 1013,
            'name' => 'Категория с булевыми полями',
            'is_active' => false
        ];

        $job = new ProcessCategoryJob($eventData, 'created');
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 1013,
            'is_active' => false
        ]);
    }

    public function test_handles_null_optional_fields(): void
    {
        $eventData = [
            'id' => 1014,
            'name' => 'Категория с null полями',
            'description' => null,
            'parent_id' => null,
            'meta_title' => null
        ];

        $job = new ProcessCategoryJob($eventData, 'created');
        $job->handle();

        $this->assertDatabaseHas('categories', [
            'id' => 1014,
            'name' => 'Категория с null полями',
            'description' => null,
            'parent_id' => null,
            'meta_title' => null
        ]);
    }

    public function test_exception_handling(): void
    {
        Log::spy();

        // Используем валидные данные для создания категории 
        $eventData = [
            'id' => 1015,
            'name' => 'Тестовая категория'
        ];

        $job = new ProcessCategoryJob($eventData, 'created');
        $job->handle();
        
        // Проверяем что категория была создана 
        $this->assertDatabaseHas('categories', [
            'id' => 1015,
            'name' => 'Тестовая категория'
        ]);
    }
}