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
 * Тестирование отображения фильтров при пустых результатах
 * Проверяет что фильтры показываются даже когда товары не найдены
 */
class CatalogFiltersEmptyStateTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Manufacturer $manufacturer;
    private ProductAttributeGroup $attributeGroup;
    private ProductAttribute $attribute;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $this->setUpTestData();
    }

    /**
     * Создаем тестовые данные
     */
    private function setUpTestData(): void
    {
        // Создаем листовую категорию
        $this->category = Category::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true,
            'parent_id' => null
        ]);

        // Создаем производителя
        $this->manufacturer = Manufacturer::factory()->create([
            'name' => 'Test Manufacturer',
            'is_active' => true
        ]);

        // Создаем товар с данным производителем в категории
        $product = Product::factory()->create([
            'name' => 'Test Product',
            'manufacturer_id' => $this->manufacturer->id,
            'is_active' => true
        ]);

        ProductCategory::create([
            'product_id' => $product->id,
            'category_id' => $this->category->id
        ]);

        // Создаем группу атрибутов
        $this->attributeGroup = ProductAttributeGroup::factory()->create([
            'name' => 'Technical Specs',
            'is_active' => true
        ]);

        // Создаем атрибут в группе
        $this->attribute = ProductAttribute::factory()->create([
            'name' => 'Power',
            'group_id' => $this->attributeGroup->id,
            'type' => 'select',
            'is_active' => true,
            'is_filterable' => true
        ]);

        // Создаем значение атрибута для товара
        ProductAttributeValue::factory()->create([
            'product_id' => $product->id,
            'attribute_id' => $this->attribute->id,
            'value' => '100W'
        ]);
    }

    /**
     * Тест: Фильтры отображаются при пустом результате поиска
     */
    public function test_filters_display_when_no_products_found_due_to_filters(): void
    {
        // Применяем фильтр по несуществующему производителю
        // Это должно дать пустой результат, но фильтры должны остаться
        $url = "/catalog/{$this->category->slug}?" . http_build_query([
            'manufacturers' => [99999] // Несуществующий ID
        ]);

        $response = $this->get($url);

        $response->assertStatus(200);
        $response->assertViewHas('filters');
        
        $filters = $response->viewData('filters');
        $this->assertIsArray($filters);
        $this->assertNotEmpty($filters);

        // Проверяем, что базовые фильтры присутствуют
        $filterTypes = array_column($filters, 'type');
        $this->assertContains('sort', $filterTypes);
        $this->assertContains('all_filters', $filterTypes);
        $this->assertContains('manufacturer', $filterTypes);

        // Проверяем, что производители показываются (включая тот, что есть в категории)
        $manufacturerFilter = collect($filters)->firstWhere('type', 'manufacturer');
        $this->assertNotNull($manufacturerFilter);
        $this->assertNotEmpty($manufacturerFilter['options']);
        
        // Наш производитель должен быть в списке
        $manufacturerNames = array_column($manufacturerFilter['options'], 'name');
        $this->assertContains('Test Manufacturer', $manufacturerNames);

        // Проверяем, что в HTML есть текст о том, что товары не найдены
        $response->assertSee('Товары с такими фильтрами не найдены');
        $response->assertSee('Очистить фильтры');
    }

    /**
     * Тест: Группы атрибутов отображаются при пустом результате
     */
    public function test_attribute_groups_display_when_no_products_found(): void
    {
        // Создаем фильтр для группы атрибутов в этой категории
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_group_id' => $this->attributeGroup->id,
            'attribute_id' => $this->attribute->id,
            'name' => 'Power',
            'slug' => 'power',
            'type' => 'select',
            'is_active' => true,
            'options' => [
                'values' => [
                    ['name' => '100W', 'count' => 1],
                    ['name' => '200W', 'count' => 0]
                ]
            ]
        ]);

        // Применяем фильтр, который даст пустой результат
        $url = "/catalog/{$this->category->slug}?" . http_build_query([
            'attributes' => [
                $this->attribute->id => ['500W'] // Значения, которого нет
            ]
        ]);

        $response = $this->get($url);

        $response->assertStatus(200);
        $response->assertViewHas('filters');
        
        $filters = $response->viewData('filters');
        
        // Проверяем наличие группы атрибутов в фильтрах
        $attributeGroupFilters = collect($filters)->where('type', 'attribute_group');
        $this->assertNotEmpty($attributeGroupFilters);

        // Находим нашу группу
        $techSpecsFilter = $attributeGroupFilters->firstWhere('attribute_group_id', $this->attributeGroup->id);
        $this->assertNotNull($techSpecsFilter);
        $this->assertEquals('Technical Specs', $techSpecsFilter['name']);

        // Проверяем, что атрибуты присутствуют в группе
        $this->assertNotEmpty($techSpecsFilter['attributes']);
        $powerAttribute = collect($techSpecsFilter['attributes'])->firstWhere('attribute_id', $this->attribute->id);
        $this->assertNotNull($powerAttribute);
        $this->assertEquals('Power', $powerAttribute['attribute_name']);

        // Проверяем HTML
        $response->assertSee('Товары с такими фильтрами не найдены');
        $response->assertSee('Technical Specs');
    }

    /**
     * Тест: Фильтры отображаются в полностью пустой категории
     */
    public function test_filters_display_in_empty_category(): void
    {
        // Создаем пустую категорию без товаров
        $emptyCategory = Category::factory()->create([
            'name' => 'Empty Category',
            'slug' => 'empty-category',
            'is_active' => true,
            'parent_id' => null
        ]);

        $response = $this->get("/catalog/{$emptyCategory->slug}");

        $response->assertStatus(200);
        $response->assertViewHas('filters');
        
        $filters = $response->viewData('filters');
        $this->assertIsArray($filters);
        $this->assertNotEmpty($filters);

        // Базовые фильтры должны быть всегда
        $filterTypes = array_column($filters, 'type');
        $this->assertContains('sort', $filterTypes);
        $this->assertContains('all_filters', $filterTypes);
        $this->assertContains('price', $filterTypes);

        // Производители и атрибуты могут отсутствовать, если нет данных
        // но фильтры должны присутствовать в структуре
    }

    /**
     * Тест: AJAX запрос возвращает пустой HTML но не ломается
     */
    public function test_ajax_request_with_empty_result_returns_proper_response(): void
    {
        // Применяем фильтр, который даст пустой результат
        $url = "/catalog/{$this->category->slug}?" . http_build_query([
            'manufacturers' => [99999]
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

        $data = $response->json();
        $this->assertEquals(0, $data['total']);
        $this->assertFalse($data['hasMorePages']);
        $this->assertEquals(1, $data['currentPage']);
        
        // HTML должен содержать сообщение о пустом состоянии
        $this->assertStringContainsString('Товары с такими фильтрами не найдены', $data['html']);
    }

    /**
     * Тест: Кнопка "Очистить фильтры" работает корректно
     */
    public function test_clear_filters_button_functionality(): void
    {
        // Применяем фильтры
        $urlWithFilters = "/catalog/{$this->category->slug}?" . http_build_query([
            'manufacturers' => [99999]
        ]);

        $response = $this->get($urlWithFilters);

        // Проверяем, что есть кнопка очистки фильтров
        $response->assertSee('Очистить фильтры');
        
        // Проверяем, что onclick ведёт на чистый URL категории  
        $cleanUrl = "/catalog/{$this->category->slug}";
        $response->assertSee("window.location.href = window.location.pathname");
    }
}
