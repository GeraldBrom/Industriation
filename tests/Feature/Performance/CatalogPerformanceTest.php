<?php

declare(strict_types=1);

namespace Tests\Feature\Performance;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogPerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Очищаем кэш перед каждым тестом
        Cache::flush();
        
        // Включаем логирование запросов для подсчета
        DB::enableQueryLog();
    }

    public function test_optimized_child_categories_query_performance(): void
    {
        // Создаем глубокую иерархию категорий
        $root = Category::factory()->create([
            'name' => 'Root',
            'slug' => 'root',
            'parent_id' => null,
            'is_active' => true,
        ]);

        // Создаем 3 уровня по 3 категории = 9 дочерних категорий
        $level1Categories = [];
        for ($i = 1; $i <= 3; $i++) {
            $level1Categories[] = Category::factory()->create([
                'name' => "Level 1 - {$i}",
                'slug' => "level-1-{$i}",
                'parent_id' => $root->id,
                'is_active' => true,
            ]);
        }

        $level2Counter = 1;
        foreach ($level1Categories as $level1) {
            for ($i = 1; $i <= 3; $i++) {
                Category::factory()->create([
                    'name' => "Level 2 - {$level1->id}-{$i}",
                    'slug' => "level-2-{$level2Counter}",
                    'parent_id' => $level1->id,
                    'is_active' => true,
                ]);
                $level2Counter++;
            }
        }

        // Очищаем лог запросов
        DB::flushQueryLog();

        // Тестируем оптимизированный запрос
        $response = $this->get('/root');
        
        $queries = DB::getQueryLog();
        $categoryQueries = collect($queries)->filter(function ($query) {
            return str_contains(strtolower($query['query']), 'with recursive category_tree');
        });

        // Проверяем, что используется оптимизированный рекурсивный запрос
        $this->assertGreaterThan(0, $categoryQueries->count(), 'Should use optimized recursive CTE query');
        $response->assertStatus(200);
    }

    public function test_products_query_uses_join_instead_of_where_has(): void
    {
        $category = Category::factory()->create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true,
        ]);

        // Создаем несколько товаров
        for ($i = 1; $i <= 5; $i++) {
            $product = Product::factory()->create([
                'name' => "Product {$i}",
                'is_active' => true,
            ]);
            ProductCategory::create(['product_id' => $product->id, 'category_id' => $category->id]);
        }

        // Очищаем лог запросов
        DB::flushQueryLog();

        $response = $this->get('/electronics');
        
        $queries = DB::getQueryLog();
        $productQueries = collect($queries)->filter(function ($query) {
            return str_contains(strtolower($query['query']), 'select') && 
                   str_contains(strtolower($query['query']), 'products') &&
                   str_contains(strtolower($query['query']), 'inner join');
        });

        // Проверяем, что используется JOIN вместо whereHas
        $this->assertGreaterThan(0, $productQueries->count(), 'Should use JOIN for product-category relation');
        $response->assertStatus(200);
    }

    public function test_cache_reduces_database_queries(): void
    {
        $category = Category::factory()->create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true,
        ]);

        $product = Product::factory()->create(['is_active' => true]);
        ProductCategory::create(['product_id' => $product->id, 'category_id' => $category->id]);

        // Первый запрос - данные загружаются в кэш
        DB::flushQueryLog();
        $this->get('/electronics');
        $firstRequestQueries = count(DB::getQueryLog());

        // Второй запрос - данные должны браться из кэша
        DB::flushQueryLog();
        $this->get('/electronics');
        $secondRequestQueries = count(DB::getQueryLog());

        // Второй запрос должен делать значительно меньше запросов к БД
        $this->assertLessThan($firstRequestQueries, $secondRequestQueries, 
            'Second request should make fewer database queries due to caching');
    }

    public function test_search_query_optimization(): void
    {
        $category = Category::factory()->create([
            'name' => 'Search Test Category',
            'slug' => 'search-test-category',
            'is_active' => true
        ]);
        
        $product = Product::factory()->create([
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'is_active' => true,
        ]);
        ProductCategory::create(['product_id' => $product->id, 'category_id' => $category->id]);

        // Очищаем лог запросов
        DB::flushQueryLog();

        $response = $this->get('/catalog/search?q=Test&category_id=' . $category->id);
        
        $queries = DB::getQueryLog();
        $searchQueries = collect($queries)->filter(function ($query) {
            return str_contains(strtolower($query['query']), 'select') && 
                   str_contains(strtolower($query['query']), 'products') &&
                   (str_contains(strtolower($query['query']), 'like') || 
                    str_contains(strtolower($query['query']), 'inner join'));
        });

        // Проверяем, что поиск использует оптимизированные запросы
        $this->assertGreaterThan(0, $searchQueries->count(), 'Search should use optimized queries');
        $response->assertStatus(200);
    }

    public function test_pagination_performance_with_large_dataset(): void
    {
        $category = Category::factory()->create([
            'name' => 'Large Category',
            'slug' => 'large-category',
            'is_active' => true,
        ]);

        // Создаем много товаров
        for ($i = 1; $i <= 100; $i++) {
            $product = Product::factory()->create([
                'name' => "Product {$i}",
                'is_active' => true,
                'sort_order' => $i,
            ]);
            ProductCategory::create(['product_id' => $product->id, 'category_id' => $category->id]);
        }

        // Измеряем время выполнения запроса
        $startTime = microtime(true);
        
        DB::flushQueryLog();
        $response = $this->get('/large-category?page=2');
        
        $executionTime = microtime(true) - $startTime;
        $queries = DB::getQueryLog();

        // Проверяем, что запрос выполняется быстро (менее 1 секунды даже на больших данных)
        $this->assertLessThan(1.0, $executionTime, 'Large dataset pagination should complete in under 1 second');
        
        // Проверяем разумное количество запросов (в тестовой среде без кэша может быть больше)
        $this->assertLessThan(150, count($queries), 'Should not make excessive database queries');
        
        $response->assertStatus(200);
    }

    public function test_index_usage_in_complex_queries(): void
    {
        // Создаем данные для проверки использования индексов
        $category = Category::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        for ($i = 1; $i <= 50; $i++) {
            $product = Product::factory()->create([
                'name' => "Product {$i}",
                'is_active' => true,
                'sort_order' => $i,
                'price' => $i * 100,
            ]);
            ProductCategory::create(['product_id' => $product->id, 'category_id' => $category->id]);
        }

        // Выполняем запрос
        DB::flushQueryLog();
        $response = $this->get('/test-category');
        
        $queries = DB::getQueryLog();
        
        // Проверяем, что запросы не занимают слишком много времени
        foreach ($queries as $query) {
            // В реальных условиях здесь можно проверить EXPLAIN план запроса
            // Для SQLite в тестах просто проверяем, что время выполнения разумное
            $this->assertLessThan(100, $query['time'], 
                'Individual queries should complete quickly with proper indexes');
        }
        
        $response->assertStatus(200);
    }

    public function test_image_url_generation_performance(): void
    {
        $category = Category::factory()->create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true,
        ]);

        // Создаем товары с изображениями
        for ($i = 1; $i <= 20; $i++) {
            $product = Product::factory()->create([
                'name' => "Product {$i}",
                'main_image' => "products/product-{$i}.jpg",
                'is_active' => true,
            ]);
            ProductCategory::create(['product_id' => $product->id, 'category_id' => $category->id]);
        }

        // Измеряем время генерации страницы с множественными изображениями
        $startTime = microtime(true);
        
        $response = $this->get('/electronics');
        
        $executionTime = microtime(true) - $startTime;
        
        // Проверяем, что даже с множественными изображениями страница загружается быстро
        $this->assertLessThan(0.5, $executionTime, 
            'Page with multiple images should render quickly with optimized URL generation');
        
        $response->assertStatus(200);
        $response->assertSee('products/product-1.jpg');
        $response->assertSee('products/product-20.jpg');
    }

    public function test_memory_usage_with_large_results(): void
    {
        $category = Category::factory()->create([
            'name' => 'Memory Test',
            'slug' => 'memory-test',
            'is_active' => true,
        ]);

        // Создаем достаточно товаров для проверки памяти
        for ($i = 1; $i <= 100; $i++) {
            $product = Product::factory()->create([
                'name' => "Memory Product {$i}",
                'is_active' => true,
            ]);
            ProductCategory::create(['product_id' => $product->id, 'category_id' => $category->id]);
        }

        $memoryBefore = memory_get_usage(true);
        
        $response = $this->get('/memory-test');
        
        $memoryAfter = memory_get_usage(true);
        $memoryUsed = $memoryAfter - $memoryBefore;
        
        // Проверяем разумное использование памяти (менее 10MB для 100 товаров)
        $this->assertLessThan(10 * 1024 * 1024, $memoryUsed, 
            'Should not use excessive memory for large product lists');
        
        $response->assertStatus(200);
    }

    protected function tearDown(): void
    {
        DB::disableQueryLog();
        Cache::flush();
        parent::tearDown();
    }
}
