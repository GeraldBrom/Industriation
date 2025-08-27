<?php

declare(strict_types=1);

namespace Tests\Feature\RabbitMQ;

use App\Console\Commands\RabbitMQ\ConsumeProductEventsCommand;
use App\Jobs\RabbitMQ\ProcessProductJob;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ProductConsumerIntegrationTest extends TestCase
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
     * Интеграционный тест создания продукта с категориями через RabbitMQ
     */
    public function test_full_product_creation_with_categories_integration(): void
    {
        // Подготавливаем данные
        $category1 = Category::factory()->create([
            'id' => 200,
            'name' => 'Электроника',
        ]);

        $category2 = Category::factory()->create([
            'id' => 201,
            'name' => 'Компьютеры',
        ]);

        $attribute = ProductAttribute::factory()->create([
            'id' => 300,
            'name' => 'Процессор',
            'type' => 'string',
        ]);

        // Симулируем данные из RabbitMQ сообщения
        $eventData = [
            'id' => 50000,
            'name' => 'Игровой компьютер',
            'price' => 75000.00,
            'status' => true,
            'sku' => 'GAMING-PC-001',
            'categories' => [
                [
                    'id' => 200,
                    'external_category_id' => 1200,
                    'is_primary' => true,
                    'sort_order' => 1,
                ],
                [
                    'id' => 201,
                    'external_category_id' => 1201,
                    'is_primary' => false,
                    'sort_order' => 2,
                ],
            ],
            'attributes' => [
                [
                    'id' => 300,
                    'name' => 'Процессор',
                    'value' => 'Intel Core i7-13700K',
                ],
            ],
        ];

        // Обрабатываем событие создания продукта
        $job = new ProcessProductJob($eventData, 'created');
        $job->handle();

        // Проверяем создание продукта
        $this->assertDatabaseHas('products', [
            'id' => 50000,
            'name' => 'Игровой компьютер',
            'price' => 75000.00,
            'sku' => 'GAMING-PC-001',
            'status' => true,
        ]);

        // Проверяем связи с категориями
        $this->assertDatabaseHas('product_categories', [
            'product_id' => 50000,
            'category_id' => 200,
            'external_category_id' => 1200,
            'is_primary' => true,
            'sort_order' => 1,
        ]);

        $this->assertDatabaseHas('product_categories', [
            'product_id' => 50000,
            'category_id' => 201,
            'external_category_id' => 1201,
            'is_primary' => false,
            'sort_order' => 2,
        ]);

        // Проверяем атрибуты
        $this->assertDatabaseHas('product_attribute_values', [
            'product_id' => 50000,
            'attribute_id' => 300,
            'value_from' => 'Intel Core i7-13700K',
            'value' => 'Intel Core i7-13700K',
        ]);

        // Проверяем связи через модели
        $product = Product::find(50000);
        $this->assertNotNull($product);
        $this->assertCount(2, $product->productCategories);
        $this->assertCount(1, $product->attributeValues);

        // Проверяем основную категорию
        $primaryCategory = $product->productCategories->where('is_primary', true)->first();
        $this->assertNotNull($primaryCategory);
        $this->assertEquals(200, $primaryCategory->category_id);
        $this->assertEquals('Электроника', $primaryCategory->category->name);
    }

    /**
     * Тест обновления продукта с изменением категорий
     */
    public function test_product_update_with_category_changes(): void
    {
        // Создаём начальные данные
        $product = Product::factory()->create(['id' => 50001]);

        $oldCategory = Category::factory()->create(['id' => 202]);
        $newCategory = Category::factory()->create(['id' => 203]);

        // Создаём начальную связь с категорией
        ProductCategory::factory()->create([
            'product_id' => 50001,
            'category_id' => 202,
            'is_primary' => true,
        ]);

        // Данные для обновления
        $updateData = [
            'id' => 50001,
            'name' => 'Обновлённый продукт',
            'price' => 85000.00,
            'categories' => [
                [
                    'id' => 203,
                    'is_primary' => true,
                    'sort_order' => 1,
                ],
            ],
        ];

        // Обрабатываем событие обновления
        $job = new ProcessProductJob($updateData, 'updated');
        $job->handle();

        // Проверяем обновление продукта
        $this->assertDatabaseHas('products', [
            'id' => 50001,
            'name' => 'Обновлённый продукт',
            'price' => 85000.00,
        ]);

        // Проверяем, что старая связь удалена
        $this->assertDatabaseMissing('product_categories', [
            'product_id' => 50001,
            'category_id' => 202,
        ]);

        // Проверяем новую связь
        $this->assertDatabaseHas('product_categories', [
            'product_id' => 50001,
            'category_id' => 203,
            'is_primary' => true,
        ]);

        // Проверяем через модель
        $updatedProduct = Product::find(50001);
        $this->assertCount(1, $updatedProduct->productCategories);
        $this->assertEquals(203, $updatedProduct->productCategories->first()->category_id);
    }

    /**
     * Тест обработки пакета продуктов с категориями
     */
    public function test_batch_products_processing_with_categories(): void
    {
        $categories = Category::factory()->count(3)->sequence(
            ['id' => 300, 'name' => 'Категория 1'],
            ['id' => 301, 'name' => 'Категория 2'],
            ['id' => 302, 'name' => 'Категория 3']
        )->create();

        // Пакет продуктов
        $batchData = [
            'products' => [
                [
                    'id' => 60001,
                    'name' => 'Продукт 1',
                    'price' => 1000,
                    'categories' => [
                        ['id' => 300, 'is_primary' => true],
                    ],
                ],
                [
                    'id' => 60002,
                    'name' => 'Продукт 2',
                    'price' => 2000,
                    'categories' => [
                        ['id' => 301, 'is_primary' => true],
                        ['id' => 302, 'is_primary' => false],
                    ],
                ],
                [
                    'id' => 60003,
                    'name' => 'Продукт 3',
                    'price' => 3000,
                    'categories' => [
                        ['id' => 302, 'is_primary' => true],
                    ],
                ],
            ],
        ];

        // Обрабатываем каждый продукт в пакете
        foreach ($batchData['products'] as $productData) {
            $job = new ProcessProductJob($productData, 'created');
            $job->handle();
        }

        // Проверяем все продукты созданы
        foreach ($batchData['products'] as $productData) {
            $this->assertDatabaseHas('products', [
                'id' => $productData['id'],
                'name' => $productData['name'],
            ]);

            // Проверяем категории для каждого продукта
            foreach ($productData['categories'] as $categoryData) {
                $this->assertDatabaseHas('product_categories', [
                    'product_id' => $productData['id'],
                    'category_id' => $categoryData['id'],
                    'is_primary' => $categoryData['is_primary'],
                ]);
            }
        }

        // Проверяем общее количество связей
        $this->assertEquals(4, ProductCategory::count()); // 1 + 2 + 1 = 4 связи
    }

    /**
     * Тест производительности обработки продуктов с категориями
     */
    public function test_performance_with_many_categories(): void
    {
        // Создаём много категорий с уникальными slug
        $categories = Category::factory()->count(50)->sequence(
            fn ($sequence) => [
                'id' => 1000 + $sequence->index,
                'name' => 'Категория '.$sequence->index,
                'slug' => 'category-'.(1000 + $sequence->index),
            ]
        )->create();

        $start = microtime(true);

        // Создаём продукт с множеством категорий
        $eventData = [
            'id' => 70001,
            'name' => 'Продукт с множеством категорий',
            'categories' => [],
        ];

        // Добавляем первые 10 категорий
        for ($i = 0; $i < 10; $i++) {
            $eventData['categories'][] = [
                'id' => 1000 + $i,
                'is_primary' => $i === 0,
                'sort_order' => $i + 1,
            ];
        }

        $job = new ProcessProductJob($eventData, 'created');
        $job->handle();

        $end = microtime(true);
        $executionTime = $end - $start;

        // Проверяем результат
        $product = Product::find(70001);
        $this->assertNotNull($product);
        $this->assertCount(10, $product->productCategories);

        // Проверяем производительность (должно выполняться быстро)
        $this->assertLessThan(2.0, $executionTime, 'Обработка продукта с 10 категориями занимает слишком много времени');

        // Проверяем правильность сортировки
        $sortedCategories = $product->productCategories()->ordered()->get();
        $this->assertEquals(1, $sortedCategories->first()->sort_order);
        $this->assertEquals(10, $sortedCategories->last()->sort_order);
    }

    /**
     * Тест устойчивости к ошибкам при обработке категорий
     */
    public function test_error_resilience_with_invalid_categories(): void
    {
        $validCategory = Category::factory()->create(['id' => 400]);

        $eventData = [
            'id' => 80001,
            'name' => 'Продукт с ошибочными категориями',
            'price' => 5000,
            'categories' => [
                // Валидная категория
                [
                    'id' => 400,
                    'is_primary' => true,
                ],
                // Несуществующая категория
                [
                    'id' => 999999,
                    'is_primary' => false,
                ],
                // Категория с невалидными данными
                [
                    'id' => 'invalid',
                    'is_primary' => 'not_boolean',
                ],
            ],
        ];

        $job = new ProcessProductJob($eventData, 'created');
        $job->handle();

        // Продукт должен быть создан
        $this->assertDatabaseHas('products', [
            'id' => 80001,
            'name' => 'Продукт с ошибочными категориями',
        ]);

        // Только валидная категория должна быть связана
        $this->assertDatabaseHas('product_categories', [
            'product_id' => 80001,
            'category_id' => 400,
        ]);

        // Невалидные категории не должны создавать связи
        $this->assertDatabaseMissing('product_categories', [
            'product_id' => 80001,
            'category_id' => 999999,
        ]);

        // Проверяем через модель
        $product = Product::find(80001);
        $this->assertCount(1, $product->productCategories);
    }

    /**
     * Тест проверки команды consumer'а
     */
    public function test_consumer_command_exists_and_configured(): void
    {
        // Проверяем что команда может быть инстанциирована
        $command = new ConsumeProductEventsCommand;
        $this->assertInstanceOf(ConsumeProductEventsCommand::class, $command);

        // Проверяем наличие очередей для продуктов через рефлексию
        $reflection = new \ReflectionClass($command);
        $property = $reflection->getProperty('productQueues');
        $property->setAccessible(true);
        $queues = $property->getValue($command);

        $expectedQueues = [
            'product.created',
            'product.updated',
            'product.deleted',
        ];

        foreach ($expectedQueues as $expectedQueue) {
            $this->assertContains($expectedQueue, $queues, "Очередь {$expectedQueue} не найдена в списке");
        }

        // Простая проверка что команда существует
        $this->assertTrue(class_exists(ConsumeProductEventsCommand::class));
    }
}
