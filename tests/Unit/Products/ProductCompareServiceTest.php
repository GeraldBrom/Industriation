<?php

declare(strict_types=1);

namespace Tests\Unit\Products;

use App\Domain\Products\Application\Services\ProductService;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeGroup;
use App\Models\ProductAttributeValue;
use App\Models\Category;
use App\Models\Manufacturer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCompareServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProductService $productService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->productService = app(ProductService::class);
        $this->createTestData();
    }

    /**
     * Создание тестовых данных
     */
    private function createTestData(): void
    {
        $manufacturer = Manufacturer::factory()->create(['name' => 'Test Manufacturer']);

        // Создаем две категории
        $category1 = Category::factory()->create(['name' => 'Категория A']);
        $category2 = Category::factory()->create(['name' => 'Категория B']);

        // Создаем группы атрибутов
        $attributeGroup1 = ProductAttributeGroup::factory()->create([
            'name' => 'Группа 1',
            'order_index' => 1
        ]);

        $attributeGroup2 = ProductAttributeGroup::factory()->create([
            'name' => 'Группа 2', 
            'order_index' => 2
        ]);

        // Создаем атрибуты
        $attribute1 = ProductAttribute::factory()->create([
            'name' => 'Атрибут 1',
            'type' => 'string',
            'attribute_group_id' => $attributeGroup1->id,
            'order_index' => 1
        ]);

        $attribute2 = ProductAttribute::factory()->create([
            'name' => 'Атрибут 2',
            'type' => 'number',
            'unit' => 'шт',
            'attribute_group_id' => $attributeGroup2->id,
            'order_index' => 1
        ]);

        // Создаем товары
        $product1 = Product::factory()->create([
            'name' => 'Товар 1',
            'manufacturer_id' => $manufacturer->id
        ]);

        $product2 = Product::factory()->create([
            'name' => 'Товар 2',
            'manufacturer_id' => $manufacturer->id
        ]);

        $product3 = Product::factory()->create([
            'name' => 'Товар 3',
            'manufacturer_id' => $manufacturer->id
        ]);

        // Привязываем к категориям
        $product1->categories()->attach($category1->id, ['is_primary' => true]);
        $product2->categories()->attach($category1->id, ['is_primary' => true]);
        $product3->categories()->attach($category2->id, ['is_primary' => true]);

        // Создаем значения атрибутов
        ProductAttributeValue::factory()->create([
            'product_id' => $product1->id,
            'attribute_id' => $attribute1->id,
            'value' => 'Значение 1'
        ]);

        ProductAttributeValue::factory()->create([
            'product_id' => $product1->id,
            'attribute_id' => $attribute2->id,
            'value' => '100'
        ]);

        ProductAttributeValue::factory()->create([
            'product_id' => $product2->id,
            'attribute_id' => $attribute1->id,
            'value' => 'Значение 2'
        ]);

        ProductAttributeValue::factory()->create([
            'product_id' => $product3->id,
            'attribute_id' => $attribute1->id,
            'value' => 'Значение 3'
        ]);
    }

    /**
     * Тест сравнения товаров из одной категории
     */
    public function test_compare_products_same_category(): void
    {
        $products = Product::limit(2)->get();
        $productIds = $products->pluck('id')->toArray();

        $result = $this->productService->compareProducts($productIds);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('categories', $result);
        $this->assertCount(1, $result['categories']);

        $category = $result['categories'][0];
        $this->assertEquals('Категория A', $category['name']);
        $this->assertCount(2, $category['products']);

        // Проверяем структуру товаров
        foreach ($category['products'] as $product) {
            $this->assertArrayHasKey('id', $product);
            $this->assertArrayHasKey('name', $product);
            $this->assertArrayHasKey('sku', $product);
            $this->assertArrayHasKey('price', $product);
            $this->assertArrayHasKey('attribute_groups', $product);
        }
    }

    /**
     * Тест сравнения товаров из разных категорий
     */
    public function test_compare_products_different_categories(): void
    {
        $products = Product::all();
        $productIds = $products->pluck('id')->toArray();

        $result = $this->productService->compareProducts($productIds);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('categories', $result);
        $this->assertCount(2, $result['categories']);

        // Проверяем первую категорию
        $categoryA = collect($result['categories'])->firstWhere('name', 'Категория A');
        $this->assertNotNull($categoryA);
        $this->assertCount(2, $categoryA['products']);

        // Проверяем вторую категорию
        $categoryB = collect($result['categories'])->firstWhere('name', 'Категория B');
        $this->assertNotNull($categoryB);
        $this->assertCount(1, $categoryB['products']);
    }

    /**
     * Тест с пустым массивом товаров
     */
    public function test_compare_empty_products(): void
    {
        $result = $this->productService->compareProducts([]);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('categories', $result);
        $this->assertEmpty($result['categories']);
    }

    /**
     * Тест с несуществующими товарами
     */
    public function test_compare_nonexistent_products(): void
    {
        $result = $this->productService->compareProducts([999999, 999998]);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('categories', $result);
        $this->assertEmpty($result['categories']);
    }

    /**
     * Тест структуры атрибутов
     */
    public function test_compare_attributes_structure(): void
    {
        $products = Product::limit(2)->get();
        $productIds = $products->pluck('id')->toArray();

        $result = $this->productService->compareProducts($productIds);

        $category = $result['categories'][0];
        $product = $category['products'][0];

        $this->assertArrayHasKey('attribute_groups', $product);
        $this->assertNotEmpty($product['attribute_groups']);

        $attributeGroup = $product['attribute_groups'][0];
        $this->assertArrayHasKey('id', $attributeGroup);
        $this->assertArrayHasKey('name', $attributeGroup);
        $this->assertArrayHasKey('order_index', $attributeGroup);
        $this->assertArrayHasKey('attributes', $attributeGroup);

        if (!empty($attributeGroup['attributes'])) {
            $attribute = $attributeGroup['attributes'][0];
            $this->assertArrayHasKey('id', $attribute);
            $this->assertArrayHasKey('name', $attribute);
            $this->assertArrayHasKey('display_name', $attribute);
            $this->assertArrayHasKey('type', $attribute);
            $this->assertArrayHasKey('unit', $attribute);
            $this->assertArrayHasKey('value', $attribute);
            $this->assertArrayHasKey('value_from', $attribute);
            $this->assertArrayHasKey('value_to', $attribute);
        }
    }

    /**
     * Тест сортировки групп атрибутов
     */
    public function test_compare_attribute_groups_sorting(): void
    {
        $products = Product::limit(1)->get();
        $productIds = $products->pluck('id')->toArray();

        $result = $this->productService->compareProducts($productIds);

        $category = $result['categories'][0];
        $product = $category['products'][0];

        if (count($product['attribute_groups']) > 1) {
            $previousOrderIndex = -1;
            foreach ($product['attribute_groups'] as $group) {
                $this->assertGreaterThanOrEqual($previousOrderIndex, $group['order_index']);
                $previousOrderIndex = $group['order_index'];
            }
        }
    }

    /**
     * Тест товаров без категорий
     */
    public function test_compare_products_without_categories(): void
    {
        // Создаем товар без категории
        $manufacturer = Manufacturer::factory()->create();
        $product = Product::factory()->create(['manufacturer_id' => $manufacturer->id]);

        $result = $this->productService->compareProducts([$product->id]);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('categories', $result);
        $this->assertEmpty($result['categories']);
    }

    /**
     * Тест товаров без атрибутов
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

        $result = $this->productService->compareProducts([$product1->id, $product2->id]);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('categories', $result);
        $this->assertCount(1, $result['categories']);

        $categoryData = $result['categories'][0];
        $this->assertCount(2, $categoryData['products']);

        // Проверяем, что у товаров пустые группы атрибутов
        foreach ($categoryData['products'] as $product) {
            $this->assertEmpty($product['attribute_groups']);
        }
    }

    /**
     * Тест производительности с большим количеством товаров
     */
    public function test_compare_performance(): void
    {
        // Создаем дополнительные товары
        $manufacturer = Manufacturer::factory()->create();
        $category = Category::factory()->create();
        
        $products = Product::factory()->count(7)->create(['manufacturer_id' => $manufacturer->id]);
        
        foreach ($products as $product) {
            $product->categories()->attach($category->id, ['is_primary' => true]);
        }

        $allProducts = Product::limit(10)->get();
        $productIds = $allProducts->pluck('id')->toArray();

        $startTime = microtime(true);
        $result = $this->productService->compareProducts($productIds);
        $endTime = microtime(true);

        $executionTime = $endTime - $startTime;

        // Проверяем, что метод выполняется за разумное время
        $this->assertLessThan(1.0, $executionTime, 'Метод compareProducts работает слишком медленно');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('categories', $result);
        $this->assertNotEmpty($result['categories']);
    }

    /**
     * Тест корректности данных производителя
     */
    public function test_compare_manufacturer_data(): void
    {
        $products = Product::limit(2)->get();
        $productIds = $products->pluck('id')->toArray();

        $result = $this->productService->compareProducts($productIds);

        $category = $result['categories'][0];
        $product = $category['products'][0];

        $this->assertArrayHasKey('manufacturer', $product);
        $this->assertNotNull($product['manufacturer']);
        $this->assertArrayHasKey('id', $product['manufacturer']);
        $this->assertArrayHasKey('name', $product['manufacturer']);
        $this->assertEquals('Test Manufacturer', $product['manufacturer']['name']);
    }
}

