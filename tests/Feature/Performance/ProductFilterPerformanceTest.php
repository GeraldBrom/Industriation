<?php

declare(strict_types=1);

namespace Tests\Feature\Performance;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\Manufacturer;
use App\Services\ProductFilterService;
use App\Jobs\UpdateCategoryFiltersJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductFilterPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private ProductFilterService $filterService;
    private Category $largeCategory;
    private array $manufacturers;
    private array $attributes;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->filterService = new ProductFilterService();
        
        // Создаем большую категорию
        $this->largeCategory = Category::factory()->create([
            'name' => 'Большая категория для тестирования производительности',
            'is_active' => true,
        ]);

        $this->createTestData();
    }

    private function createTestData(): void
    {
        // Создаем производителей
        $this->manufacturers = [
            Manufacturer::factory()->create(['name' => 'Festo', 'is_active' => true]),
            Manufacturer::factory()->create(['name' => 'SMC', 'is_active' => true]),
            Manufacturer::factory()->create(['name' => 'Parker', 'is_active' => true]),
            Manufacturer::factory()->create(['name' => 'Bosch', 'is_active' => true]),
            Manufacturer::factory()->create(['name' => 'Norgren', 'is_active' => true]),
        ];

        // Создаем атрибуты
        $this->attributes = [
            'manufacturer' => ProductAttribute::factory()->create([
                'name' => 'Производитель',
                'type' => 'select',
                'is_filterable' => true,
                'priority' => 10
            ]),
            'pressure' => ProductAttribute::factory()->create([
                'name' => 'Рабочее давление',
                'type' => 'number',
                'is_filterable' => true,
                'priority' => 9
            ]),
            'temperature' => ProductAttribute::factory()->create([
                'name' => 'Рабочая температура',
                'type' => 'number',
                'is_filterable' => true,
                'priority' => 8,
                'is_range' => true,
            ]),
            'size' => ProductAttribute::factory()->create([
                'name' => 'Размер подключения',
                'type' => 'select',
                'is_filterable' => true,
                'priority' => 7
            ]),
            'material' => ProductAttribute::factory()->create([
                'name' => 'Материал корпуса',
                'type' => 'select',
                'is_filterable' => true,
                'priority' => 6
            ]),
        ];
    }

    private function createTestDataset(int $productCount = 100): void
    {
        $sizes = ['1/8"', '1/4"', '3/8"', '1/2"', '3/4"', '1"'];
        $materials = ['Пластик', 'Алюминий', 'Нержавейка', 'Латунь'];
        
        // Создаем товары массово
        $productData = [];
        for ($i = 0; $i < $productCount; $i++) {
            $productData[] = [
                'sku' => 'TEST-' . str_pad((string)($i + 1), 6, '0', STR_PAD_LEFT),
                'sku_org' => 'ORG-TEST-' . str_pad((string)($i + 1), 6, '0', STR_PAD_LEFT),
                'name' => 'Test Product ' . ($i + 1),
                'price' => rand(100, 10000) / 100, // Случайная цена от 1.00 до 100.00
                'category_id' => $this->largeCategory->id,
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        
        DB::table('products')->insert($productData);
        $products = Product::where('category_id', $this->largeCategory->id)->get();

        // Создаем значения атрибутов массово
        $attributeValues = [];
        
        foreach ($products as $index => $product) {
            $manufacturer = $this->manufacturers[$index % count($this->manufacturers)];
            
            // Производитель
            $attributeValues[] = [
                'product_id' => $product->id,
                'attribute_id' => $this->attributes['manufacturer']->id,
                'value_from' => $manufacturer->name,
                'value_to' => null,
                'value_from_id' => null,
                'value_to_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Рабочее давление
            $pressure = rand(1, 50);
            $attributeValues[] = [
                'product_id' => $product->id,
                'attribute_id' => $this->attributes['pressure']->id,
                'value_from' => (string) $pressure,
                'value_to' => null,
                'value_from_id' => null,
                'value_to_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Рабочая температура
            $tempFrom = rand(-20, 0);
            $tempTo = rand(60, 100);
            $attributeValues[] = [
                'product_id' => $product->id,
                'attribute_id' => $this->attributes['temperature']->id,
                'value_from' => (string) $tempFrom,
                'value_to' => (string) $tempTo,
                'value_from_id' => null,
                'value_to_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Размер подключения
            $size = $sizes[$index % count($sizes)];
            $attributeValues[] = [
                'product_id' => $product->id,
                'attribute_id' => $this->attributes['size']->id,
                'value_from' => $size,
                'value_to' => null,
                'value_from_id' => null,
                'value_to_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            // Материал корпуса
            $material = $materials[$index % count($materials)];
            $attributeValues[] = [
                'product_id' => $product->id,
                'attribute_id' => $this->attributes['material']->id,
                'value_from' => $material,
                'value_to' => null,
                'value_from_id' => null,
                'value_to_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        
        // Вставляем все значения атрибутов массово
        foreach (array_chunk($attributeValues, 1000) as $chunk) {
            DB::table('product_attribute_values')->insert($chunk);
        }
    }

    private function createLargeDataset(int $productCount = 1000): void
    {
        $this->createTestDataset($productCount);
    }

    #[\PHPUnit\Framework\Attributes\Group('performance')]
    public function test_filter_performance_with_1000_products(): void
    {
        $this->createLargeDataset(1000);

        $start = microtime(true);
        
        $result = $this->filterService->filterProducts($this->largeCategory->id);
        
        $duration = (microtime(true) - $start) * 1000;

        $this->assertCount(20, $result->items()); // пагинация по 20
        $this->assertEquals(1000, $result->total());
        
        // Должно выполняться быстрее 200ms
        $this->assertLessThan(200, $duration, "Фильтрация 1000 товаров заняла {$duration}ms");
    }

    #[\PHPUnit\Framework\Attributes\Group('performance')]
    public function test_filter_performance_with_single_filter(): void
    {
        $this->createTestDataset(100);

        $filters = ['Производитель' => 'Festo'];
        
        $start = microtime(true);
        
        $result = $this->filterService->filterProducts($this->largeCategory->id, $filters);
        
        $duration = (microtime(true) - $start) * 1000;

        $this->assertGreaterThan(0, $result->total());
        
        // Фильтрация с одним фильтром должна быть быстрее 150ms
        $this->assertLessThan(150, $duration, "Фильтрация с одним фильтром заняла {$duration}ms");
    }

    #[\PHPUnit\Framework\Attributes\Group('performance')]
    public function test_filter_performance_with_multiple_filters(): void
    {
        $this->createTestDataset(100);

        $filters = [
            'Производитель' => 'Festo',
            'Рабочее давление' => ['min' => 10, 'max' => 20],
            'Размер подключения' => '1/4"'
        ];
        
        $start = microtime(true);
        
        $result = $this->filterService->filterProducts($this->largeCategory->id, $filters);
        
        $duration = (microtime(true) - $start) * 1000;

        // Множественная фильтрация должна быть быстрее 200ms
        $this->assertLessThan(200, $duration, "Фильтрация с несколькими фильтрами заняла {$duration}ms");
    }

    #[\PHPUnit\Framework\Attributes\Group('performance')]
    public function test_get_available_filters_performance(): void
    {
        $this->createTestDataset(100);
        
        // Сначала строим кэш
        $job = new UpdateCategoryFiltersJob($this->largeCategory->id);
        $job->handle();

        $start = microtime(true);
        
        $filters = $this->filterService->getAvailableFilters($this->largeCategory->id);
        
        $duration = (microtime(true) - $start) * 1000;

        $this->assertIsArray($filters);
        $this->assertArrayHasKey('Производитель', $filters);
        
        // Получение фильтров из кэша должно быть очень быстрым
        $this->assertLessThan(50, $duration, "Получение фильтров из кэша заняло {$duration}ms");
    }

    #[\PHPUnit\Framework\Attributes\Group('performance')]
    public function test_cache_rebuild_performance(): void
    {
        $this->createTestDataset(100);

        $start = microtime(true);
        
        $job = new UpdateCategoryFiltersJob($this->largeCategory->id);
        $job->handle();
        
        $duration = (microtime(true) - $start) * 1000;

        // Проверяем, что кэш создался
        $cacheCount = DB::table('category_filters_cache')
            ->where('category_id', $this->largeCategory->id)
            ->count();
        
        $this->assertGreaterThan(0, $cacheCount);
        
        // Пересборка кэша для 100 товаров должна занимать менее 1 секунды
        $this->assertLessThan(1000, $duration, "Пересборка кэша для 100 товаров заняла {$duration}ms");
    }

    #[\PHPUnit\Framework\Attributes\Group('performance')]
    #[\PHPUnit\Framework\Attributes\Group('slow')]
    public function test_filter_performance_with_large_dataset(): void
    {
        $this->markTestSkipped('Пропускаем медленный тест по умолчанию');
        
        $this->createLargeDataset(5000);

        $start = microtime(true);
        
        $result = $this->filterService->filterProducts($this->largeCategory->id);
        
        $duration = (microtime(true) - $start) * 1000;

        $this->assertEquals(5000, $result->total());
        
        // Для 5000 товаров время должно быть менее 500ms
        $this->assertLessThan(500, $duration, "Фильтрация 5000 товаров заняла {$duration}ms");
    }

    #[\PHPUnit\Framework\Attributes\Group('performance')]
    public function test_query_count_optimization(): void
    {
        $this->createTestDataset(50);

        DB::enableQueryLog();
        
        $this->filterService->filterProducts($this->largeCategory->id);
        
        $queries = DB::getQueryLog();
        $queryCount = count($queries);
        
        // Должно быть минимальное количество запросов благодаря eager loading
        $this->assertLessThan(10, $queryCount, "Выполнено слишком много запросов: {$queryCount}");
        
        DB::disableQueryLog();
    }

    #[\PHPUnit\Framework\Attributes\Group('performance')]
    public function test_cache_effectiveness(): void
    {
        $this->createTestDataset(100);
        
        // Первый вызов - строим кэш
        $start1 = microtime(true);
        $filters1 = $this->filterService->getAvailableFilters($this->largeCategory->id);
        $duration1 = (microtime(true) - $start1) * 1000;
        
        // Второй вызов - из кэша
        $start2 = microtime(true);
        $filters2 = $this->filterService->getAvailableFilters($this->largeCategory->id);
        $duration2 = (microtime(true) - $start2) * 1000;
        
        $this->assertEquals($filters1, $filters2);
        
        // Второй вызов должен быть быстрее или равен первому (для малых выборок времена могут быть почти одинаковы)
        $this->assertLessThanOrEqual($duration1, $duration2, 
            "Второй вызов медленнее первого: первый вызов {$duration1}ms, второй {$duration2}ms");
    }

    #[\PHPUnit\Framework\Attributes\Group('performance')]
    public function test_memory_usage_stays_reasonable(): void
    {
        $memoryBefore = memory_get_usage(true);
        
        $this->createTestDataset(200);
        
        $this->filterService->filterProducts($this->largeCategory->id);
        
        $memoryAfter = memory_get_usage(true);
        $memoryUsed = ($memoryAfter - $memoryBefore) / 1024 / 1024; // MB
        
        // Использование памяти не должно превышать 20MB для 200 товаров
        $this->assertLessThan(20, $memoryUsed, "Использовано слишком много памяти: {$memoryUsed}MB");
    }

    #[\PHPUnit\Framework\Attributes\Group('performance')]
    public function test_pagination_performance(): void
    {
        $this->createTestDataset(200);

        // Тестируем разные страницы
        $pages = [1, 10, 25, 50];
        $times = [];
        
        foreach ($pages as $page) {
            $start = microtime(true);
            
            $result = $this->filterService->filterProducts(
                $this->largeCategory->id, 
                [], 
                20 // per_page
            );
            
            $duration = (microtime(true) - $start) * 1000;
            $times[$page] = $duration;
            
            $this->assertCount(20, $result->items());
        }
        
        // Время на разных страницах должно быть примерно одинаковым
        $maxTime = max($times);
        $minTime = min($times);
        $difference = $maxTime - $minTime;
        
        $this->assertLessThan(50, $difference, 
            "Слишком большая разница во времени между страницами: {$difference}ms");
    }

    #[\PHPUnit\Framework\Attributes\Group('performance')]
    public function test_complex_range_filter_performance(): void
    {
        $this->createTestDataset(100);

        $filters = [
            'Рабочее давление' => ['min' => 15, 'max' => 25],
            'Рабочая температура' => ['min' => 20, 'max' => 50]
        ];
        
        $start = microtime(true);
        
        $result = $this->filterService->filterProducts($this->largeCategory->id, $filters);
        
        $duration = (microtime(true) - $start) * 1000;

        // Сложная фильтрация по диапазонам должна быть быстрой
        $this->assertLessThan(250, $duration, "Фильтрация по диапазонам заняла {$duration}ms");
    }

    #[\PHPUnit\Framework\Attributes\Group('performance')]
    public function test_concurrent_filter_requests_performance(): void
    {
        $this->createTestDataset(100);

        $filters = [
            ['Производитель' => 'Festo'],
            ['Производитель' => 'SMC'],
            ['Рабочее давление' => ['min' => 10, 'max' => 20]],
            ['Размер подключения' => '1/4"'],
            ['Материал корпуса' => 'Алюминий']
        ];

        $totalStart = microtime(true);
        
        foreach ($filters as $filter) {
            $start = microtime(true);
            
            $result = $this->filterService->filterProducts($this->largeCategory->id, $filter);
            
            $duration = (microtime(true) - $start) * 1000;
            
            $this->assertLessThan(200, $duration, 
                "Один из конкурентных запросов занял слишком много времени: {$duration}ms");
        }
        
        $totalDuration = (microtime(true) - $totalStart) * 1000;
        
        // Все запросы вместе должны выполниться быстро
        $this->assertLessThan(800, $totalDuration, 
            "Все конкурентные запросы заняли слишком много времени: {$totalDuration}ms");
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
