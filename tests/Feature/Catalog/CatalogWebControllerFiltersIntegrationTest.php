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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CatalogWebControllerFiltersIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_catalog_index_includes_filters_in_response(): void
    {
        // Создаем производителей
        Manufacturer::factory()->create(['name' => 'Test Manufacturer', 'is_active' => true]);

        $response = $this->get('/catalog');

        $response->assertStatus(200);
        $response->assertViewHas('filters');
        
        $filters = $response->viewData('filters');
        $this->assertIsArray($filters);
        $this->assertNotEmpty($filters);

        // Проверяем наличие базовых фильтров
        $filterTypes = array_column($filters, 'type');
        $this->assertContains('sort', $filterTypes);
        $this->assertContains('all_filters', $filterTypes);
        $this->assertContains('manufacturer', $filterTypes);
        $this->assertContains('price', $filterTypes);
    }

    public function test_category_page_includes_filters_with_manufacturers(): void
    {
        // Создаем категорию
        $category = Category::factory()->create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true
        ]);

        // Создаем производителя и товар
        $manufacturer = Manufacturer::factory()->create([
            'name' => 'Apple',
            'is_active' => true
        ]);

        $product = Product::factory()->create([
            'name' => 'iPhone',
            'manufacturer_id' => $manufacturer->id,
            'is_active' => true
        ]);

        ProductCategory::create([
            'product_id' => $product->id,
            'category_id' => $category->id
        ]);

        $response = $this->get('/electronics');

        $response->assertStatus(200);
        $response->assertViewHas('filters');

        $filters = $response->viewData('filters');
        $manufacturerFilter = collect($filters)->firstWhere('type', 'manufacturer');

        $this->assertNotNull($manufacturerFilter);
        $this->assertEquals('Производитель', $manufacturerFilter['name']);
        $this->assertNotEmpty($manufacturerFilter['options']);
        $this->assertEquals('Apple', $manufacturerFilter['options'][0]['name']);
    }

    public function test_filters_show_selected_count_for_manufacturers(): void
    {
        // Создаем производителей
        $manufacturer1 = Manufacturer::factory()->create(['name' => 'Apple', 'is_active' => true]);
        $manufacturer2 = Manufacturer::factory()->create(['name' => 'Samsung', 'is_active' => true]);

        $response = $this->get('/catalog?manufacturers[]=' . $manufacturer1->id . '&manufacturers[]=' . $manufacturer2->id);

        $response->assertStatus(200);
        $response->assertViewHas('filters');

        $filters = $response->viewData('filters');
        $manufacturerFilter = collect($filters)->firstWhere('type', 'manufacturer');

        $this->assertNotNull($manufacturerFilter);
        $this->assertStringContainsString('(2)', $manufacturerFilter['name']);
        $this->assertTrue($manufacturerFilter['is_active']);
        $this->assertEquals(2, $manufacturerFilter['selected_count']);
    }

    public function test_filters_show_selected_count_for_attributes(): void
    {
        // Создаем группу атрибутов
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Color',
            'is_active' => true
        ]);

        // Создаем листовую категорию (без дочерних)
        $leafCategory = Category::factory()->create([
            'name' => 'Leaf Category',
            'slug' => 'leaf-category',
            'is_active' => true
        ]);

        // Создаем атрибут для фильтров
        $testAttribute = ProductAttribute::factory()->create([
            'group_id' => $group->id,
            'is_active' => true
        ]);
        
        // Создаем фильтры для листовой категории
        ProductAttributeFilter::factory()->create([
            'attribute_group_id' => $group->id,
            'category_id' => $leafCategory->id,
            'attribute_id' => $testAttribute->id,
            'name' => 'Red',
            'is_active' => true
        ]);
        
        ProductAttributeFilter::factory()->create([
            'attribute_group_id' => $group->id,
            'category_id' => $leafCategory->id,
            'attribute_id' => $testAttribute->id,
            'name' => 'Blue',
            'is_active' => true
        ]);

        // Тестируем на странице листовой категории
        $response = $this->get('/leaf-category?attributes[' . $group->id . '][]=1&attributes[' . $group->id . '][]=2');

        $response->assertStatus(200);
        $response->assertViewHas('filters');

        $filters = $response->viewData('filters');
        $attributeFilter = collect($filters)->firstWhere('type', 'attribute_group');

        $this->assertNotNull($attributeFilter);
        $this->assertStringContainsString('(2)', $attributeFilter['name']);
        $this->assertTrue($attributeFilter['is_active']);
        $this->assertEquals(2, $attributeFilter['selected_count']);
    }

    public function test_filters_exclude_configured_attribute_groups(): void
    {
        // Настраиваем исключения в конфиге
        config(['filters.excluded_attribute_groups.names' => ['Шапка', 'Метаданные']]);

        // Создаем группы - одну исключенную, одну обычную
        $includedGroup = ProductAttributeGroup::factory()->create([
            'name' => 'Color',
            'is_active' => true
        ]);

        $excludedGroup = ProductAttributeGroup::factory()->create([
            'name' => 'Шапка',
            'is_active' => true
        ]);

        // Создаем листовую категорию (без дочерних)
        $leafCategory = Category::factory()->create([
            'name' => 'Leaf Category',
            'slug' => 'leaf-category',
            'is_active' => true
        ]);

        $testAttribute1 = ProductAttribute::factory()->create([
            'group_id' => $includedGroup->id,
            'is_active' => true
        ]);
        $testAttribute2 = ProductAttribute::factory()->create([
            'group_id' => $excludedGroup->id,
            'is_active' => true
        ]);
        
        // Создаем фильтры для обеих групп в листовой категории
        ProductAttributeFilter::factory()->create([
            'attribute_group_id' => $includedGroup->id,
            'category_id' => $leafCategory->id,
            'attribute_id' => $testAttribute1->id,
            'is_active' => true
        ]);

        ProductAttributeFilter::factory()->create([
            'attribute_group_id' => $excludedGroup->id,
            'category_id' => $leafCategory->id,
            'attribute_id' => $testAttribute2->id,
            'is_active' => true
        ]);

        // Тестируем на листовой категории
        $response = $this->get('/leaf-category');

        $response->assertStatus(200);
        $filters = $response->viewData('filters');
        
        $attributeFilters = collect($filters)->where('type', 'attribute_group');
        $groupNames = $attributeFilters->pluck('name')->toArray();

        // Проверяем, что включенная группа есть, а исключенная - нет
        $this->assertContains('Color', $groupNames);
        $this->assertNotContains('Шапка', $groupNames);
    }

    public function test_category_siblings_filter_appears_when_category_has_parent(): void
    {
        // Создаем родительскую категорию
        $parentCategory = Category::factory()->create([
            'name' => 'Parent Category',
            'slug' => 'parent',
            'is_active' => true
        ]);

        // Создаем текущую категорию
        $currentCategory = Category::factory()->create([
            'name' => 'Current Category',
            'slug' => 'current',
            'parent_id' => $parentCategory->id,
            'is_active' => true
        ]);

        // Создаем категорию-сестру
        $siblingCategory = Category::factory()->create([
            'name' => 'Sibling Category',
            'slug' => 'sibling',
            'parent_id' => $parentCategory->id,
            'is_active' => true
        ]);

        $response = $this->get('/current');

        $response->assertStatus(200);
        $filters = $response->viewData('filters');
        
        $categoryFilter = collect($filters)->firstWhere('type', 'category');

        $this->assertNotNull($categoryFilter);
        $this->assertEquals('Current Category', $categoryFilter['name']);
        $this->assertNotEmpty($categoryFilter['options']);
        
        // Проверяем, что сестринская категория есть в опциях
        $siblingInOptions = collect($categoryFilter['options'])
            ->contains('name', 'Sibling Category');
        $this->assertTrue($siblingInOptions);
    }

    public function test_price_filter_is_disabled(): void
    {
        $response = $this->get('/catalog');

        $response->assertStatus(200);
        $filters = $response->viewData('filters');
        
        $priceFilter = collect($filters)->firstWhere('type', 'price');

        $this->assertNotNull($priceFilter);
        $this->assertEquals('Цена', $priceFilter['name']);
        $this->assertTrue($priceFilter['disabled']);
        $this->assertFalse($priceFilter['is_active']);
    }

    public function test_manufacturers_are_limited_by_category(): void
    {
        // Создаем категории
        $category1 = Category::factory()->create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true
        ]);

        $category2 = Category::factory()->create([
            'name' => 'Tools',
            'slug' => 'tools',
            'is_active' => true
        ]);

        // Создаем производителей
        $manufacturer1 = Manufacturer::factory()->create(['name' => 'Apple', 'is_active' => true]);
        $manufacturer2 = Manufacturer::factory()->create(['name' => 'DeWalt', 'is_active' => true]);

        // Создаем товары в разных категориях
        $product1 = Product::factory()->create([
            'manufacturer_id' => $manufacturer1->id,
            'is_active' => true
        ]);

        $product2 = Product::factory()->create([
            'manufacturer_id' => $manufacturer2->id,
            'is_active' => true
        ]);

        ProductCategory::create(['product_id' => $product1->id, 'category_id' => $category1->id]);
        ProductCategory::create(['product_id' => $product2->id, 'category_id' => $category2->id]);

        // Проверяем фильтры в категории Electronics
        $response = $this->get('/electronics');
        $filters = $response->viewData('filters');
        $manufacturerFilter = collect($filters)->firstWhere('type', 'manufacturer');

        if ($manufacturerFilter) {
            $manufacturerNames = collect($manufacturerFilter['options'])->pluck('name')->toArray();
            $this->assertContains('Apple', $manufacturerNames);
            $this->assertNotContains('DeWalt', $manufacturerNames);
        }
    }

    public function test_attribute_groups_are_limited_by_category(): void
    {
        // Создаем категории
        $category1 = Category::factory()->create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true
        ]);

        $category2 = Category::factory()->create([
            'name' => 'Tools',
            'slug' => 'tools',
            'is_active' => true
        ]);

        // Создаем группу атрибутов
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Color',
            'is_active' => true
        ]);

        // Создаем атрибут для фильтров
        $testAttribute = ProductAttribute::factory()->create([
            'group_id' => $group->id,
            'is_active' => true
        ]);
        
        // Создаем фильтры только для первой категории
        ProductAttributeFilter::factory()->create([
            'attribute_group_id' => $group->id,
            'category_id' => $category1->id,
            'attribute_id' => $testAttribute->id,
            'name' => 'Red',
            'is_active' => true
        ]);

        // Проверяем фильтры в первой категории
        $response1 = $this->get('/electronics');
        $filters1 = $response1->viewData('filters');
        $attributeFilter1 = collect($filters1)->firstWhere('type', 'attribute_group');
        $this->assertNotNull($attributeFilter1);

        // Проверяем фильтры во второй категории (не должно быть группы атрибутов)
        $response2 = $this->get('/tools');
        $filters2 = $response2->viewData('filters');
        $attributeFilter2 = collect($filters2)->firstWhere('type', 'attribute_group');
        $this->assertNull($attributeFilter2);
    }

    public function test_filter_data_structure_is_correct(): void
    {
        // Создаем минимальные данные
        Manufacturer::factory()->create(['name' => 'Test Manufacturer', 'is_active' => true]);

        $response = $this->get('/catalog?manufacturers[]=1');

        $response->assertStatus(200);
        $filters = $response->viewData('filters');

        $this->assertIsArray($filters);

        foreach ($filters as $filter) {
            // Проверяем обязательные поля
            $this->assertArrayHasKey('type', $filter);
            $this->assertArrayHasKey('name', $filter);
            $this->assertArrayHasKey('slug', $filter);
            $this->assertArrayHasKey('is_active', $filter);
            $this->assertArrayHasKey('options', $filter);

            // Проверяем типы
            $this->assertIsString($filter['type']);
            $this->assertIsString($filter['name']);
            $this->assertIsString($filter['slug']);
            $this->assertIsBool($filter['is_active']);
            $this->assertIsArray($filter['options']);

            // Для активных фильтров проверяем наличие счетчика
            if ($filter['is_active'] && in_array($filter['type'], ['manufacturer', 'attribute_group'])) {
                $this->assertArrayHasKey('selected_count', $filter);
                $this->assertIsInt($filter['selected_count']);
                $this->assertGreaterThan(0, $filter['selected_count']);
            }
        }
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
