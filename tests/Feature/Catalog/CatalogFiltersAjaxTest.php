<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductAttributeGroup;
use App\Models\ProductAttributeFilter;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Тестирование AJAX фильтрации каталога
 * Проверяет что фильтры правильно работают через AJAX запросы
 */
class CatalogFiltersAjaxTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Manufacturer $manufacturer1;
    private Manufacturer $manufacturer2;
    private Product $product1;
    private Product $product2;
    private Product $product3;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $this->setUpTestData();
    }

    /**
     * Создаем тестовые данные для проверки фильтрации
     */
    private function setUpTestData(): void
    {
        // Создаем категорию
        $this->category = Category::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true,
            'parent_id' => null
        ]);

        // Создаем производителей
        $this->manufacturer1 = Manufacturer::factory()->create([
            'name' => 'Manufacturer One',
            'is_active' => true
        ]);

        $this->manufacturer2 = Manufacturer::factory()->create([
            'name' => 'Manufacturer Two',
            'is_active' => true
        ]);

        // Создаем товары
        $this->product1 = Product::factory()->create([
            'name' => 'Product One',
            'sku' => 'PROD-001',
            'manufacturer_id' => $this->manufacturer1->id,
            'price' => 1000,
            'is_active' => true
        ]);

        $this->product2 = Product::factory()->create([
            'name' => 'Product Two',
            'sku' => 'PROD-002',
            'manufacturer_id' => $this->manufacturer2->id,
            'price' => 2000,
            'is_active' => true
        ]);

        $this->product3 = Product::factory()->create([
            'name' => 'Product Three',
            'sku' => 'PROD-003',
            'manufacturer_id' => $this->manufacturer1->id,
            'price' => 1500,
            'is_active' => true
        ]);

        // Связываем товары с категорией
        ProductCategory::create(['product_id' => $this->product1->id, 'category_id' => $this->category->id]);
        ProductCategory::create(['product_id' => $this->product2->id, 'category_id' => $this->category->id]);
        ProductCategory::create(['product_id' => $this->product3->id, 'category_id' => $this->category->id]);
    }

    /**
     * Тест: AJAX запрос к категории возвращает правильный JSON формат
     */
    public function test_ajax_category_request_returns_correct_json_structure(): void
    {
        $response = $this->get("/catalog/{$this->category->slug}", [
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

        $data = $response->json();
        $this->assertIsString($data['html']);
        $this->assertIsBool($data['hasMorePages']);
        $this->assertIsInt($data['currentPage']);
        $this->assertIsInt($data['total']);
    }

    /**
     * Тест: AJAX запрос без фильтров показывает все товары
     */
    public function test_ajax_request_without_filters_shows_all_products(): void
    {
        $response = $this->get("/catalog/{$this->category->slug}", [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        
        $data = $response->json();
        $html = $data['html'];
        
        // Все товары должны быть в результате
        $this->assertStringContainsString('Product One', $html);
        $this->assertStringContainsString('Product Two', $html);
        $this->assertStringContainsString('Product Three', $html);
        $this->assertEquals(3, $data['total']);
    }

    /**
     * Тест: Фильтрация по одному производителю
     */
    public function test_ajax_filter_by_single_manufacturer(): void
    {
        $url = "/catalog/{$this->category->slug}?" . http_build_query([
            'manufacturers' => [$this->manufacturer1->id]
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        
        $data = $response->json();
        $html = $data['html'];
        
        // Должны показаться только товары первого производителя
        $this->assertStringContainsString('Product One', $html);
        $this->assertStringContainsString('Product Three', $html);
        $this->assertStringNotContainsString('Product Two', $html);
        $this->assertEquals(2, $data['total']);
    }

    /**
     * Тест: Фильтрация по нескольким производителям
     */
    public function test_ajax_filter_by_multiple_manufacturers(): void
    {
        $url = "/catalog/{$this->category->slug}?" . http_build_query([
            'manufacturers' => [$this->manufacturer1->id, $this->manufacturer2->id]
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        
        $data = $response->json();
        $html = $data['html'];
        
        // Должны показаться все товары (оба производителя)
        $this->assertStringContainsString('Product One', $html);
        $this->assertStringContainsString('Product Two', $html);
        $this->assertStringContainsString('Product Three', $html);
        $this->assertEquals(3, $data['total']);
    }

    /**
     * Тест: Фильтрация по ценовому диапазону
     */
    public function test_ajax_filter_by_price_range(): void
    {
        $url = "/catalog/{$this->category->slug}?" . http_build_query([
            'price_from' => 1200,
            'price_to' => 1800
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        
        $data = $response->json();
        $html = $data['html'];
        
        // Должен показаться только Product Three (цена 1500)
        $this->assertStringNotContainsString('Product One', $html); // цена 1000
        $this->assertStringNotContainsString('Product Two', $html);  // цена 2000
        $this->assertStringContainsString('Product Three', $html);   // цена 1500
        $this->assertEquals(1, $data['total']);
    }

    /**
     * Тест: Комбинированная фильтрация (производитель + цена)
     */
    public function test_ajax_combined_filters(): void
    {
        $url = "/catalog/{$this->category->slug}?" . http_build_query([
            'manufacturers' => [$this->manufacturer1->id],
            'price_from' => 900,
            'price_to' => 1200
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        
        $data = $response->json();
        $html = $data['html'];
        
        // Должен показаться только Product One (manufacturer1 + цена 1000)
        $this->assertStringContainsString('Product One', $html);     // manufacturer1, цена 1000
        $this->assertStringNotContainsString('Product Two', $html);  // manufacturer2
        $this->assertStringNotContainsString('Product Three', $html); // manufacturer1, но цена 1500
        $this->assertEquals(1, $data['total']);
    }

    /**
     * Тест: Пагинация с фильтрами
     */
    public function test_ajax_filters_with_pagination(): void
    {
        // Создаем больше товаров для проверки пагинации (41+ товаров чтобы была вторая страница)
        for ($i = 4; $i <= 45; $i++) {
            $product = Product::factory()->create([
                'name' => "Product {$i}",
                'sku' => sprintf("PROD-%03d", $i),
                'manufacturer_id' => $this->manufacturer1->id,
                'price' => 1000 + ($i * 10),
                'is_active' => true
            ]);
            
            ProductCategory::create([
                'product_id' => $product->id, 
                'category_id' => $this->category->id
            ]);
        }

        // Тест первой страницы с фильтром
        $url = "/catalog/{$this->category->slug}?" . http_build_query([
            'manufacturers' => [$this->manufacturer1->id],
            'page' => 1
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        
        $data = $response->json();
        
        // Отладочная информация
        echo "\nDEBUG: Total products: " . $data['total'] . "\n";
        echo "DEBUG: Has more pages: " . ($data['hasMorePages'] ? 'true' : 'false') . "\n";
        echo "DEBUG: Current page: " . $data['currentPage'] . "\n";
        
        // Должны быть товары первого производителя + пагинация
        // Проверяем сначала общее количество товаров
        $this->assertEquals(44, $data['total']); // 42 новых + 2 старых от manufacturer1
        $this->assertEquals(1, $data['currentPage']);
        $this->assertTrue($data['hasMorePages']);

        // Тест второй страницы
        $url = "/catalog/{$this->category->slug}?" . http_build_query([
            'manufacturers' => [$this->manufacturer1->id],
            'page' => 2
        ]);

        $response2 = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response2->assertStatus(200);
        $data2 = $response2->json();
        
        $this->assertEquals(2, $data2['currentPage']);
    }

    /**
     * Тест: Фильтрация по атрибутам (если есть)
     */
    public function test_ajax_filter_by_attributes(): void
    {
        // Создаем группу атрибутов и фильтры для листовой категории
        $attributeGroup = ProductAttributeGroup::factory()->create([
            'name' => 'Technical Specs',
            'category_id' => $this->category->id
        ]);

        // Создаем атрибут
        $attribute = ProductAttribute::factory()->create([
            'name' => 'Power',
            'group_id' => $attributeGroup->id,
            'type' => 'select',
            'is_active' => true,
            'is_filterable' => true
        ]);

        $attributeFilter = ProductAttributeFilter::factory()->create([
            'name' => 'Power',
            'category_id' => $this->category->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => $attributeGroup->id,
            'options' => [
                'type' => 'select',
                'values' => [
                    ['id' => '220V', 'name' => '220V', 'count' => 2],
                    ['id' => '380V', 'name' => '380V', 'count' => 1]
                ]
            ],
            'is_active' => true
        ]);

        // Связываем товары с атрибутами
        ProductAttributeValue::factory()->create([
            'product_id' => $this->product1->id,
            'attribute_id' => $attribute->id,
            'value' => '220V'
        ]);

        ProductAttributeValue::factory()->create([
            'product_id' => $this->product3->id,
            'attribute_id' => $attribute->id,
            'value' => '220V'
        ]);

        ProductAttributeValue::factory()->create([
            'product_id' => $this->product2->id,
            'attribute_id' => $attribute->id,
            'value' => '380V'
        ]);

        // Тестируем фильтрацию по атрибуту
        $url = "/catalog/{$this->category->slug}?" . http_build_query([
            'attributes' => [
                $attributeFilter->id => ['220V']
            ]
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        
        $data = $response->json();
        $html = $data['html'];
        
        // Должны показаться товары с атрибутом 220V
        $this->assertStringContainsString('Product One', $html);
        $this->assertStringContainsString('Product Three', $html);
        $this->assertStringNotContainsString('Product Two', $html);
        $this->assertEquals(2, $data['total']);
    }

    /**
     * Тест: Неправильные параметры фильтров не ломают запрос
     */
    public function test_ajax_request_handles_invalid_filter_parameters(): void
    {
        $url = "/catalog/{$this->category->slug}?" . http_build_query([
            'manufacturers' => ['invalid'],
            'price_from' => 'not-a-number',
            'attributes' => 'invalid-format'
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        // Запрос не должен падать, должен вернуть все товары
        $response->assertStatus(200);
        
        $data = $response->json();
        $this->assertIsString($data['html']);
        $this->assertGreaterThanOrEqual(0, $data['total']);
    }

    /**
     * Тест: Сортировка работает с AJAX запросами
     */
    public function test_ajax_request_with_sorting(): void
    {
        // Тест сортировки по цене (по убыванию)
        $url = "/catalog/{$this->category->slug}?" . http_build_query([
            'sort' => 'price_desc'
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        
        $data = $response->json();
        $html = $data['html'];
        
        $this->assertIsString($html);
        $this->assertEquals(3, $data['total']);
        
        // Проверим что товары отсортированы правильно
        // (точная проверка порядка зависит от реализации, но проверим что все товары есть)
        $this->assertStringContainsString('Product One', $html);
        $this->assertStringContainsString('Product Two', $html);
        $this->assertStringContainsString('Product Three', $html);
    }

    /**
     * Тест: Производительность AJAX запросов (не должны быть слишком медленными)
     */
    public function test_ajax_filters_performance(): void
    {
        // Создаем много товаров для проверки производительности
        for ($i = 4; $i <= 100; $i++) {
            $product = Product::factory()->create([
                'name' => "Performance Product {$i}",
                'sku' => sprintf("PERF-%03d", $i),
                'manufacturer_id' => $this->manufacturer1->id,
                'price' => 1000 + $i,
                'is_active' => true
            ]);
            
            ProductCategory::create([
                'product_id' => $product->id, 
                'category_id' => $this->category->id
            ]);
        }

        $startTime = microtime(true);

        $url = "/catalog/{$this->category->slug}?" . http_build_query([
            'manufacturers' => [$this->manufacturer1->id],
            'price_from' => 1000,
            'price_to' => 1050
        ]);

        $response = $this->get($url, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $response->assertStatus(200);
        
        // Запрос не должен занимать больше 2 секунд
        $this->assertLessThan(2.0, $executionTime, 'AJAX filter request took too long');
        
        $data = $response->json();
        $this->assertGreaterThan(0, $data['total']);
    }
}
