<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductAttributeGroup;
use App\Models\ProductAttributeFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Тестирование edge cases и error handling для фильтров каталога
 */
class CatalogFiltersEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    /**
     * Тест: Запрос к несуществующей категории возвращает 404
     */
    public function test_ajax_request_to_nonexistent_category_returns_404(): void
    {
        $response = $this->get('/catalog/nonexistent-category', [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(404);
    }

    /**
     * Тест: Фильтрация по несуществующему производителю возвращает пустой результат
     */
    public function test_ajax_filter_by_nonexistent_manufacturer(): void
    {
        $category = Category::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true
        ]);

        $product = Product::factory()->create([
            'name' => 'Test Product',
            'is_active' => true
        ]);

        ProductCategory::create([
            'product_id' => $product->id, 
            'category_id' => $category->id
        ]);

        $url = "/catalog/{$category->slug}?" . http_build_query([
            'manufacturers' => [99999] // Несуществующий ID
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        
        $data = $response->json();
        $this->assertEquals(0, $data['total']);
    }

    /**
     * Тест: Некорректные параметры цены обрабатываются корректно
     */
    public function test_ajax_filter_with_invalid_price_parameters(): void
    {
        $category = Category::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true
        ]);

        $product = Product::factory()->create([
            'name' => 'Test Product',
            'price' => 1000,
            'is_active' => true
        ]);

        ProductCategory::create([
            'product_id' => $product->id, 
            'category_id' => $category->id
        ]);

        // Тест с отрицательными ценами
        $url = "/catalog/{$category->slug}?" . http_build_query([
            'price_from' => -100,
            'price_to' => -50
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertIsInt($data['total']);

        // Тест с некорректным форматом цены
        $url = "/catalog/{$category->slug}?" . http_build_query([
            'price_from' => 'abc',
            'price_to' => 'def'
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertIsInt($data['total']);
    }

    /**
     * Тест: Большое количество параметров фильтрации не ломает запрос
     */
    public function test_ajax_filter_with_many_parameters(): void
    {
        $category = Category::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true
        ]);

        // Создаем много производителей
        $manufacturers = Manufacturer::factory()->count(50)->create(['is_active' => true]);
        
        $product = Product::factory()->create([
            'name' => 'Test Product',
            'manufacturer_id' => $manufacturers->first()->id,
            'is_active' => true
        ]);

        ProductCategory::create([
            'product_id' => $product->id, 
            'category_id' => $category->id
        ]);

        $url = "/catalog/{$category->slug}?" . http_build_query([
            'manufacturers' => $manufacturers->pluck('id')->take(20)->toArray(),
            'attributes' => [
                '1' => ['value1', 'value2', 'value3'],
                '2' => ['value4', 'value5'],
                '3' => ['value6']
            ],
            'price_from' => 100,
            'price_to' => 9999,
            'sort' => 'price_asc',
            'page' => 1
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'html',
            'hasMorePages', 
            'currentPage',
            'total'
        ]);
    }

    /**
     * Тест: Неактивные товары не попадают в результаты фильтрации
     */
    public function test_ajax_filter_excludes_inactive_products(): void
    {
        $category = Category::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true
        ]);

        $manufacturer = Manufacturer::factory()->create(['is_active' => true]);

        $activeProduct = Product::factory()->create([
            'name' => 'Active Product',
            'manufacturer_id' => $manufacturer->id,
            'is_active' => true
        ]);

        $inactiveProduct = Product::factory()->create([
            'name' => 'Inactive Product',
            'manufacturer_id' => $manufacturer->id,
            'is_active' => false
        ]);

        ProductCategory::create([
            'product_id' => $activeProduct->id,
            'category_id' => $category->id
        ]);

        ProductCategory::create([
            'product_id' => $inactiveProduct->id,
            'category_id' => $category->id
        ]);

        $url = "/catalog/{$category->slug}?" . http_build_query([
            'manufacturers' => [$manufacturer->id]
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        
        $data = $response->json();
        $html = $data['html'];
        
        $this->assertStringContainsString('Active Product', $html);
        $this->assertStringNotContainsString('Inactive Product', $html);
        $this->assertEquals(1, $data['total']);
    }

    /**
     * Тест: Товары из неактивных категорий не попадают в результаты
     */
    public function test_ajax_filter_excludes_products_from_inactive_categories(): void
    {
        $activeCategory = Category::factory()->create([
            'name' => 'Active Category',
            'slug' => 'active-category',
            'is_active' => true
        ]);

        $inactiveCategory = Category::factory()->create([
            'name' => 'Inactive Category', 
            'slug' => 'inactive-category',
            'is_active' => false
        ]);

        $manufacturer = Manufacturer::factory()->create(['is_active' => true]);

        $productInActive = Product::factory()->create([
            'name' => 'Product in Active',
            'manufacturer_id' => $manufacturer->id,
            'is_active' => true
        ]);

        $productInInactive = Product::factory()->create([
            'name' => 'Product in Inactive',
            'manufacturer_id' => $manufacturer->id,
            'is_active' => true
        ]);

        ProductCategory::create([
            'product_id' => $productInActive->id,
            'category_id' => $activeCategory->id
        ]);

        ProductCategory::create([
            'product_id' => $productInInactive->id,
            'category_id' => $inactiveCategory->id
        ]);

        // Запрос к активной категории
        $response = $this->get("/catalog/{$activeCategory->slug}", [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        
        $data = $response->json();
        $html = $data['html'];
        
        $this->assertStringContainsString('Product in Active', $html);
        $this->assertEquals(1, $data['total']);

        // Запрос к неактивной категории должен вернуть 404
        $response = $this->get("/catalog/{$inactiveCategory->slug}", [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(404);
    }

    /**
     * Тест: Очень большие номера страниц обрабатываются корректно
     */
    public function test_ajax_filter_with_large_page_numbers(): void
    {
        $category = Category::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category', 
            'is_active' => true
        ]);

        $product = Product::factory()->create([
            'name' => 'Test Product',
            'is_active' => true
        ]);

        ProductCategory::create([
            'product_id' => $product->id,
            'category_id' => $category->id
        ]);

        // Запрос на страницу 9999
        $url = "/catalog/{$category->slug}?" . http_build_query([
            'page' => 9999
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        
        $data = $response->json();
        $this->assertIsString($data['html']);
        $this->assertIsBool($data['hasMorePages']);
        $this->assertIsInt($data['currentPage']);
    }

    /**
     * Тест: Фильтрация по атрибутам с некорректными значениями
     */
    public function test_ajax_filter_with_invalid_attribute_values(): void
    {
        $category = Category::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true
        ]);

        $product = Product::factory()->create([
            'name' => 'Test Product',
            'is_active' => true
        ]);

        ProductCategory::create([
            'product_id' => $product->id,
            'category_id' => $category->id
        ]);

        // Создаем фильтр атрибутов
        $attributeGroup = ProductAttributeGroup::factory()->create([
            'category_id' => $category->id
        ]);

        $attributeFilter = ProductAttributeFilter::factory()->create([
            'category_id' => $category->id,
            'attribute_group_id' => $attributeGroup->id,
            'is_active' => true
        ]);

        $url = "/catalog/{$category->slug}?" . http_build_query([
            'attributes' => [
                $attributeFilter->id => ['nonexistent_value'],
                '99999' => ['some_value'], // несуществующий фильтр
                'invalid' => 'format' // неправильный формат
            ]
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        
        $data = $response->json();
        $this->assertIsString($data['html']);
        $this->assertIsInt($data['total']);
    }

    /**
     * Тест: Производительность при большом количестве фильтров
     */
    public function test_performance_with_complex_filtering(): void
    {
        $category = Category::factory()->create([
            'name' => 'Performance Category',
            'slug' => 'performance-category',
            'is_active' => true
        ]);

        // Создаем много товаров, производителей и атрибутов
        $manufacturers = Manufacturer::factory()->count(10)->create(['is_active' => true]);
        
        for ($i = 0; $i < 50; $i++) {
            $product = Product::factory()->create([
                'name' => "Product {$i}",
                'manufacturer_id' => $manufacturers->random()->id,
                'price' => random_int(100, 5000),
                'is_active' => true
            ]);

            ProductCategory::create([
                'product_id' => $product->id,
                'category_id' => $category->id
            ]);
        }

        $startTime = microtime(true);

        // Комплексный запрос с множественной фильтрацией
        $url = "/catalog/{$category->slug}?" . http_build_query([
            'manufacturers' => $manufacturers->take(5)->pluck('id')->toArray(),
            'price_from' => 500,
            'price_to' => 3000,
            'sort' => 'price_asc',
            'page' => 1
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $executionTime = microtime(true) - $startTime;

        $response->assertStatus(200);
        
        // Запрос не должен занимать больше 1.5 секунд
        $this->assertLessThan(1.5, $executionTime, 
            'Complex filter request took too long: ' . $executionTime . ' seconds'
        );
        
        $data = $response->json();
        $this->assertIsString($data['html']);
        $this->assertIsInt($data['total']);
    }
}
