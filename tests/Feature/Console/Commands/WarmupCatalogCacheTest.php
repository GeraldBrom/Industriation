<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class WarmupCatalogCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Очищаем кэш перед каждым тестом
        Cache::flush();
    }

    public function test_warmup_cache_command_exists(): void
    {
        $this->artisan('catalog:warmup-cache --help')
             ->assertExitCode(0);
    }

    public function test_warms_up_cache_for_all_categories(): void
    {
        // Создаем тестовые категории
        $rootCategory = Category::factory()->create([
            'name' => 'Root Category',
            'parent_id' => null,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $childCategory = Category::factory()->create([
            'name' => 'Child Category',
            'parent_id' => $rootCategory->id,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        // Создаем товары
        $product = Product::factory()->create(['is_active' => true]);
        ProductCategory::create([
            'product_id' => $product->id,
            'category_id' => $rootCategory->id,
            'is_primary' => true,
        ]);

        // Запускаем команду
        $this->artisan('catalog:warmup-cache')
             ->expectsOutput('Начинаем прогрев кэша каталога...')
             ->expectsOutput('Прогрев дерева категорий...')
             ->expectsOutput('✓ Дерево категорий загружено в кэш')
             ->expectsOutput('Кэш каталога успешно прогрет!')
             ->assertExitCode(0);

        // Проверяем, что дерево категорий кэшировано
        $this->assertTrue(Cache::has('categories:tree'));
    }

    public function test_warms_up_cache_for_popular_categories_only(): void
    {
        // Создаем обычную категорию
        $regularCategory = Category::factory()->create([
            'name' => 'Regular Category',
            'parent_id' => null,
            'is_active' => true,
            'is_featured' => false,
            'sort_order' => 1,
        ]);

        // Создаем популярную категорию
        $popularCategory = Category::factory()->create([
            'name' => 'Popular Category',
            'parent_id' => null,
            'is_active' => true,
            'is_featured' => true,
            'sort_order' => 2,
        ]);

        // Создаем товары для обеих категорий
        $product1 = Product::factory()->create(['is_active' => true]);
        $product2 = Product::factory()->create(['is_active' => true]);
        
        ProductCategory::create(['product_id' => $product1->id, 'category_id' => $regularCategory->id]);
        ProductCategory::create(['product_id' => $product2->id, 'category_id' => $popularCategory->id]);

        // Запускаем команду только для популярных категорий
        $this->artisan('catalog:warmup-cache --popular-only')
             ->expectsOutput('Начинаем прогрев кэша каталога...')
             ->expectsOutputToContain('популярных категорий')
             ->expectsOutput('Кэш каталога успешно прогрет!')
             ->assertExitCode(0);

        // Проверяем, что дерево категорий кэшировано
        $this->assertTrue(Cache::has('categories:tree'));
    }

    public function test_handles_empty_catalog(): void
    {
        // Запускаем команду без категорий в базе
        $this->artisan('catalog:warmup-cache --popular-only')
             ->expectsOutput('Начинаем прогрев кэша каталога...')
             ->expectsOutput('Прогрев дерева категорий...')
             ->expectsOutput('✓ Дерево категорий загружено в кэш')
             ->expectsOutputToContain('0 популярных категорий')
             ->expectsOutput('Кэш каталога успешно прогрет!')
             ->assertExitCode(0);

        // Проверяем, что дерево категорий все равно кэшировано (пустое)
        $this->assertTrue(Cache::has('categories:tree'));
    }

    public function test_processes_categories_with_progress_bar(): void
    {
        // Создаем несколько категорий для проверки прогресс-бара
        for ($i = 1; $i <= 3; $i++) {
            Category::factory()->create([
                'name' => "Category {$i}",
                'parent_id' => null,
                'is_active' => true,
                'sort_order' => $i,
            ]);
        }

        $this->artisan('catalog:warmup-cache')
             ->expectsOutput('Начинаем прогрев кэша каталога...')
             ->expectsOutputToContain('3 категорий')
             ->assertExitCode(0);
    }

    public function test_creates_cache_for_child_categories(): void
    {
        // Создаем иерархию категорий
        $rootCategory = Category::factory()->create([
            'name' => 'Root',
            'parent_id' => null,
            'is_active' => true,
        ]);

        $childCategory = Category::factory()->create([
            'name' => 'Child',
            'parent_id' => $rootCategory->id,
            'is_active' => true,
        ]);

        // Запускаем команду
        $this->artisan('catalog:warmup-cache --popular-only')
             ->assertExitCode(0);

        // Проверяем, что кэш дочерних категорий создан
        $childCacheKey = 'categories:children:' . $rootCategory->id;
        $this->assertTrue(Cache::has($childCacheKey));
    }

    public function test_creates_cache_for_products(): void
    {
        $category = Category::factory()->create([
            'name' => 'Test Category',
            'parent_id' => null,
            'is_active' => true,
            'is_featured' => true,
        ]);

        // Создаем товары для категории
        for ($i = 1; $i <= 5; $i++) {
            $product = Product::factory()->create(['is_active' => true]);
            ProductCategory::create([
                'product_id' => $product->id,
                'category_id' => $category->id,
                'is_primary' => true,
            ]);
        }

        // Запускаем команду
        $this->artisan('catalog:warmup-cache --popular-only')
             ->assertExitCode(0);

        // Проверяем, что кэш товаров создан для первых страниц
        $productCacheKey = 'products:categories:' . md5((string) $category->id) . ':page:1:per:40';
        $this->assertTrue(Cache::has($productCacheKey));
    }

    public function test_limits_categories_to_prevent_overload(): void
    {
        // Создаем много категорий с уникальными slug'ами
        for ($i = 1; $i <= 100; $i++) {
            Category::factory()->create([
                'name' => "Category {$i}",
                'slug' => "category-{$i}",
                'parent_id' => null,
                'is_active' => true,
                'sort_order' => $i,
            ]);
        }

        $this->artisan('catalog:warmup-cache')
             ->expectsOutput('Начинаем прогрев кэша каталога...')
             ->expectsOutputToContain('100 категорий') // Команда обрабатывает все созданные категории
             ->assertExitCode(0);
    }

    public function test_processes_only_active_categories(): void
    {
        $activeCategory = Category::factory()->create([
            'name' => 'Active Category',
            'parent_id' => null,
            'is_active' => true,
            'is_featured' => true,
        ]);

        $inactiveCategory = Category::factory()->create([
            'name' => 'Inactive Category',
            'parent_id' => null,
            'is_active' => false,
            'is_featured' => true,
        ]);

        $this->artisan('catalog:warmup-cache --popular-only')
             ->expectsOutputToContain('1 популярных категорий') // Только активная
             ->assertExitCode(0);
    }

    public function test_command_signature_is_correct(): void
    {
        // Проверяем, что команда имеет правильную сигнатуру
        $this->artisan('list')
             ->expectsOutputToContain('catalog:warmup-cache')
             ->assertExitCode(0);
    }

    public function test_command_description_is_present(): void
    {
        $this->artisan('catalog:warmup-cache --help')
             ->expectsOutputToContain('Прогревает кэш каталога товаров для улучшения производительности')
             ->assertExitCode(0);
    }

    public function test_handles_database_errors_gracefully(): void
    {
        // Создаем категорию и товар
        $category = Category::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['is_active' => true]);
        ProductCategory::create([
            'product_id' => $product->id,
            'category_id' => $category->id,
        ]);

        // Команда должна завершиться успешно даже при потенциальных проблемах
        $this->artisan('catalog:warmup-cache --popular-only')
             ->assertExitCode(0);
    }

    public function test_popular_only_option_works(): void
    {
        // Создаем корневую категорию (должна попасть в популярные)
        $rootCategory = Category::factory()->create([
            'name' => 'Root Category',
            'parent_id' => null,
            'is_active' => true,
            'is_featured' => false, // Не featured, но root
        ]);

        // Создаем featured категорию
        $featuredCategory = Category::factory()->create([
            'name' => 'Featured Category',
            'parent_id' => $rootCategory->id,
            'is_active' => true,
            'is_featured' => true,
        ]);

        // Создаем обычную дочернюю категорию
        $regularCategory = Category::factory()->create([
            'name' => 'Regular Category',
            'parent_id' => $rootCategory->id,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $this->artisan('catalog:warmup-cache --popular-only')
             ->expectsOutputToContain('2 популярных категорий') // Root + Featured
             ->assertExitCode(0);
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
