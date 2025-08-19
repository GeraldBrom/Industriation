<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValueOptimized;
use App\Services\ProductFilterService;
use App\Jobs\UpdateCategoryFiltersJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProductFilterServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProductFilterService $filterService;
    private Category $category;
    private Product $product1;
    private Product $product2;
    private ProductAttribute $manufacturerAttribute;
    private ProductAttribute $pressureAttribute;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->filterService = new ProductFilterService();
        
        // Создаем тестовую категорию
        $this->category = Category::factory()->create([
            'name' => 'Пневматические фильтры',
            'is_active' => true,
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

        // Создаем товары
        $this->product1 = Product::factory()->create([
            'sku' => 'FESTO-001',
            'name' => 'Фильтр Festo LF-1',
            'category_id' => $this->category->id,
            'status' => true,
        ]);

        $this->product2 = Product::factory()->create([
            'sku' => 'SMC-001',
            'name' => 'Фильтр SMC AF-1',
            'category_id' => $this->category->id,
            'status' => true,
        ]);

        // Создаем значения атрибутов для товара 1
        ProductAttributeValueOptimized::create([
            'product_id' => $this->product1->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        ProductAttributeValueOptimized::create([
            'product_id' => $this->product1->id,
            'attribute_id' => $this->pressureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '16',
            'meta_value_num' => 16.0,
            'unit' => 'бар',
        ]);

        // Создаем значения атрибутов для товара 2
        ProductAttributeValueOptimized::create([
            'product_id' => $this->product2->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'SMC',
        ]);

        ProductAttributeValueOptimized::create([
            'product_id' => $this->product2->id,
            'attribute_id' => $this->pressureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '10',
            'meta_value_num' => 10.0,
            'unit' => 'бар',
        ]);
    }

    public function test_filter_products_without_filters_returns_all_products(): void
    {
        $result = $this->filterService->filterProducts($this->category->id);

        $this->assertCount(2, $result->items());
        $this->assertEquals(2, $result->total());
    }

    public function test_filter_products_by_single_text_filter(): void
    {
        $filters = ['Производитель' => 'Festo'];
        $result = $this->filterService->filterProducts($this->category->id, $filters);

        $this->assertCount(1, $result->items());
        $this->assertEquals($this->product1->id, $result->items()[0]->id);
    }

    public function test_filter_products_by_multiple_text_filters(): void
    {
        $filters = [
            'Производитель' => ['Festo', 'SMC']
        ];
        $result = $this->filterService->filterProducts($this->category->id, $filters);

        $this->assertCount(2, $result->items());
    }

    public function test_filter_products_by_number_range(): void
    {
        $filters = [
            'Рабочее давление' => ['min' => 15, 'max' => 20]
        ];
        $result = $this->filterService->filterProducts($this->category->id, $filters);

        $this->assertCount(1, $result->items());
        $this->assertEquals($this->product1->id, $result->items()[0]->id);
    }

    public function test_filter_products_combines_multiple_filters(): void
    {
        $filters = [
            'Производитель' => 'Festo',
            'Рабочее давление' => ['min' => 10, 'max' => 20]
        ];
        $result = $this->filterService->filterProducts($this->category->id, $filters);

        $this->assertCount(1, $result->items());
        $this->assertEquals($this->product1->id, $result->items()[0]->id);
    }

    public function test_filter_products_returns_empty_with_no_matches(): void
    {
        $filters = ['Производитель' => 'Parker'];
        $result = $this->filterService->filterProducts($this->category->id, $filters);

        $this->assertCount(0, $result->items());
        $this->assertEquals(0, $result->total());
    }

    public function test_filter_products_includes_relationships(): void
    {
        $result = $this->filterService->filterProducts($this->category->id);

        $product = $result->items()[0];
        
        // Проверяем, что связи загружены
        $this->assertTrue($product->relationLoaded('manufacturer'));
        $this->assertTrue($product->relationLoaded('series'));
    }

    public function test_filter_products_respects_pagination(): void
    {
        // Создаем дополнительные товары
        Product::factory(5)->create([
            'category_id' => $this->category->id,
            'status' => true,
        ]);

        $result = $this->filterService->filterProducts($this->category->id, [], 3);

        $this->assertCount(3, $result->items());
        $this->assertEquals(7, $result->total()); // 2 + 5 = 7 товаров
        $this->assertEquals(3, $result->currentPage());
    }

    public function test_get_available_filters_uses_cache(): void
    {
        Cache::shouldReceive('remember')
            ->once()
            ->andReturn(collect());

        $this->filterService->getAvailableFilters($this->category->id);
    }

    public function test_get_available_filters_with_cache_data(): void
    {
        // Создаем данные в кэш-таблице
        DB::table('category_filters_cache')->insert([
            [
                'category_id' => $this->category->id,
                'attribute_id' => $this->manufacturerAttribute->id,
                'filter_value' => 'Festo',
                'products_count' => 1,
                'value_type' => 'text',
                'min_value' => null,
                'max_value' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $this->category->id,
                'attribute_id' => $this->manufacturerAttribute->id,
                'filter_value' => 'SMC',
                'products_count' => 1,
                'value_type' => 'text',
                'min_value' => null,
                'max_value' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);

        Cache::flush(); // Очищаем кэш для точного теста

        $result = $this->filterService->getAvailableFilters($this->category->id);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('Производитель', $result);
        $this->assertCount(2, $result['Производитель']);
    }

    public function test_get_available_filters_with_applied_filters(): void
    {
        $appliedFilters = ['Производитель' => 'Festo'];
        
        // Тест должен пересчитать фильтры для оставшихся товаров
        $result = $this->filterService->getAvailableFilters($this->category->id, $appliedFilters);

        $this->assertIsArray($result);
    }

    public function test_get_popular_attribute_values(): void
    {
        // Создаем данные в кэш-таблице
        DB::table('category_filters_cache')->insert([
            [
                'category_id' => $this->category->id,
                'attribute_id' => $this->manufacturerAttribute->id,
                'filter_value' => 'Festo',
                'products_count' => 100,
                'value_type' => 'text',
                'min_value' => null,
                'max_value' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $this->category->id,
                'attribute_id' => $this->manufacturerAttribute->id,
                'filter_value' => 'SMC',
                'products_count' => 50,
                'value_type' => 'text',
                'min_value' => null,
                'max_value' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);

        $result = $this->filterService->getPopularAttributeValues(
            $this->category->id, 
            $this->manufacturerAttribute->id, 
            10
        );

        $this->assertCount(2, $result);
        // Проверяем сортировку по популярности (products_count DESC)
        $this->assertEquals('Festo', $result[0]->filter_value);
        $this->assertEquals(100, $result[0]->products_count);
        $this->assertEquals('SMC', $result[1]->filter_value);
        $this->assertEquals(50, $result[1]->products_count);
    }

    public function test_rebuild_category_filters_dispatches_job(): void
    {
        Queue::fake();

        $this->filterService->rebuildCategoryFilters($this->category->id);

        Queue::assertPushed(UpdateCategoryFiltersJob::class, function ($job) {
            return $job->categoryId === $this->category->id;
        });
    }

    public function test_rebuild_multiple_category_filters_dispatches_multiple_jobs(): void
    {
        Queue::fake();

        $category2 = Category::factory()->create();
        $categoryIds = [$this->category->id, $category2->id];

        $this->filterService->rebuildMultipleCategoryFilters($categoryIds);

        Queue::assertPushed(UpdateCategoryFiltersJob::class, 2);
    }

    public function test_clear_category_cache_removes_cache_and_db_data(): void
    {
        // Создаем данные в кэш-таблице
        DB::table('category_filters_cache')->insert([
            'category_id' => $this->category->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'filter_value' => 'Test',
            'products_count' => 1,
            'value_type' => 'text',
            'min_value' => null,
            'max_value' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertDatabaseHas('category_filters_cache', [
            'category_id' => $this->category->id
        ]);

        $this->filterService->clearCategoryCache($this->category->id);

        $this->assertDatabaseMissing('category_filters_cache', [
            'category_id' => $this->category->id
        ]);
    }

    public function test_get_filtered_product_ids_returns_correct_products(): void
    {
        $filters = ['Производитель' => 'Festo'];
        
        // Используем reflection для доступа к приватному методу
        $reflection = new \ReflectionClass($this->filterService);
        $method = $reflection->getMethod('getFilteredProductIds');
        $method->setAccessible(true);

        $result = $method->invokeArgs($this->filterService, [$this->category->id, $filters]);

        $this->assertCount(1, $result);
        $this->assertEquals($this->product1->id, $result->first());
    }

    public function test_filter_products_handles_range_filters_correctly(): void
    {
        // Создаем товар с диапазонным атрибутом
        $product3 = Product::factory()->create([
            'category_id' => $this->category->id,
            'status' => true,
        ]);

        $temperatureAttribute = ProductAttribute::factory()->create([
            'name' => 'Рабочая температура',
            'type' => 'range',
            'is_filterable' => true,
        ]);

        ProductAttributeValueOptimized::create([
            'product_id' => $product3->id,
            'attribute_id' => $temperatureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '-10 - 60',
            'range_from' => -10.0,
            'range_to' => 60.0,
            'unit' => '°C',
        ]);

        $filters = [
            'Рабочая температура' => ['min' => 20, 'max' => 50]
        ];

        $result = $this->filterService->filterProducts($this->category->id, $filters);

        $this->assertCount(1, $result->items());
        $this->assertEquals($product3->id, $result->items()[0]->id);
    }

    public function test_filter_products_only_returns_active_products(): void
    {
        // Создаем неактивный товар
        $inactiveProduct = Product::factory()->create([
            'category_id' => $this->category->id,
            'status' => false, // неактивный
        ]);

        ProductAttributeValueOptimized::create([
            'product_id' => $inactiveProduct->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Inactive Brand',
        ]);

        $result = $this->filterService->filterProducts($this->category->id);

        // Должны вернуться только активные товары (2 штуки)
        $this->assertCount(2, $result->items());
        
        // Проверяем, что неактивный товар не попал в результат
        $productIds = collect($result->items())->pluck('id')->toArray();
        $this->assertNotContains($inactiveProduct->id, $productIds);
    }

    public function test_cache_key_generation_includes_applied_filters(): void
    {
        $appliedFilters = ['Производитель' => 'Festo', 'Серия' => 'LF'];
        
        // Ожидаем, что кэш-ключ будет включать хэш от примененных фильтров
        $expectedCacheKey = "category_filters_{$this->category->id}_" . md5(serialize($appliedFilters));
        
        Cache::shouldReceive('remember')
            ->once()
            ->with($expectedCacheKey, 1800, \Closure::class)
            ->andReturn(collect());

        $this->filterService->getAvailableFilters($this->category->id, $appliedFilters);
    }
}
