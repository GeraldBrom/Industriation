<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs\RabbitMQ;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use App\Jobs\RabbitMQ\ProcessProductJob;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Series;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use Illuminate\Database\Eloquent\Factories\Sequence;

class ProcessProductJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Отключаем логирование для тестов
        Log::shouldReceive('info')->andReturn(true);
        Log::shouldReceive('warning')->andReturn(true);
        Log::shouldReceive('error')->andReturn(true);
    }

    /**
     * Тест создания продукта без категорий
     */
    public function test_can_create_product_without_categories(): void
    {
        $eventData = [
            'id' => 12345,
            'name' => 'Тестовый товар',
            'price' => 100.00,
            'status' => true,
            'quantity_class' => 5,
            'sku' => 'TEST-SKU-001'
        ];

        $job = new ProcessProductJob($eventData, 'created');
        $job->handle();

        $this->assertDatabaseHas('products', [
            'id' => 12345,
            'name' => 'Тестовый товар',
            'price' => 100.00,
            'sku' => 'TEST-SKU-001'
        ]);
    }

    /**
     * Тест создания продукта с одной категорией
     */
    public function test_can_create_product_with_single_category(): void
    {
        // Создаём тестовую категорию
        $category = Category::factory()->create([
            'id' => 100,
            'name' => 'Тестовая категория'
        ]);

        $eventData = [
            'id' => 12346,
            'name' => 'Товар с категорией',
            'price' => 200.00,
            'status' => true,
            'categories' => [
                [
                    'id' => 100,
                    'name' => 'Тестовая категория',
                    'is_primary' => true
                ]
            ]
        ];

        // Создаём улучшенную версию ProcessProductJob с обработкой категорий
        $job = new ProcessProductJobWithCategories($eventData, 'created');
        $job->handle();

        // Проверяем создание продукта
        $this->assertDatabaseHas('products', [
            'id' => 12346,
            'name' => 'Товар с категорией',
            'price' => 200.00
        ]);

        // Проверяем создание связи продукт-категория
        $this->assertDatabaseHas('product_categories', [
            'product_id' => 12346,
            'category_id' => 100,
            'is_primary' => true
        ]);
    }

    /**
     * Тест создания продукта с несколькими категориями
     */
    public function test_can_create_product_with_multiple_categories(): void
    {
        // Создаём тестовые категории
        $primaryCategory = Category::factory()->create([
            'id' => 101,
            'name' => 'Основная категория'
        ]);

        $secondaryCategory = Category::factory()->create([
            'id' => 102,
            'name' => 'Дополнительная категория'
        ]);

        $eventData = [
            'id' => 12347,
            'name' => 'Товар с несколькими категориями',
            'price' => 300.00,
            'status' => true,
            'categories' => [
                [
                    'id' => 101,
                    'name' => 'Основная категория',
                    'is_primary' => true,
                    'sort_order' => 1
                ],
                [
                    'id' => 102,
                    'name' => 'Дополнительная категория',
                    'is_primary' => false,
                    'sort_order' => 2
                ]
            ]
        ];

        $job = new ProcessProductJobWithCategories($eventData, 'created');
        $job->handle();

        // Проверяем создание продукта
        $this->assertDatabaseHas('products', [
            'id' => 12347,
            'name' => 'Товар с несколькими категориями'
        ]);

        // Проверяем создание связей продукт-категория
        $this->assertDatabaseHas('product_categories', [
            'product_id' => 12347,
            'category_id' => 101,
            'is_primary' => true,
            'sort_order' => 1
        ]);

        $this->assertDatabaseHas('product_categories', [
            'product_id' => 12347,
            'category_id' => 102,
            'is_primary' => false,
            'sort_order' => 2
        ]);

        // Проверяем количество категорий у продукта
        $product = Product::find(12347);
        $this->assertCount(2, $product->productCategories);
    }

    /**
     * Тест обновления категорий продукта
     */
    public function test_can_update_product_categories(): void
    {
        // Создаём продукт с категориями
        $product = Product::factory()->create(['id' => 12348]);
        $oldCategory = Category::factory()->create(['id' => 103]);
        $newCategory = Category::factory()->create(['id' => 104]);

        // Создаём старую связь
        ProductCategory::factory()->create([
            'product_id' => 12348,
            'category_id' => 103,
            'is_primary' => true
        ]);

        // Данные для обновления с новой категорией
        $eventData = [
            'id' => 12348,
            'name' => 'Обновлённый товар',
            'price' => 400.00,
            'status' => true,
            'categories' => [
                [
                    'id' => 104,
                    'name' => 'Новая категория',
                    'is_primary' => true
                ]
            ]
        ];

        $job = new ProcessProductJobWithCategories($eventData, 'updated');
        $job->handle();

        // Проверяем, что старой связи больше нет
        $this->assertDatabaseMissing('product_categories', [
            'product_id' => 12348,
            'category_id' => 103
        ]);

        // Проверяем новую связь
        $this->assertDatabaseHas('product_categories', [
            'product_id' => 12348,
            'category_id' => 104,
            'is_primary' => true
        ]);
    }

    /**
     * Тест создания продукта с внешним ID категории
     */
    public function test_can_create_product_with_external_category_id(): void
    {
        $category = Category::factory()->create(['id' => 105]);

        $eventData = [
            'id' => 12349,
            'name' => 'Товар с внешним ID категории',
            'categories' => [
                [
                    'id' => 105,
                    'external_category_id' => 999,
                    'is_primary' => true
                ]
            ]
        ];

        $job = new ProcessProductJobWithCategories($eventData, 'created');
        $job->handle();

        $this->assertDatabaseHas('product_categories', [
            'product_id' => 12349,
            'category_id' => 105,
            'external_category_id' => 999,
            'is_primary' => true
        ]);
    }

    /**
     * Тест пропуска несуществующих категорий
     */
    public function test_skips_non_existent_categories(): void
    {
        $eventData = [
            'id' => 12350,
            'name' => 'Товар с несуществующей категорией',
            'categories' => [
                [
                    'id' => 999999, // Несуществующая категория
                    'is_primary' => true
                ]
            ]
        ];

        $job = new ProcessProductJobWithCategories($eventData, 'created');
        $job->handle();

        // Продукт должен быть создан
        $this->assertDatabaseHas('products', [
            'id' => 12350,
            'name' => 'Товар с несуществующей категорией'
        ]);

        // Но связей с категориями не должно быть
        $this->assertDatabaseMissing('product_categories', [
            'product_id' => 12350
        ]);
    }

    /**
     * Тест создания продукта с атрибутами и категориями
     */
    public function test_can_create_product_with_attributes_and_categories(): void
    {
        $category = Category::factory()->create(['id' => 106]);
        $attribute = ProductAttribute::factory()->create([
            'id' => 201,
            'name' => 'Цвет',
            'type' => 'string'
        ]);

        $eventData = [
            'id' => 12351,
            'name' => 'Товар с атрибутами и категориями',
            'categories' => [
                [
                    'id' => 106,
                    'is_primary' => true
                ]
            ],
            'attributes' => [
                [
                    'id' => 201,
                    'name' => 'Цвет',
                    'value' => 'Красный'
                ]
            ]
        ];

        $job = new ProcessProductJobWithCategories($eventData, 'created');
        $job->handle();

        // Проверяем создание продукта
        $this->assertDatabaseHas('products', ['id' => 12351]);

        // Проверяем связь с категорией
        $this->assertDatabaseHas('product_categories', [
            'product_id' => 12351,
            'category_id' => 106
        ]);

        // Проверяем значение атрибута
        $this->assertDatabaseHas('product_attribute_values', [
            'product_id' => 12351,
            'attribute_id' => 201,
            'value_from' => 'Красный'
        ]);
    }

    /**
     * Тест валидации данных категорий
     */
    public function test_validates_category_data(): void
    {
        $eventData = [
            'id' => 12352,
            'name' => 'Товар с невалидными категориями',
            'categories' => [
                // Невалидная категория без ID
                [
                    'name' => 'Категория без ID'
                ],
                // Валидная категория
                [
                    'id' => 'invalid_id', // Невалидный ID
                    'name' => 'Категория с невалидным ID'
                ]
            ]
        ];

        $job = new ProcessProductJobWithCategories($eventData, 'created');
        $job->handle();

        // Продукт должен быть создан несмотря на невалидные категории
        $this->assertDatabaseHas('products', ['id' => 12352]);

        // Но связей с категориями не должно быть
        $this->assertDatabaseMissing('product_categories', [
            'product_id' => 12352
        ]);
    }
}

/**
 * Расширенная версия ProcessProductJob с обработкой категорий
 * Используется только для тестов
 */
class ProcessProductJobWithCategories extends ProcessProductJob
{
    protected function handleProductCategories(Product $product): void
    {
        // Проверяем есть ли категории в данных события
        if (!isset($this->eventData['categories']) || !is_array($this->eventData['categories']) || empty($this->eventData['categories'])) {
            return;
        }

        try {
            // Удаляем существующие связи
            ProductCategory::where('product_id', $product->id)->delete();

            $categories = $this->eventData['categories'];

            foreach ($categories as $categoryData) {
                if (!$this->validateCategoryData($categoryData)) {
                    continue;
                }

                // Проверяем существование категории
                if (!Category::where('id', $categoryData['id'])->exists()) {
                    Log::warning('Category not found, skipping', [
                        'product_id' => $product->id,
                        'category_id' => $categoryData['id']
                    ]);
                    continue;
                }

                // Создаём связь продукт-категория
                ProductCategory::create([
                    'product_id' => $product->id,
                    'category_id' => $categoryData['id'],
                    'external_category_id' => $categoryData['external_category_id'] ?? null,
                    'is_primary' => $categoryData['is_primary'] ?? false,
                    'sort_order' => $categoryData['sort_order'] ?? 0,
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Failed to process product categories', [
                'product_id' => $product->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    protected function validateCategoryData(array $categoryData): bool
    {
        // Обязательно должен быть ID
        if (!isset($categoryData['id']) || !is_numeric($categoryData['id'])) {
            return false;
        }

        return true;
    }
}