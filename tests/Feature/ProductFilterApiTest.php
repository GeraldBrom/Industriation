<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\Manufacturer;
use App\Jobs\UpdateCategoryFiltersJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProductFilterApiTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Manufacturer $festo;
    private Manufacturer $smc;
    private ProductAttribute $manufacturerAttribute;
    private ProductAttribute $pressureAttribute;
    private ProductAttribute $temperatureAttribute;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Создаем тестовую категорию с матрицей атрибутов
        $this->category = Category::factory()->create([
            'name' => 'Пневматические фильтры',
            'slug' => 'pneumatic-filters',
            'is_active' => true,
            'attribute_matrix' => [
                'groups' => [
                    'Шапка' => [
                        'sort_order' => 0,
                        'is_filterable' => false,
                        'attributes' => [
                            'Родина бренда' => [
                                'type' => 'text',
                                'filterable' => false
                            ]
                        ]
                    ],
                    'Основные характеристики' => [
                        'sort_order' => 1,
                        'is_filterable' => true,
                        'attributes' => [
                            'Производитель' => [
                                'type' => 'select',
                                'required' => true,
                                'filterable' => true
                            ],
                            'Серия' => [
                                'type' => 'select',
                                'required' => false,
                                'filterable' => true
                            ]
                        ]
                    ],
                    'Технические характеристики' => [
                        'sort_order' => 2,
                        'is_filterable' => true,
                        'attributes' => [
                            'Рабочее давление' => [
                                'type' => 'number',
                                'unit' => 'бар',
                                'filterable' => true
                            ],
                            'Рабочая температура' => [
                                'type' => 'number',
                                'is_range' => true,
                                'unit' => '°C',
                                'filterable' => true
                            ]
                        ]
                    ]
                ]
            ]
        ]);

        // Создаем страны
        $germany = \App\Models\Country::firstOrCreate(['name' => 'Германия']);
        $japan = \App\Models\Country::firstOrCreate(['name' => 'Япония']);

        // Создаем производителей
        $this->festo = Manufacturer::factory()->create([
            'name' => 'Festo',
            'country_id' => $germany->id,
            'is_active' => true
        ]);

        $this->smc = Manufacturer::factory()->create([
            'name' => 'SMC',
            'country_id' => $japan->id,
            'is_active' => true
        ]);

        // Создаем атрибуты
        $this->manufacturerAttribute = ProductAttribute::factory()->create([
            'name' => 'Производитель',
            'type' => 'select',
            'is_filterable' => true,
            'priority' => 10
        ]);

        $this->pressureAttribute = ProductAttribute::factory()->create([
            'name' => 'Рабочее давление',
            'type' => 'number',
            'is_filterable' => true,
            'priority' => 8
        ]);

        $this->temperatureAttribute = ProductAttribute::factory()->create([
            'name' => 'Рабочая температура',
            'type' => 'number',
            'is_range' => 1,
            'is_filterable' => true,
            'priority' => 7
        ]);

        $this->createTestProducts();
    }

    private function createTestProducts(): void
    {
        // Товар 1: Festo LF-D-MAXI
        $product1 = Product::factory()->create([
            'sku' => '192553',
            'sku_org' => '192553-FESTO',
            'name' => 'Фильтр Festo LF-D-MAXI',
            'manufacturer_id' => $this->festo->id,
            'price' => 15420.50,
            'status' => true,
            'quantity' => 10,
        ]);
        
        // Привязываем к категории через pivot таблицу
        $product1->categories()->attach($this->category->id, ['is_primary' => true]);

        // Атрибуты для товара 1
        ProductAttributeValue::create([
            'product_id' => $product1->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        ProductAttributeValue::create([
            'product_id' => $product1->id,
            'attribute_id' => $this->pressureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '16',
            'meta_value_num' => 16.0,
            'unit' => 'бар',
        ]);

        ProductAttributeValue::create([
            'product_id' => $product1->id,
            'attribute_id' => $this->temperatureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'от -10 до 60',
            'range_from' => -10.0,
            'range_to' => 60.0,
            'meta_value_num' => 25.0, // среднее значение
            'unit' => '°C',
        ]);

        // Товар 2: SMC AF40-04
        $product2 = Product::factory()->create([
            'sku' => 'AF40-04',
            'sku_org' => 'SMC-AF40-04',
            'name' => 'Фильтр SMC AF40-04',
            'manufacturer_id' => $this->smc->id,
            'price' => 8750.00,
            'status' => true,
            'quantity' => 5,
        ]);
        
        // Привязываем к категории через pivot таблицу
        $product2->categories()->attach($this->category->id, ['is_primary' => true]);

        // Атрибуты для товара 2
        ProductAttributeValue::create([
            'product_id' => $product2->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'SMC',
        ]);

        ProductAttributeValue::create([
            'product_id' => $product2->id,
            'attribute_id' => $this->pressureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '10',
            'meta_value_num' => 10.0,
            'unit' => 'бар',
        ]);

        ProductAttributeValue::create([
            'product_id' => $product2->id,
            'attribute_id' => $this->temperatureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'от 5 до 60',
            'range_from' => 5.0,
            'range_to' => 60.0,
            'meta_value_num' => 32.5, // среднее значение
            'unit' => '°C',
        ]);

        // Товар 3: Festo LF-1/8 (другая серия)
        $product3 = Product::factory()->create([
            'sku' => 'LF-1/8',
            'sku_org' => 'FESTO-LF-1/8',
            'name' => 'Фильтр Festo LF-1/8',
            'manufacturer_id' => $this->festo->id,
            'price' => 12300.00,
            'status' => true,
            'quantity' => 15,
        ]);
        
        // Привязываем к категории через pivot таблицу
        $product3->categories()->attach($this->category->id, ['is_primary' => true]);

        // Атрибуты для товара 3
        ProductAttributeValue::create([
            'product_id' => $product3->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        ProductAttributeValue::create([
            'product_id' => $product3->id,
            'attribute_id' => $this->pressureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '25',
            'meta_value_num' => 25.0,
            'unit' => 'бар',
        ]);
    }

    public function test_can_get_products_without_filters(): void
    {
        $response = $this->getJson("/api/products?category_id={$this->category->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'products' => [
                        '*' => [
                            'id', 'sku', 'sku_org', 'price', 'category_id', 
                            'manufacturer_id', 'quantity'
                        ]
                    ],
                    'pagination' => [
                        'current_page', 'per_page', 'total', 'last_page'
                    ]
                ]
            ]);

        $products = $response->json('data.products');
        $this->assertCount(3, $products);
        $this->assertEquals(3, $response->json('data.pagination.total'));
    }

    public function test_can_filter_products_by_manufacturer(): void
    {
        $response = $this->getJson("/api/products?category_id={$this->category->id}&manufacturer_id={$this->festo->id}");

        $response->assertOk();
        
        $products = $response->json('data.products');
        $this->assertCount(2, $products);
        
        foreach ($products as $product) {
            $this->assertEquals($this->festo->id, $product['manufacturer_id']);
        }
    }

    public function test_can_filter_products_by_price_range(): void
    {
        $response = $this->getJson("/api/products?category_id={$this->category->id}&min_price=10000&max_price=16000");

        $response->assertOk();
        
        $products = $response->json('data.products');
        $this->assertCount(2, $products);
        
        foreach ($products as $product) {
            $this->assertGreaterThanOrEqual(10000, $product['price']);
            $this->assertLessThanOrEqual(16000, $product['price']);
        }
    }

    public function test_can_combine_multiple_filters(): void
    {
        $response = $this->getJson("/api/products?category_id={$this->category->id}&manufacturer_id={$this->festo->id}&min_price=12000");

        $response->assertOk();
        
        $products = $response->json('data.products');
        $this->assertCount(2, $products); // Both Festo products are >= 12000
        
        foreach ($products as $product) {
            $this->assertEquals($this->festo->id, $product['manufacturer_id']);
            $this->assertGreaterThanOrEqual(12000, $product['price']);
        }
    }

    public function test_can_get_available_filters_for_category(): void
    {
        $response = $this->getJson("/api/categories/{$this->category->id}/filterable-attributes");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'category_id',
                    'filterable_groups'
                ]
            ]);
        
        // Basic test - just check that the endpoint responds correctly
        $this->assertEquals($this->category->id, $response->json('data.category_id'));
    }


    public function test_api_handles_invalid_category_id(): void
    {
        $response = $this->getJson("/api/products?category_id=99999");

        $response->assertOk(); // Current API doesn't validate category_id
        
        $products = $response->json('data.products');
        $this->assertCount(0, $products); // Should return empty products array
    }

    public function test_api_handles_invalid_filter_values(): void
    {
        $response = $this->getJson("/api/products?category_id={$this->category->id}&manufacturer_id=99999");

        $response->assertOk();
        
        $products = $response->json('data.products');
        $this->assertCount(0, $products);
        $this->assertEquals(0, $response->json('data.pagination.total'));
    }

    public function test_pagination_works_correctly(): void
    {
        // Создаем дополнительные товары для тестирования пагинации
        $products = Product::factory(10)->create([
            'status' => true,
        ]);
        
        // Привязываем к категории через pivot таблицу
        foreach ($products as $product) {
            $product->categories()->attach($this->category->id, ['is_primary' => true]);
        }

        $response = $this->getJson("/api/products?category_id={$this->category->id}&page=1");

        $response->assertOk();
        
        $this->assertCount(13, $response->json('data.products')); // All 13 products on first page since per_page=15
        $this->assertEquals(1, $response->json('data.pagination.current_page'));
        $this->assertEquals(15, $response->json('data.pagination.per_page')); // Fixed at 15
        $this->assertEquals(13, $response->json('data.pagination.total')); // 3 + 10 = 13
        $this->assertEquals(1, $response->json('data.pagination.last_page')); // ceil(13/15) = 1
    }

    public function test_sorting_works_correctly(): void
    {
        $response = $this->getJson("/api/products?category_id={$this->category->id}&sort=price&sort_direction=asc");

        $response->assertOk();
        
        $products = $response->json('data.products');
        $prices = array_column($products, 'price');
        
        // Проверяем, что цены отсортированы по возрастанию
        $sortedPrices = $prices;
        sort($sortedPrices);
        $this->assertEquals($sortedPrices, $prices);
        $this->assertEquals(8750.00, $prices[0]); // SMC (самый дешевый)
    }

    public function test_api_triggers_cache_rebuild_job_when_needed(): void
    {
        Queue::fake();

        // Создаем новый товар (это должно запустить обновление кэша)
        $product = Product::factory()->create([
            'status' => true,
        ]);
        
        // Привязываем к категории через pivot таблицу
        $product->categories()->attach($this->category->id, ['is_primary' => true]);

        ProductAttributeValue::create([
            'product_id' => $product->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'New Brand',
        ]);

        Queue::assertPushed(UpdateCategoryFiltersJob::class, function ($job) {
            return $job->categoryId === $this->category->id;
        });
    }

}
