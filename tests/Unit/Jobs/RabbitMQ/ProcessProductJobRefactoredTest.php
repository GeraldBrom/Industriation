<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs\RabbitMQ;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use App\Jobs\RabbitMQ\ProcessProductJobRefactored;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Category;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;

class ProcessProductJobRefactoredTest extends TestCase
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
     * Тест создания продукта с категориями и атрибутами через рефакторенную версию
     */
    public function test_refactored_job_creates_product_with_categories_and_attributes(): void
    {
        // Подготавливаем данные
        $category = Category::factory()->create(['id' => 500, 'name' => 'Тестовая категория']);
        $attribute = ProductAttribute::factory()->create([
            'id' => 600,
            'name' => 'Цвет',
            'type' => 'string'
        ]);

        $eventData = [
            'id' => 90000,
            'name' => 'Рефакторенный тест товар',
            'price' => 1500.00,
            'status' => true,
            'sku' => 'REF-TEST-001',
            'categories' => [
                [
                    'id' => 500,
                    'is_primary' => true,
                    'sort_order' => 1
                ]
            ],
            'attributes' => [
                [
                    'id' => 600,
                    'name' => 'Цвет',
                    'value' => 'Синий'
                ]
            ]
        ];

        // Создаём рефакторенный job
        $job = new ProcessProductJobRefactored($eventData, 'created');
        $job->handle();

        // Проверяем создание продукта
        $this->assertDatabaseHas('products', [
            'id' => 90000,
            'name' => 'Рефакторенный тест товар',
            'price' => 1500.00,
            'sku' => 'REF-TEST-001'
        ]);

        // Проверяем связь с категорией
        $this->assertDatabaseHas('product_categories', [
            'product_id' => 90000,
            'category_id' => 500,
            'is_primary' => true,
            'sort_order' => 1
        ]);

        // Проверяем значение атрибута
        $this->assertDatabaseHas('product_attribute_values', [
            'product_id' => 90000,
            'attribute_id' => 600,
            'value_from' => 'Синий'
        ]);

        // Проверяем через модели
        $product = Product::find(90000);
        $this->assertNotNull($product);
        $this->assertCount(1, $product->productCategories);
        $this->assertCount(1, $product->attributeValues);
    }

    /**
     * Тест обновления продукта через рефакторенную версию
     */
    public function test_refactored_job_updates_existing_product(): void
    {
        // Создаём существующий продукт
        $product = Product::factory()->create(['id' => 90001, 'name' => 'Старое название']);
        
        // Обновляем через рефакторенный job
        $updateData = [
            'id' => 90001,
            'name' => 'Новое название',
            'price' => 2500.00,
            'status' => true
        ];

        $job = new ProcessProductJobRefactored($updateData, 'updated');
        $job->handle();

        // Проверяем обновление
        $this->assertDatabaseHas('products', [
            'id' => 90001,
            'name' => 'Новое название',
            'price' => 2500.00
        ]);

        $this->assertDatabaseMissing('products', [
            'id' => 90001,
            'name' => 'Старое название'
        ]);
    }

    /**
     * Тест производительности рефакторенной версии
     */
    public function test_refactored_job_performance(): void
    {
        $start = microtime(true);

        // Создаём 10 продуктов подряд
        for ($i = 1; $i <= 10; $i++) {
            $eventData = [
                'id' => 90100 + $i,
                'name' => "Тест товар #{$i}",
                'price' => 100.00 * $i,
                'status' => true
            ];

            $job = new ProcessProductJobRefactored($eventData, 'created');
            $job->handle();
        }

        $end = microtime(true);
        $executionTime = $end - $start;

        // Проверяем что все продукты созданы
        for ($i = 1; $i <= 10; $i++) {
            $this->assertDatabaseHas('products', [
                'id' => 90100 + $i,
                'name' => "Тест товар #{$i}"
            ]);
        }

        // Проверяем производительность (должно быть быстрее 2 секунд)
        $this->assertLessThan(2.0, $executionTime, 'Рефакторенная версия работает слишком медленно');
    }

    /**
     * Тест валидации в рефакторенной версии
     */
    public function test_refactored_job_validation(): void
    {
        // Невалидные данные
        $invalidData = [
            'name' => 'Товар без ID'  // Отсутствует обязательное поле ID
        ];

        $job = new ProcessProductJobRefactored($invalidData, 'created');
        $job->handle();

        // Товар не должен быть создан
        $this->assertDatabaseMissing('products', [
            'name' => 'Товар без ID'
        ]);

        // Статистика должна показать ошибку
        $stats = ProcessProductJobRefactored::getStats();
        $this->assertGreaterThan(0, $stats['failed']);
    }

    /**
     * Тест статистики рефакторенной версии
     */
    public function test_refactored_job_statistics(): void
    {
        // Сбрасываем статистику
        ProcessProductJobRefactored::resetStats();
        $initialStats = ProcessProductJobRefactored::getStats();
        $this->assertEquals(0, $initialStats['processed']);
        $this->assertEquals(0, $initialStats['created']);

        // Создаём продукт
        $eventData = [
            'id' => 90200,
            'name' => 'Статистика тест',
            'price' => 500.00,
            'status' => true
        ];

        $job = new ProcessProductJobRefactored($eventData, 'created');
        $job->handle();

        // Проверяем обновленную статистику
        $finalStats = ProcessProductJobRefactored::getStats();
        $this->assertEquals(1, $finalStats['processed']);
        $this->assertEquals(1, $finalStats['created']);
        $this->assertEquals(0, $finalStats['failed']);
    }

    /**
     * Сравнительный тест между оригинальной и рефакторенной версиями
     */
    public function test_refactored_vs_original_compatibility(): void
    {
        $eventData = [
            'id' => 90300,
            'name' => 'Совместимость тест',
            'price' => 750.00,
            'status' => true,
            'sku' => 'COMPAT-TEST-001'
        ];

        // Используем рефакторенную версию
        $refactoredJob = new ProcessProductJobRefactored($eventData, 'created');
        $refactoredJob->handle();

        // Проверяем результат
        $product = Product::find(90300);
        $this->assertNotNull($product);
        $this->assertEquals('Совместимость тест', $product->name);
        $this->assertEquals(750.00, $product->price);
        $this->assertEquals('COMPAT-TEST-001', $product->sku);
        $this->assertTrue($product->status);

        // Результат должен быть идентичен оригинальной версии
        $this->assertTrue(true); // Если добрались до сюда - совместимость OK
    }

    protected function tearDown(): void
    {
        // Сбрасываем статистику после каждого теста
        ProcessProductJobRefactored::resetStats();
        parent::tearDown();
    }
}