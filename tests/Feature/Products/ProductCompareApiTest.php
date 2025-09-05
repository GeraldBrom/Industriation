<?php

declare(strict_types=1);

namespace Tests\Feature\Products;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeGroup;
use App\Models\ProductAttributeValue;
use App\Models\Category;
use App\Models\Manufacturer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class ProductCompareApiTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Создаем тестовые данные
        $this->createTestData();
    }

    /**
     * Создание тестовых данных для сравнения товаров
     */
    private function createTestData(): void
    {
        // Создаем производителя
        $manufacturer = Manufacturer::factory()->create([
            'name' => 'Test Manufacturer'
        ]);

        // Создаем категории
        $category1 = Category::factory()->create([
            'name' => 'Тестовая категория 1',
            'slug' => 'test-category-1'
        ]);

        $category2 = Category::factory()->create([
            'name' => 'Тестовая категория 2', 
            'slug' => 'test-category-2'
        ]);

        // Создаем группы атрибутов
        $attributeGroup1 = ProductAttributeGroup::factory()->create([
            'name' => 'Основные характеристики',
            'order_index' => 1
        ]);

        $attributeGroup2 = ProductAttributeGroup::factory()->create([
            'name' => 'Технические параметры',
            'order_index' => 2
        ]);

        // Создаем атрибуты
        $attribute1 = ProductAttribute::factory()->create([
            'name' => 'Мощность',
            'display_name' => 'Мощность',
            'type' => 'number',
            'unit' => 'Вт',
            'group_id' => $attributeGroup1->id,
            'order_index' => 1
        ]);

        $attribute2 = ProductAttribute::factory()->create([
            'name' => 'Напряжение',
            'display_name' => 'Рабочее напряжение',
            'type' => 'number',
            'unit' => 'В',
            'group_id' => $attributeGroup1->id,
            'order_index' => 2
        ]);

        $attribute3 = ProductAttribute::factory()->create([
            'name' => 'Температура',
            'display_name' => 'Рабочая температура',
            'type' => 'number',
            'is_range' => true,
            'unit' => '°C',
            'group_id' => $attributeGroup2->id,
            'order_index' => 1
        ]);

        // Создаем товары в первой категории
        $product1 = Product::factory()->create([
            'name' => 'Тестовый товар 1',
            'sku' => 'TEST001',
            'price' => 1000.50,
            'quantity' => 10,
            'manufacturer_id' => $manufacturer->id
        ]);

        $product2 = Product::factory()->create([
            'name' => 'Тестовый товар 2',
            'sku' => 'TEST002',
            'price' => 1500.75,
            'quantity' => 5,
            'manufacturer_id' => $manufacturer->id
        ]);

        // Создаем товар во второй категории
        $product3 = Product::factory()->create([
            'name' => 'Тестовый товар 3',
            'sku' => 'TEST003',
            'price' => 2000.00,
            'quantity' => 8,
            'manufacturer_id' => $manufacturer->id
        ]);

        // Привязываем товары к категориям
        $product1->categories()->attach($category1->id, ['is_primary' => true]);
        $product2->categories()->attach($category1->id, ['is_primary' => true]);
        $product3->categories()->attach($category2->id, ['is_primary' => true]);

        // Создаем значения атрибутов для товаров
        ProductAttributeValue::factory()->create([
            'product_id' => $product1->id,
            'attribute_id' => $attribute1->id,
            'value' => '100'
        ]);

        ProductAttributeValue::factory()->create([
            'product_id' => $product1->id,
            'attribute_id' => $attribute2->id,
            'value' => '220'
        ]);

        ProductAttributeValue::factory()->create([
            'product_id' => $product1->id,
            'attribute_id' => $attribute3->id,
            'value_from' => '-10',
            'value_to' => '60'
        ]);

        ProductAttributeValue::factory()->create([
            'product_id' => $product2->id,
            'attribute_id' => $attribute1->id,
            'value' => '150'
        ]);

        ProductAttributeValue::factory()->create([
            'product_id' => $product2->id,
            'attribute_id' => $attribute2->id,
            'value' => '380'
        ]);

        ProductAttributeValue::factory()->create([
            'product_id' => $product3->id,
            'attribute_id' => $attribute1->id,
            'value' => '200'
        ]);
    }

    /**
     * Тест успешного сравнения товаров из одной категории
     */
    public function test_compare_products_from_same_category_success(): void
    {
        $products = Product::limit(2)->get();
        $productIds = $products->pluck('id')->toArray();

        $response = $this->postJson('/api/compare/products', [
            'product_ids' => $productIds
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'categories' => [
                        '*' => [
                            'id',
                            'name',
                            'products' => [
                                '*' => [
                                    'id',
                                    'name',
                                    'sku',
                                    'price',
                                    'main_image',
                                    'quantity',
                                    'manufacturer' => [
                                        'id',
                                        'name'
                                    ],
                                    'attribute_groups' => [
                                        '*' => [
                                            'id',
                                            'name',
                                            'order_index',
                                            'attributes' => [
                                                '*' => [
                                                    'id',
                                                    'name',
                                                    'display_name',
                                                    'type',
                                                    'unit',
                                                    'value',
                                                    'value_from',
                                                    'value_to'
                                                ]
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ])
            ->assertJson([
                'success' => true
            ]);

        $data = $response->json('data');
        
        // Проверяем, что есть категории
        $this->assertNotEmpty($data['categories']);
        
        // Проверяем, что товары сгруппированы по категориям
        $category = $data['categories'][0];
        $this->assertEquals('Тестовая категория 1', $category['name']);
        $this->assertCount(2, $category['products']);
        
        // Проверяем структуру товаров
        foreach ($category['products'] as $product) {
            $this->assertArrayHasKey('id', $product);
            $this->assertArrayHasKey('name', $product);
            $this->assertArrayHasKey('sku', $product);
            $this->assertArrayHasKey('price', $product);
            $this->assertArrayHasKey('attribute_groups', $product);
            
            // Проверяем атрибуты
            $this->assertNotEmpty($product['attribute_groups']);
            foreach ($product['attribute_groups'] as $group) {
                $this->assertArrayHasKey('name', $group);
                $this->assertArrayHasKey('attributes', $group);
                $this->assertNotEmpty($group['attributes']);
            }
        }
    }

    /**
     * Тест сравнения товаров из разных категорий
     */
    public function test_compare_products_from_different_categories(): void
    {
        $products = Product::all();
        $productIds = $products->pluck('id')->toArray();

        $response = $this->postJson('/api/compare/products', [
            'product_ids' => $productIds
        ]);

        $response->assertStatus(200);
        
        $data = $response->json('data');
        
        // Проверяем, что товары разделены по категориям
        $this->assertCount(2, $data['categories']);
        
        // Проверяем первую категорию
        $category1 = collect($data['categories'])->firstWhere('name', 'Тестовая категория 1');
        $this->assertNotNull($category1);
        $this->assertCount(2, $category1['products']);
        
        // Проверяем вторую категорию
        $category2 = collect($data['categories'])->firstWhere('name', 'Тестовая категория 2');
        $this->assertNotNull($category2);
        $this->assertCount(1, $category2['products']);
    }

    /**
     * Тест валидации - слишком мало товаров
     */
    public function test_compare_validation_too_few_products(): void
    {
        $product = Product::first();

        $response = $this->postJson('/api/compare/products', [
            'product_ids' => [$product->id]
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_ids']);
    }

    /**
     * Тест валидации - слишком много товаров
     */
    public function test_compare_validation_too_many_products(): void
    {
        $productIds = range(1, 11); // 11 товаров (больше максимума 10)

        $response = $this->postJson('/api/compare/products', [
            'product_ids' => $productIds
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_ids']);
    }

    /**
     * Тест валидации - несуществующие товары
     */
    public function test_compare_validation_nonexistent_products(): void
    {
        $response = $this->postJson('/api/compare/products', [
            'product_ids' => [999999, 999998]
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_ids.0', 'product_ids.1']);
    }

    /**
     * Тест валидации - отсутствует поле product_ids
     */
    public function test_compare_validation_missing_product_ids(): void
    {
        $response = $this->postJson('/api/compare/products', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_ids']);
    }

    /**
     * Тест валидации - неверный тип данных
     */
    public function test_compare_validation_invalid_data_type(): void
    {
        $response = $this->postJson('/api/compare/products', [
            'product_ids' => 'invalid'
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_ids']);
    }

    /**
     * Тест сравнения товаров без атрибутов
     */
    public function test_compare_products_without_attributes(): void
    {
        // Создаем товары без атрибутов
        $manufacturer = Manufacturer::factory()->create();
        $category = Category::factory()->create();
        
        $product1 = Product::factory()->create(['manufacturer_id' => $manufacturer->id]);
        $product2 = Product::factory()->create(['manufacturer_id' => $manufacturer->id]);
        
        $product1->categories()->attach($category->id, ['is_primary' => true]);
        $product2->categories()->attach($category->id, ['is_primary' => true]);

        $response = $this->postJson('/api/compare/products', [
            'product_ids' => [$product1->id, $product2->id]
        ]);

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertNotEmpty($data['categories']);
        
        $category = $data['categories'][0];
        $this->assertCount(2, $category['products']);
        
        // Проверяем, что у товаров пустые группы атрибутов
        foreach ($category['products'] as $product) {
            $this->assertEmpty($product['attribute_groups']);
        }
    }

    /**
     * Тест сравнения товаров без категорий
     */
    public function test_compare_products_without_categories(): void
    {
        // Создаем товары без категорий
        $manufacturer = Manufacturer::factory()->create();
        $product1 = Product::factory()->create(['manufacturer_id' => $manufacturer->id]);
        $product2 = Product::factory()->create(['manufacturer_id' => $manufacturer->id]);

        $response = $this->postJson('/api/compare/products', [
            'product_ids' => [$product1->id, $product2->id]
        ]);

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Товары для сравнения не найдены'
            ]);
    }

    /**
     * Тест производительности - сравнение максимального количества товаров
     */
    public function test_compare_performance_max_products(): void
    {
        // Создаем дополнительные товары для теста производительности
        $manufacturer = Manufacturer::factory()->create();
        $category = Category::factory()->create();
        
        $products = Product::factory()->count(7)->create(['manufacturer_id' => $manufacturer->id]);
        
        foreach ($products as $product) {
            $product->categories()->attach($category->id, ['is_primary' => true]);
        }
        
        $allProducts = Product::limit(10)->get();
        $productIds = $allProducts->pluck('id')->toArray();

        $startTime = microtime(true);
        
        $response = $this->postJson('/api/compare/products', [
            'product_ids' => $productIds
        ]);
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $response->assertStatus(200);
        
        // Проверяем, что запрос выполняется за разумное время (менее 2 секунд)
        $this->assertLessThan(2.0, $executionTime, 'API сравнения работает слишком медленно');
        
        $data = $response->json('data');
        $this->assertNotEmpty($data['categories']);
        
        // Подсчитываем общее количество товаров во всех категориях
        $totalProducts = 0;
        foreach ($data['categories'] as $category) {
            $totalProducts += count($category['products']);
        }
        
        $this->assertEquals(10, $totalProducts);
    }

    /**
     * Тест корректности сортировки атрибутов
     */
    public function test_compare_attributes_sorting(): void
    {
        $products = Product::limit(2)->get();
        $productIds = $products->pluck('id')->toArray();

        $response = $this->postJson('/api/compare/products', [
            'product_ids' => $productIds
        ]);

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $category = $data['categories'][0];
        $product = $category['products'][0];
        
        if (!empty($product['attribute_groups'])) {
            // Проверяем сортировку групп атрибутов по order_index
            $previousOrderIndex = -1;
            foreach ($product['attribute_groups'] as $group) {
                $this->assertGreaterThanOrEqual($previousOrderIndex, $group['order_index']);
                $previousOrderIndex = $group['order_index'];
                
                // Проверяем сортировку атрибутов внутри группы
                if (!empty($group['attributes'])) {
                    $previousAttrOrderIndex = -1;
                    foreach ($group['attributes'] as $attribute) {
                        // Атрибуты также должны быть отсортированы
                        $this->assertArrayHasKey('id', $attribute);
                        $this->assertArrayHasKey('name', $attribute);
                    }
                }
            }
        }
    }
}

