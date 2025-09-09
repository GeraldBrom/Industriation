<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Catalog\Presentation\Controllers;

use App\Domain\Catalog\Application\Services\CategoryService;
use App\Domain\Catalog\Application\Services\CategoryCacheService;
use App\Domain\Catalog\Application\Services\ProductCacheService;
use App\Domain\Catalog\Presentation\Controllers\Web\CatalogWebController;
use App\Domain\Products\Application\Services\ProductService;
use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\ProductAttributeGroup;
use App\Models\ProductAttributeFilter;
use App\Models\ProductAttribute;
use Illuminate\Http\Request;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CatalogWebControllerFiltersTest extends TestCase
{
    use RefreshDatabase;

    private CatalogWebController $controller;
    private CategoryService $categoryService;
    private CategoryCacheService $categoryCacheService;
    private ProductCacheService $productCacheService;
    private ProductService $productService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->categoryService = Mockery::mock(CategoryService::class);
        $this->categoryCacheService = Mockery::mock(CategoryCacheService::class);
        $this->productCacheService = Mockery::mock(ProductCacheService::class);
        $this->productService = Mockery::mock(ProductService::class);

        $this->controller = new CatalogWebController(
            $this->categoryService,
            $this->productService,
            $this->categoryCacheService,
            $this->productCacheService
        );
    }

    public function test_parseSelectedFilters_returns_empty_array_when_no_request(): void
    {
        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('parseSelectedFilters');
        $method->setAccessible(true);

        $result = $method->invokeArgs($this->controller, [null]);

        $this->assertEquals([
            'manufacturers' => [],
            'attributes' => [],
            'categories' => [],
            'sort' => null,
            'price' => null
        ], $result);
    }

    public function test_parseSelectedFilters_parses_manufacturers_correctly(): void
    {
        $request = Request::create('/test', 'GET', [
            'manufacturers' => ['1', '2', '3']
        ]);

        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('parseSelectedFilters');
        $method->setAccessible(true);

        $result = $method->invokeArgs($this->controller, [$request]);

        $this->assertEquals(['1', '2', '3'], $result['manufacturers']);
        $this->assertEmpty($result['attributes']);
    }

    public function test_parseSelectedFilters_parses_attributes_correctly(): void
    {
        $request = Request::create('/test', 'GET', [
            'attributes' => [
                '5' => ['10', '20'],
                '7' => ['30', '40', '50']
            ]
        ]);

        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('parseSelectedFilters');
        $method->setAccessible(true);

        $result = $method->invokeArgs($this->controller, [$request]);

        $this->assertEquals([
            '5' => ['10', '20'],
            '7' => ['30', '40', '50']
        ], $result['attributes']);
    }

    public function test_parseSelectedFilters_parses_sort_and_price(): void
    {
        $request = Request::create('/test', 'GET', [
            'sort' => 'popularity',
            'price_from' => '100',
            'price_to' => '5000'
        ]);

        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('parseSelectedFilters');
        $method->setAccessible(true);

        $result = $method->invokeArgs($this->controller, [$request]);

        $this->assertEquals('popularity', $result['sort']);
        $this->assertEquals([
            'from' => '100',
            'to' => '5000'
        ], $result['price']);
    }

    public function test_parseSelectedFilters_filters_empty_values(): void
    {
        $request = Request::create('/test', 'GET', [
            'manufacturers' => ['1', '', '3'],
            'attributes' => [
                '5' => ['10', '', '20']
            ]
        ]);

        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('parseSelectedFilters');
        $method->setAccessible(true);

        $result = $method->invokeArgs($this->controller, [$request]);

        $this->assertEquals(['1', '3'], array_values($result['manufacturers']));
        $this->assertEquals(['10', '20'], array_values($result['attributes']['5']));
    }

    public function test_buildFiltersData_includes_basic_filters(): void
    {
        $request = Request::create('/test', 'GET');

        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('buildFiltersData');
        $method->setAccessible(true);

        $result = $method->invokeArgs($this->controller, [null, $request]);

        // Проверяем наличие базовых фильтров
        $filterTypes = array_column($result, 'type');
        
        $this->assertContains('sort', $filterTypes);
        $this->assertContains('all_filters', $filterTypes);
        $this->assertContains('price', $filterTypes);

        // Проверяем структуру фильтра сортировки
        $sortFilter = collect($result)->firstWhere('type', 'sort');
        $this->assertEquals('По популярности', $sortFilter['name']);
        $this->assertEquals('popularity', $sortFilter['slug']);
        $this->assertFalse($sortFilter['is_active']);

        // Проверяем что цена отключена
        $priceFilter = collect($result)->firstWhere('type', 'price');
        $this->assertTrue($priceFilter['disabled']);
    }

    public function test_getSiblingCategories_returns_correct_siblings(): void
    {
        // Создаем тестовые данные
        $parentCategory = Category::factory()->create(['name' => 'Parent']);
        $currentCategory = Category::factory()->create([
            'name' => 'Current',
            'parent_id' => $parentCategory->id
        ]);
        $siblingCategory1 = Category::factory()->create([
            'name' => 'Sibling 1',
            'slug' => 'sibling-1',
            'parent_id' => $parentCategory->id,
            'is_active' => true
        ]);
        $siblingCategory2 = Category::factory()->create([
            'name' => 'Sibling 2', 
            'slug' => 'sibling-2',
            'parent_id' => $parentCategory->id,
            'is_active' => true
        ]);

        // Создаем мок для категории с parent_id
        $categoryMock = Mockery::mock();
        $categoryMock->shouldReceive('getParentId')->andReturn($parentCategory->id);
        $categoryMock->shouldReceive('getId->getValue')->andReturn($currentCategory->id);

        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('getSiblingCategories');
        $method->setAccessible(true);

        $result = $method->invokeArgs($this->controller, [$categoryMock]);

        $this->assertCount(2, $result);
        
        // Проверяем, что обе сестринские категории присутствуют
        $names = array_column($result, 'name');
        $slugs = array_column($result, 'slug');
        
        $this->assertContains('Sibling 1', $names);
        $this->assertContains('Sibling 2', $names);
        $this->assertContains('sibling-1', $slugs);
        $this->assertContains('sibling-2', $slugs);
    }

    public function test_getManufacturers_returns_active_manufacturers(): void
    {
        // Создаем тестовых производителей
        $activeManufacturer = Manufacturer::factory()->create([
            'name' => 'Active Manufacturer',
            'slug' => 'active-manufacturer',
            'is_active' => true
        ]);

        $inactiveManufacturer = Manufacturer::factory()->create([
            'name' => 'Inactive Manufacturer',
            'is_active' => false
        ]);

        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('getManufacturers');
        $method->setAccessible(true);

        $result = $method->invokeArgs($this->controller, [null]);

        $this->assertCount(1, $result);
        $this->assertEquals('Active Manufacturer', $result[0]['name']);
        $this->assertEquals('active-manufacturer', $result[0]['slug']);
    }

    public function test_getAttributeGroups_excludes_configured_groups(): void
    {
        // Настраиваем конфиг для тестирования
        config(['filters.excluded_attribute_groups.names' => ['Шапка', 'SEO']]);

        // Создаем группы атрибутов
        $includedGroup = ProductAttributeGroup::factory()->create([
            'name' => 'Included Group',
            'is_active' => true
        ]);

        $excludedGroup = ProductAttributeGroup::factory()->create([
            'name' => 'Шапка',
            'is_active' => true
        ]);

        // Создаем категорию и атрибут для фильтров
        $testCategory = Category::factory()->create(['is_active' => true]);
        $testAttribute = ProductAttribute::factory()->create([
            'group_id' => $includedGroup->id,
            'is_active' => true
        ]);
        
        // Создаем фильтры для групп
        ProductAttributeFilter::factory()->create([
            'attribute_group_id' => $includedGroup->id,
            'category_id' => $testCategory->id,
            'attribute_id' => $testAttribute->id,
            'name' => 'Test Filter',
            'is_active' => true
        ]);

        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('getAttributeGroups');
        $method->setAccessible(true);

        $result = $method->invokeArgs($this->controller, [null]);

        // Проверяем, что исключенная группа не вернулась
        $groupNames = array_column($result, 'name');
        $this->assertContains('Included Group', $groupNames);
        $this->assertNotContains('Шапка', $groupNames);
    }

    public function test_buildFiltersData_counts_selected_manufacturers(): void
    {
        // Создаем производителей
        Manufacturer::factory()->create(['name' => 'Manufacturer 1', 'is_active' => true]);
        Manufacturer::factory()->create(['name' => 'Manufacturer 2', 'is_active' => true]);

        // Создаем запрос с выбранными производителями
        $request = Request::create('/test', 'GET', [
            'manufacturers' => ['1', '2']
        ]);

        $reflection = new \ReflectionClass($this->controller);
        $method = $reflection->getMethod('buildFiltersData');
        $method->setAccessible(true);

        $result = $method->invokeArgs($this->controller, [null, $request]);

        // Находим фильтр производителей
        $manufacturerFilter = collect($result)->firstWhere('type', 'manufacturer');

        $this->assertNotNull($manufacturerFilter);
        $this->assertStringContainsString('(2)', $manufacturerFilter['name']);
        $this->assertTrue($manufacturerFilter['is_active']);
        $this->assertEquals(2, $manufacturerFilter['selected_count']);
    }

    public function test_buildFiltersData_counts_selected_attributes(): void
    {
        // Создаем группу атрибутов
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Test Group',
            'is_active' => true
        ]);

        // Создаем категорию и атрибут для фильтров  
        $testCategory = Category::factory()->create(['is_active' => true]);
        $testAttribute = ProductAttribute::factory()->create([
            'group_id' => $group->id,
            'is_active' => true
        ]);
        
        // Создаем фильтры для группы
        ProductAttributeFilter::factory()->create([
            'attribute_group_id' => $group->id,
            'category_id' => $testCategory->id,
            'attribute_id' => $testAttribute->id,
            'is_active' => true
        ]);

        // Создаем мок для категории (листовой категории без дочерних)
        $categoryMock = Mockery::mock();
        $categoryMock->shouldReceive('getId->getValue')->andReturn($testCategory->id);
        $categoryMock->shouldReceive('getName')->andReturn('Test Category');
        $categoryMock->shouldReceive('hasParent')->andReturn(false);
        
        // Создаем новые mocks для этого теста
        $categoryService = Mockery::mock(CategoryService::class);
        $categoryService->shouldReceive('getChildCategories')
            ->with($testCategory->id)
            ->andReturn([]);

        $categoryCacheService = Mockery::mock(CategoryCacheService::class);
        $categoryCacheService->shouldReceive('getChildCategoriesIds')
            ->with($testCategory->id)
            ->andReturn([]);

        // Пересоздаем контроллер с новыми mocks
        $controller = new CatalogWebController(
            $categoryService,
            $this->productService,
            $categoryCacheService,
            $this->productCacheService
        );

        // Создаем запрос с выбранными атрибутами
        $request = Request::create('/test', 'GET', [
            'attributes' => [
                $group->id => ['10', '20', '30']
            ]
        ]);

        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('buildFiltersData');
        $method->setAccessible(true);

        $result = $method->invokeArgs($controller, [$categoryMock, $request]);

        // Находим фильтр группы атрибутов
        $attributeFilter = collect($result)->firstWhere('type', 'attribute_group');

        $this->assertNotNull($attributeFilter);
        $this->assertStringContainsString('(3)', $attributeFilter['name']);
        $this->assertTrue($attributeFilter['is_active']);
        $this->assertEquals(3, $attributeFilter['selected_count']);
    }

    public function test_buildFiltersData_handles_category_siblings(): void
    {
        // Создаем категории
        $parentCategory = Category::factory()->create(['name' => 'Parent']);
        $currentCategory = Category::factory()->create([
            'name' => 'Current',
            'parent_id' => $parentCategory->id
        ]);
        $siblingCategory = Category::factory()->create([
            'name' => 'Sibling',
            'parent_id' => $parentCategory->id,
            'is_active' => true
        ]);

        // Создаем мок для категории
        $categoryMock = Mockery::mock();
        $categoryMock->shouldReceive('getParentId')->andReturn($parentCategory->id);
        $categoryMock->shouldReceive('getId->getValue')->andReturn($currentCategory->id);
        $categoryMock->shouldReceive('getName')->andReturn('Current');
        $categoryMock->shouldReceive('hasParent')->andReturn(true);
        
        // Создаем новые mocks для этого теста
        $categoryService = Mockery::mock(CategoryService::class);
        $categoryService->shouldReceive('getChildCategories')
            ->with($currentCategory->id)
            ->andReturn([]);
        
        $categoryCacheService = Mockery::mock(CategoryCacheService::class);
        $categoryCacheService->shouldReceive('getChildCategoriesIds')
            ->with($currentCategory->id)
            ->andReturn([]);

        // Пересоздаем контроллер с новыми mocks
        $controller = new CatalogWebController(
            $categoryService,
            $this->productService,
            $categoryCacheService,
            $this->productCacheService
        );

        $request = Request::create('/test', 'GET');

        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('buildFiltersData');
        $method->setAccessible(true);

        $result = $method->invokeArgs($controller, [$categoryMock, $request]);

        // Проверяем наличие фильтра категорий
        $categoryFilter = collect($result)->firstWhere('type', 'category');
        
        $this->assertNotNull($categoryFilter);
        $this->assertEquals('Current', $categoryFilter['name']);
        $this->assertNotEmpty($categoryFilter['options']);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
