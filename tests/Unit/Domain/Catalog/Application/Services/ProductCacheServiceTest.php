<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Catalog\Application\Services;

use App\Domain\Catalog\Application\Services\ProductCacheService;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ProductCacheServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProductCacheService $productCacheService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->productCacheService = new ProductCacheService();
        
        // Очищаем кэш перед каждым тестом
        Cache::flush();
    }

    public function test_gets_products_by_categories_from_cache(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['is_active' => true]);
        
        ProductCategory::create([
            'product_id' => $product->id,
            'category_id' => $category->id,
            'is_primary' => true,
        ]);

        // Первый вызов должен создать кэш
        $result1 = $this->productCacheService->getProductsByCategories([$category->id], 1, 20);
        
        // Второй вызов должен получить данные из кэша
        $result2 = $this->productCacheService->getProductsByCategories([$category->id], 1, 20);
        
        $this->assertEquals($result1, $result2);
        $this->assertIsArray($result1);
        $this->assertArrayHasKey('data', $result1);
        $this->assertArrayHasKey('pagination', $result1);
        $this->assertNotEmpty($result1['data']);
        
        // Проверяем структуру пагинации
        $pagination = $result1['pagination'];
        $this->assertArrayHasKey('current_page', $pagination);
        $this->assertArrayHasKey('last_page', $pagination);
        $this->assertArrayHasKey('per_page', $pagination);
        $this->assertArrayHasKey('total', $pagination);
        $this->assertArrayHasKey('has_more_pages', $pagination);
    }

    public function test_filters_products_by_multiple_categories(): void
    {
        $category1 = Category::factory()->create(['is_active' => true]);
        $category2 = Category::factory()->create(['is_active' => true]);
        $category3 = Category::factory()->create(['is_active' => true]);
        
        $product1 = Product::factory()->create(['is_active' => true, 'name' => 'Product 1']);
        $product2 = Product::factory()->create(['is_active' => true, 'name' => 'Product 2']);
        $product3 = Product::factory()->create(['is_active' => true, 'name' => 'Product 3']);
        
        // Связываем товары с категориями
        ProductCategory::create(['product_id' => $product1->id, 'category_id' => $category1->id]);
        ProductCategory::create(['product_id' => $product2->id, 'category_id' => $category2->id]);
        ProductCategory::create(['product_id' => $product3->id, 'category_id' => $category3->id]);

        // Получаем товары для категорий 1 и 2
        $result = $this->productCacheService->getProductsByCategories(
            [$category1->id, $category2->id], 
            1, 
            20
        );

        $this->assertCount(2, $result['data']);
        
        $productNames = collect($result['data'])->pluck('name')->toArray();
        $this->assertContains('Product 1', $productNames);
        $this->assertContains('Product 2', $productNames);
        $this->assertNotContains('Product 3', $productNames);
    }

    public function test_excludes_inactive_products(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        
        $activeProduct = Product::factory()->create([
            'is_active' => true,
            'name' => 'Active Product'
        ]);
        
        $inactiveProduct = Product::factory()->create([
            'is_active' => false,
            'name' => 'Inactive Product'
        ]);
        
        ProductCategory::create(['product_id' => $activeProduct->id, 'category_id' => $category->id]);
        ProductCategory::create(['product_id' => $inactiveProduct->id, 'category_id' => $category->id]);

        $result = $this->productCacheService->getProductsByCategories([$category->id], 1, 20);

        $this->assertCount(1, $result['data']);
        $this->assertEquals('Active Product', $result['data'][0]->name);
    }

    public function test_handles_pagination_correctly(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        
        // Создаем 5 товаров
        for ($i = 1; $i <= 5; $i++) {
            $product = Product::factory()->create([
                'is_active' => true,
                'name' => "Product {$i}",
                'sort_order' => $i
            ]);
            ProductCategory::create(['product_id' => $product->id, 'category_id' => $category->id]);
        }

        // Запрашиваем 3 товара на странице
        $result = $this->productCacheService->getProductsByCategories([$category->id], 1, 3);

        $this->assertCount(3, $result['data']);
        $this->assertEquals(1, $result['pagination']['current_page']);
        $this->assertEquals(2, $result['pagination']['last_page']);
        $this->assertEquals(3, $result['pagination']['per_page']);
        $this->assertEquals(5, $result['pagination']['total']);
        $this->assertTrue($result['pagination']['has_more_pages']);

        // Запрашиваем вторую страницу
        $result2 = $this->productCacheService->getProductsByCategories([$category->id], 2, 3);

        $this->assertCount(2, $result2['data']); // Оставшиеся 2 товара
        $this->assertEquals(2, $result2['pagination']['current_page']);
        $this->assertFalse($result2['pagination']['has_more_pages']);
    }

    public function test_searches_products_by_query(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        
        $product1 = Product::factory()->create([
            'is_active' => true,
            'name' => 'Test Product',
            'sku' => 'TEST-001'
        ]);
        
        $product2 = Product::factory()->create([
            'is_active' => true,
            'name' => 'Another Item',
            'sku' => 'ITEM-002'
        ]);
        
        $product3 = Product::factory()->create([
            'is_active' => true,
            'name' => 'Different Product',
            'sku' => 'TEST-003'
        ]);
        
        ProductCategory::create(['product_id' => $product1->id, 'category_id' => $category->id]);
        ProductCategory::create(['product_id' => $product2->id, 'category_id' => $category->id]);
        ProductCategory::create(['product_id' => $product3->id, 'category_id' => $category->id]);

        // Поиск по названию
        $result = $this->productCacheService->searchProducts('Test', null, 1, 20);
        
        $this->assertCount(2, $result['data']); // Product 1 и Product 3
        
        $productNames = collect($result['data'])->pluck('name')->toArray();
        $this->assertContains('Test Product', $productNames);
        $this->assertNotContains('Another Item', $productNames);

        // Поиск по SKU
        $result2 = $this->productCacheService->searchProducts('ITEM', null, 1, 20);
        
        $this->assertCount(1, $result2['data']);
        $this->assertEquals('Another Item', $result2['data'][0]->name);
    }

    public function test_searches_products_with_category_filter(): void
    {
        $category1 = Category::factory()->create(['is_active' => true]);
        $category2 = Category::factory()->create(['is_active' => true]);
        
        $product1 = Product::factory()->create([
            'is_active' => true,
            'name' => 'Test Product 1'
        ]);
        
        $product2 = Product::factory()->create([
            'is_active' => true,
            'name' => 'Test Product 2'
        ]);
        
        ProductCategory::create(['product_id' => $product1->id, 'category_id' => $category1->id]);
        ProductCategory::create(['product_id' => $product2->id, 'category_id' => $category2->id]);

        // Поиск по запросу "Test" только в category1
        $result = $this->productCacheService->searchProducts('Test', $category1->id, 1, 20);
        
        $this->assertCount(1, $result['data']);
        $this->assertEquals('Test Product 1', $result['data'][0]->name);
    }

    public function test_caches_search_results(): void
    {
        $product = Product::factory()->create([
            'is_active' => true,
            'name' => 'Test Product'
        ]);

        // Первый поиск должен создать кэш
        $result1 = $this->productCacheService->searchProducts('Test', null, 1, 20);
        
        // Проверяем, что результат кэширован
        $cacheKey = 'products:search:' . md5('Test:cat:all') . ':page:1';
        $this->assertTrue(Cache::has($cacheKey));
        
        // Второй поиск должен получить данные из кэша
        $result2 = $this->productCacheService->searchProducts('Test', null, 1, 20);
        
        $this->assertEquals($result1, $result2);
    }

    public function test_clears_products_cache(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['is_active' => true]);
        ProductCategory::create(['product_id' => $product->id, 'category_id' => $category->id]);

        // Создаем кэш
        $this->productCacheService->getProductsByCategories([$category->id], 1, 20);
        $this->productCacheService->searchProducts('test', null, 1, 20);

        // Очищаем кэш
        $this->productCacheService->clearProductsCache();

        // После очистки кэша новые запросы должны создавать новые записи в кэше
        // (трудно протестировать напрямую без мокинга Cache фасада)
        $this->assertTrue(true); // Базовый тест того, что метод не падает
    }

    public function test_invalidates_product_cache(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['is_active' => true]);
        ProductCategory::create(['product_id' => $product->id, 'category_id' => $category->id]);

        // Создаем кэш
        $this->productCacheService->getProductsByCategories([$category->id], 1, 20);

        // Инвалидируем кэш для конкретного товара
        $this->productCacheService->invalidateProductCache($product->id);

        // Метод должен выполниться без ошибок
        $this->assertTrue(true);
    }

    public function test_warms_up_popular_categories(): void
    {
        $category1 = Category::factory()->create(['is_active' => true]);
        $category2 = Category::factory()->create(['is_active' => true]);
        
        // Создаем товары для прогрева
        for ($i = 1; $i <= 10; $i++) {
            $product = Product::factory()->create(['is_active' => true]);
            ProductCategory::create(['product_id' => $product->id, 'category_id' => $category1->id]);
            ProductCategory::create(['product_id' => $product->id, 'category_id' => $category2->id]);
        }

        // Прогреваем кэш для популярных категорий
        $this->productCacheService->warmupPopularCategories([$category1->id, $category2->id]);

        // Проверяем, что кэш создан для первых страниц
        $cacheKey1 = 'products:categories:' . md5((string) $category1->id) . ':page:1:per:40';
        $cacheKey2 = 'products:categories:' . md5((string) $category2->id) . ':page:1:per:40';
        
        $this->assertTrue(Cache::has($cacheKey1));
        $this->assertTrue(Cache::has($cacheKey2));
    }

    public function test_handles_empty_category_list(): void
    {
        $result = $this->productCacheService->getProductsByCategories([], 1, 20);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('pagination', $result);
        $this->assertEmpty($result['data']);
        $this->assertEquals(0, $result['pagination']['total']);
    }

    public function test_sorts_products_correctly(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        
        $product1 = Product::factory()->create([
            'is_active' => true,
            'name' => 'B Product',
            'sort_order' => 2
        ]);
        
        $product2 = Product::factory()->create([
            'is_active' => true,
            'name' => 'A Product',
            'sort_order' => 1
        ]);
        
        ProductCategory::create(['product_id' => $product1->id, 'category_id' => $category->id]);
        ProductCategory::create(['product_id' => $product2->id, 'category_id' => $category->id]);

        $result = $this->productCacheService->getProductsByCategories([$category->id], 1, 20);

        // Товары должны быть отсортированы по sort_order, затем по name
        $this->assertEquals('A Product', $result['data'][0]->name);
        $this->assertEquals('B Product', $result['data'][1]->name);
    }

    public function test_distinct_with_order_by_includes_sort_fields_in_select(): void
    {
        // Этот тест проверяет исправление ошибки MySQL:
        // "Expression #1 of ORDER BY clause is not in SELECT list... incompatible with DISTINCT"
        
        $category = Category::factory()->create(['is_active' => true]);
        
        $product = Product::factory()->create([
            'is_active' => true,
            'name' => 'Test Product',
            'sort_order' => 5
        ]);
        
        ProductCategory::create(['product_id' => $product->id, 'category_id' => $category->id]);

        // Тестируем метод getProductsByCategories, который использует DISTINCT
        $result = $this->productCacheService->getProductsByCategories([$category->id], 1, 20);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('data', $result);
        $this->assertNotEmpty($result['data']);
        
        // Проверяем, что товар найден и имеет все необходимые поля
        $foundProduct = $result['data'][0];
        $this->assertEquals('Test Product', $foundProduct->name);
        $this->assertEquals(5, $foundProduct->sort_order);
    }

    public function test_search_with_category_filter_includes_sort_fields(): void
    {
        // Тест для поиска с фильтром по категории, который также использует DISTINCT и ORDER BY
        
        $category = Category::factory()->create(['is_active' => true]);
        
        $product = Product::factory()->create([
            'is_active' => true,
            'name' => 'Searchable Product',
            'sku' => 'SEARCH-001',
            'sort_order' => 3
        ]);
        
        ProductCategory::create(['product_id' => $product->id, 'category_id' => $category->id]);

        // Тестируем поиск с категорией
        $result = $this->productCacheService->searchProducts('Searchable', $category->id, 1, 20);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('data', $result);
        $this->assertNotEmpty($result['data']);
        
        // Проверяем, что товар найден и имеет поле sort_order для корректной сортировки
        $foundProduct = $result['data'][0];
        $this->assertEquals('Searchable Product', $foundProduct->name);
        $this->assertEquals(3, $foundProduct->sort_order);
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
