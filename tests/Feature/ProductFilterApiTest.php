<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValueOptimized;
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
                                'type' => 'range',
                                'unit' => '°C',
                                'filterable' => true
                            ]
                        ]
                    ]
                ]
            ]
        ]);

        // Создаем производителей
        $this->festo = Manufacturer::factory()->create([
            'name' => 'Festo',
            'country' => 'Германия',
            'is_active' => true
        ]);

        $this->smc = Manufacturer::factory()->create([
            'name' => 'SMC',
            'country' => 'Япония',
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
            'type' => 'range',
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
            'category_id' => $this->category->id,
            'manufacturer_id' => $this->festo->id,
            'price' => 15420.50,
            'status' => true,
            'quantity' => 10,
        ]);

        // Атрибуты для товара 1
        ProductAttributeValueOptimized::create([
            'product_id' => $product1->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        ProductAttributeValueOptimized::create([
            'product_id' => $product1->id,
            'attribute_id' => $this->pressureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '16',
            'meta_value_num' => 16.0,
            'unit' => 'бар',
        ]);

        ProductAttributeValueOptimized::create([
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
            'category_id' => $this->category->id,
            'manufacturer_id' => $this->smc->id,
            'price' => 8750.00,
            'status' => true,
            'quantity' => 5,
        ]);

        // Атрибуты для товара 2
        ProductAttributeValueOptimized::create([
            'product_id' => $product2->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'SMC',
        ]);

        ProductAttributeValueOptimized::create([
            'product_id' => $product2->id,
            'attribute_id' => $this->pressureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '10',
            'meta_value_num' => 10.0,
            'unit' => 'бар',
        ]);

        ProductAttributeValueOptimized::create([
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
            'category_id' => $this->category->id,
            'manufacturer_id' => $this->festo->id,
            'price' => 12300.00,
            'status' => true,
            'quantity' => 15,
        ]);

        // Атрибуты для товара 3
        ProductAttributeValueOptimized::create([
            'product_id' => $product3->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        ProductAttributeValueOptimized::create([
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
        $response = $this->getJson("/api/v1/products?category_id={$this->category->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'sku', 'sku_org', 'name', 'category_id', 
                        'manufacturer', 'price', 'status', 'quantity'
                    ]
                ],
                'meta' => [
                    'current_page', 'per_page', 'total', 'total_pages'
                ]
            ]);

        $data = $response->json('data');
        $this->assertCount(3, $data);
        $this->assertEquals(3, $response->json('meta.total'));
    }

    public function test_can_filter_products_by_manufacturer(): void
    {
        $response = $this->getJson("/api/v1/products?category_id={$this->category->id}&filters[Производитель]=Festo");

        $response->assertOk();
        
        $data = $response->json('data');
        $this->assertCount(2, $data);
        
        foreach ($data as $product) {
            $this->assertEquals('Festo', $product['manufacturer']['name']);
        }

        $this->assertEquals(['Производитель' => 'Festo'], $response->json('filters_applied'));
    }

    public function test_can_filter_products_by_pressure_range(): void
    {
        $response = $this->getJson("/api/v1/products?category_id={$this->category->id}&filters[Рабочее давление][min]=15&filters[Рабочее давление][max]=20");

        $response->assertOk();
        
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('192553', $data[0]['sku']);

        $this->assertEquals([
            'Рабочее давление' => ['min' => 15, 'max' => 20]
        ], $response->json('filters_applied'));
    }

    public function test_can_combine_multiple_filters(): void
    {
        $response = $this->getJson("/api/v1/products?category_id={$this->category->id}&filters[Производитель]=Festo&filters[Рабочее давление][min]=20&filters[Рабочее давление][max]=30");

        $response->assertOk();
        
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('LF-1/8', $data[0]['sku']);
    }

    public function test_can_get_available_filters_for_category(): void
    {
        $response = $this->getJson("/api/v1/categories/{$this->category->id}/filters");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'category_id',
                    'total_products',
                    'filters' => [
                        'Производитель' => [
                            'attribute_id',
                            'type',
                            'values' => [
                                '*' => [
                                    'value',
                                    'products_count'
                                ]
                            ]
                        ]
                    ]
                ],
                'performance' => [
                    'cache_hit',
                    'query_time_ms'
                ]
            ]);

        $filters = $response->json('data.filters');
        
        // Проверяем фильтр "Производитель"
        $this->assertArrayHasKey('Производитель', $filters);
        $manufacturerFilter = $filters['Производитель'];
        $this->assertEquals('select', $manufacturerFilter['type']);
        
        $values = collect($manufacturerFilter['values']);
        $this->assertTrue($values->contains('value', 'Festo'));
        $this->assertTrue($values->contains('value', 'SMC'));
        
        // Festo должен иметь больше товаров (2 vs 1)
        $festoCount = $values->where('value', 'Festo')->first()['products_count'];
        $smcCount = $values->where('value', 'SMC')->first()['products_count'];
        $this->assertEquals(2, $festoCount);
        $this->assertEquals(1, $smcCount);
    }

    public function test_can_get_product_with_matrix_attributes(): void
    {
        $product = Product::where('sku', '192553')->first();
        
        $response = $this->getJson("/api/v1/products/{$product->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'id', 'sku', 'name', 'price',
                    'matrix_attributes' => [
                        'Шапка' => [
                            'name',
                            'is_filterable',
                            'attributes' => []
                        ],
                        'Основные характеристики' => [
                            'name',
                            'is_filterable',
                            'attributes' => [
                                '*' => [
                                    'name',
                                    'value',
                                    'is_filterable'
                                ]
                            ]
                        ],
                        'Технические характеристики' => [
                            'name',
                            'is_filterable',
                            'attributes' => [
                                '*' => [
                                    'name',
                                    'value',
                                    'unit',
                                    'is_filterable'
                                ]
                            ]
                        ]
                    ]
                ]
            ]);

        $matrixAttrs = $response->json('data.matrix_attributes');
        
        // Проверяем группу "Шапка"
        $this->assertFalse($matrixAttrs['Шапка']['is_filterable']);
        
        // Проверяем "Основные характеристики"
        $mainAttrs = collect($matrixAttrs['Основные характеристики']['attributes']);
        $manufacturer = $mainAttrs->firstWhere('name', 'Производитель');
        $this->assertEquals('Festo', $manufacturer['value']);
        $this->assertTrue($manufacturer['is_filterable']);
        
        // Проверяем "Технические характеристики"
        $techAttrs = collect($matrixAttrs['Технические характеристики']['attributes']);
        $pressure = $techAttrs->firstWhere('name', 'Рабочее давление');
        $this->assertEquals('16', $pressure['value']);
        $this->assertEquals('бар', $pressure['unit']);
        $this->assertTrue($pressure['is_filterable']);
        
        $temperature = $techAttrs->firstWhere('name', 'Рабочая температура');
        $this->assertEquals('от -10 до 60', $temperature['value']);
        $this->assertEquals('°C', $temperature['unit']);
    }

    public function test_filters_return_correct_counts_with_applied_filters(): void
    {
        $response = $this->getJson("/api/v1/categories/{$this->category->id}/filters?applied_filters[Производитель]=Festo");

        $response->assertOk();
        
        $filters = $response->json('data.filters');
        
        // После применения фильтра "Производитель=Festo" должно остаться 2 товара
        $this->assertEquals(2, $response->json('data.total_products'));
        
        // Проверяем, что фильтр по давлению пересчитался для оставшихся товаров
        if (isset($filters['Рабочее давление'])) {
            $pressureFilter = $filters['Рабочее давление'];
            $this->assertEquals('range', $pressureFilter['type']);
            $this->assertEquals(16, $pressureFilter['min_value']);
            $this->assertEquals(25, $pressureFilter['max_value']);
        }
    }

    public function test_api_returns_performance_metrics(): void
    {
        $start = microtime(true);
        
        $response = $this->getJson("/api/v1/products?category_id={$this->category->id}&filters[Производитель]=Festo");
        
        $duration = (microtime(true) - $start) * 1000;

        $response->assertOk();
        
        $performance = $response->json('performance');
        $this->assertArrayHasKey('query_time_ms', $performance);
        $this->assertArrayHasKey('cache_hit', $performance);
        
        // API должен отвечать быстро (менее 500ms)
        $this->assertLessThan(500, $performance['query_time_ms']);
        $this->assertLessThan(500, $duration);
    }

    public function test_api_handles_invalid_category_id(): void
    {
        $response = $this->getJson("/api/v1/products?category_id=99999");

        $response->assertNotFound()
            ->assertJson([
                'error' => [
                    'code' => 'RESOURCE_NOT_FOUND',
                    'message' => 'Категория не найдена'
                ]
            ]);
    }

    public function test_api_handles_invalid_filter_values(): void
    {
        $response = $this->getJson("/api/v1/products?category_id={$this->category->id}&filters[Производитель]=NonExistentBrand");

        $response->assertOk();
        
        $data = $response->json('data');
        $this->assertCount(0, $data);
        $this->assertEquals(0, $response->json('meta.total'));
    }

    public function test_pagination_works_correctly(): void
    {
        // Создаем дополнительные товары для тестирования пагинации
        Product::factory(10)->create([
            'category_id' => $this->category->id,
            'status' => true,
        ]);

        $response = $this->getJson("/api/v1/products?category_id={$this->category->id}&per_page=5&page=1");

        $response->assertOk();
        
        $this->assertCount(5, $response->json('data'));
        $this->assertEquals(1, $response->json('meta.current_page'));
        $this->assertEquals(5, $response->json('meta.per_page'));
        $this->assertEquals(13, $response->json('meta.total')); // 3 + 10 = 13
        $this->assertEquals(3, $response->json('meta.total_pages')); // ceil(13/5) = 3

        // Тестируем вторую страницу
        $response2 = $this->getJson("/api/v1/products?category_id={$this->category->id}&per_page=5&page=2");
        $response2->assertOk();
        $this->assertEquals(2, $response2->json('meta.current_page'));
    }

    public function test_sorting_works_correctly(): void
    {
        $response = $this->getJson("/api/v1/products?category_id={$this->category->id}&sort=price&sort_direction=asc");

        $response->assertOk();
        
        $data = $response->json('data');
        $prices = array_column($data, 'price');
        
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
            'category_id' => $this->category->id,
            'status' => true,
        ]);

        ProductAttributeValueOptimized::create([
            'product_id' => $product->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'New Brand',
        ]);

        Queue::assertPushed(UpdateCategoryFiltersJob::class, function ($job) {
            return $job->categoryId === $this->category->id;
        });
    }

    public function test_api_validates_filter_parameters(): void
    {
        $response = $this->getJson("/api/v1/products?category_id={$this->category->id}&filters[Рабочее давление][min]=abc");

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'message',
                    'details'
                ]
            ]);
    }

    public function test_matrix_system_handles_missing_attributes_gracefully(): void
    {
        // Создаем товар без некоторых атрибутов
        $product = Product::factory()->create([
            'sku' => 'INCOMPLETE-001',
            'category_id' => $this->category->id,
            'status' => true,
        ]);

        // Добавляем только один атрибут
        ProductAttributeValueOptimized::create([
            'product_id' => $product->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Test Brand',
        ]);

        $response = $this->getJson("/api/v1/products/{$product->id}");

        $response->assertOk();
        
        $matrixAttrs = $response->json('data.matrix_attributes');
        
        // Проверяем, что группы присутствуют, даже если атрибуты пустые
        $this->assertArrayHasKey('Основные характеристики', $matrixAttrs);
        $this->assertArrayHasKey('Технические характеристики', $matrixAttrs);
        
        // В технических характеристиках должны быть пустые значения
        $techAttrs = $matrixAttrs['Технические характеристики']['attributes'];
        $pressure = collect($techAttrs)->firstWhere('name', 'Рабочее давление');
        $this->assertEquals('', $pressure['value'] ?? '');
    }
}
