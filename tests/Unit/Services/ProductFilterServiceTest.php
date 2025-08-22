<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductCategory;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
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
            'status' => true,
        ]);

        $this->product2 = Product::factory()->create([
            'sku' => 'SMC-001',
            'name' => 'Фильтр SMC AF-1',
            'status' => true,
        ]);
        
        // Связываем товары с категорией
        ProductCategory::create([
            'product_id' => $this->product1->id,
            'category_id' => $this->category->id,
            'is_primary' => true,
        ]);
        
        ProductCategory::create([
            'product_id' => $this->product2->id,
            'category_id' => $this->category->id,
            'is_primary' => true,
        ]);

        // Создаем значения атрибутов для товара 1
        ProductAttributeValue::create([
            'product_id' => $this->product1->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'value_from' => 'Festo',
        ]);

        ProductAttributeValue::create([
            'product_id' => $this->product1->id,
            'attribute_id' => $this->pressureAttribute->id,
            'value_from' => '16',
        ]);

        // Создаем значения атрибутов для товара 2
        ProductAttributeValue::create([
            'product_id' => $this->product2->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'value_from' => 'SMC',
        ]);

        ProductAttributeValue::create([
            'product_id' => $this->product2->id,
            'attribute_id' => $this->pressureAttribute->id,
            'value_from' => '10',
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
        $additionalProducts = Product::factory(5)->create([
            'status' => true,
        ]);
        
        // Связываем с категорией
        foreach ($additionalProducts as $product) {
            ProductCategory::create([
                'product_id' => $product->id,
                'category_id' => $this->category->id,
                'is_primary' => true,
            ]);
        }

        // Проверяем первую страницу с лимитом 3
        $result = $this->filterService->filterProducts($this->category->id, [], 3);

        $this->assertCount(3, $result->items());
        $this->assertEquals(7, $result->total()); // 2 + 5 = 7 товаров
        $this->assertEquals(1, $result->currentPage()); // Первая страница
        
        // Проверяем что есть следующие страницы
        $this->assertTrue($result->hasPages());
        $this->assertGreaterThan(1, $result->lastPage());
    }

    public function test_get_available_filters_uses_cache(): void
    {
        // Очищаем кэш для чистого теста
        Cache::forget("category_filters_{$this->category->id}");
        DB::table('category_filters_cache')->where('category_id', $this->category->id)->delete();
        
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

        $result = $this->filterService->getAvailableFilters($this->category->id);
        
        $this->assertIsArray($result);
    }

    public function test_get_available_filters_with_cache_data(): void
    {
        // Очищаем кэш-таблицу перед тестом
        DB::table('category_filters_cache')->where('category_id', $this->category->id)->delete();
        Cache::flush(); // Очищаем кэш для точного теста
        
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
        // Очищаем кэш-таблицу перед тестом
        DB::table('category_filters_cache')->where('category_id', $this->category->id)->delete();
        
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

        // Проверяем, что Job был запущен
        Queue::assertPushed(UpdateCategoryFiltersJob::class);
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
            'status' => true,
        ]);
        
        ProductCategory::create([
            'product_id' => $product3->id,
            'category_id' => $this->category->id,
            'is_primary' => true,
        ]);

        $temperatureAttribute = ProductAttribute::factory()->create([
            'name' => 'Рабочая температура',
            'type' => 'number',
            'is_filterable' => true,
            'is_range' => 1,
        ]);

        ProductAttributeValue::create([
            'product_id' => $product3->id,
            'attribute_id' => $temperatureAttribute->id,
            'value_from' => '-10',
            'value_to' => '60',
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
            'status' => false, // неактивный
        ]);
        
        ProductCategory::create([
            'product_id' => $inactiveProduct->id,
            'category_id' => $this->category->id,
            'is_primary' => true,
        ]);

        ProductAttributeValue::create([
            'product_id' => $inactiveProduct->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'value_from' => 'Inactive Brand',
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
        $appliedFilters = ['Производитель' => 'Festo'];
        
        // Очищаем кэш для чистого теста
        Cache::forget("category_filters_{$this->category->id}_" . md5(serialize($appliedFilters)));
        
        $result = $this->filterService->getAvailableFilters($this->category->id, $appliedFilters);
        
        $this->assertIsArray($result);
    }
}
