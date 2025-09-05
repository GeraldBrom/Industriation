<?php

namespace Tests\Unit\Domain\Products\Domain\Services;

use App\Domain\Products\Domain\Services\FilterGroupingService;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeFilter;
use App\Models\ProductAttributeGroup;
use App\Models\ProductAttributeValue;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilterGroupingServiceTest extends TestCase
{
    use RefreshDatabase;

    private FilterGroupingService $service;
    private Category $category;
    private Product $product1;
    private Product $product2;
    private ProductAttributeGroup $group1;
    private ProductAttributeGroup $group2;
    private ProductAttribute $attributeWithGroup;
    private ProductAttribute $attributeWithoutGroup;
    private ProductAttributeFilter $filterWithGroup;
    private ProductAttributeFilter $filterWithoutGroup;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->service = new FilterGroupingService();
        $this->createTestData();
    }

    private function createTestData(): void
    {
        $this->category = Category::factory()->create(['name' => 'Тестовая категория']);
        
        $this->product1 = Product::factory()->create(['name' => 'Продукт 1']);
        $this->product2 = Product::factory()->create(['name' => 'Продукт 2']);
        
        // Создаем группы атрибутов
        $this->group1 = ProductAttributeGroup::factory()->create([
            'name' => 'Основные характеристики',
            'order_index' => 1,
            'is_active' => true
        ]);
        
        $this->group2 = ProductAttributeGroup::factory()->create([
            'name' => 'Дополнительные параметры',
            'order_index' => 2,
            'is_active' => true
        ]);
        
        // Создаем атрибуты
        $this->attributeWithGroup = ProductAttribute::factory()->create([
            'name' => 'Мощность',
            'group_id' => $this->group1->id
        ]);
        
        $this->attributeWithoutGroup = ProductAttribute::factory()->create([
            'name' => 'Размер',
            'group_id' => null
        ]);
        
        // Привязываем продукты к категории
        ProductCategory::factory()->create([
            'product_id' => $this->product1->id,
            'category_id' => $this->category->id
        ]);
        ProductCategory::factory()->create([
            'product_id' => $this->product2->id,
            'category_id' => $this->category->id
        ]);

        // Создаем значения атрибутов
        ProductAttributeValue::factory()->create([
            'attribute_id' => $this->attributeWithGroup->id,
            'product_id' => $this->product1->id,
            'value' => '100 Вт'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $this->attributeWithoutGroup->id,
            'product_id' => $this->product2->id,
            'value' => 'Большой'
        ]);

        // Создаем фильтры
        $this->filterWithGroup = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithGroup->id,
            'attribute_group_id' => $this->group1->id,
            'name' => 'Мощность',
            'is_active' => true,
            'priority' => 10
        ]);

        $this->filterWithoutGroup = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithoutGroup->id,
            'attribute_group_id' => null,
            'name' => 'Размер',
            'is_active' => true,
            'priority' => 5
        ]);
    }

    public function test_gets_grouped_filters_for_category()
    {
        $result = $this->service->getGroupedFiltersForCategory($this->category->id);
        
        $this->assertArrayHasKey('grouped', $result);
        $this->assertArrayHasKey('ungrouped', $result);
        
        // Проверяем структуру сгруппированных фильтров
        $this->assertCount(1, $result['grouped']);
        $this->assertArrayHasKey($this->group1->id, $result['grouped']);
        
        $groupData = $result['grouped'][$this->group1->id];
        $this->assertEquals($this->group1->id, $groupData['group']['id']);
        $this->assertEquals($this->group1->name, $groupData['group']['name']);
        $this->assertCount(1, $groupData['filters']);
        $this->assertEquals($this->filterWithGroup->id, $groupData['filters'][0]->id);
        
        // Проверяем несгруппированные фильтры
        $this->assertCount(1, $result['ungrouped']);
        $this->assertEquals($this->filterWithoutGroup->id, $result['ungrouped'][0]->id);
    }

    public function test_gets_empty_result_for_category_without_filters()
    {
        $emptyCategory = Category::factory()->create(['name' => 'Пустая категория']);
        
        $result = $this->service->getGroupedFiltersForCategory($emptyCategory->id);
        
        $this->assertEquals(['grouped' => [], 'ungrouped' => []], $result);
    }

    public function test_filters_inactive_filters()
    {
        // Деактивируем фильтр
        $this->filterWithGroup->update(['is_active' => false]);
        
        $result = $this->service->getGroupedFiltersForCategory($this->category->id);
        
        // Сгруппированные фильтры должны быть пустыми
        $this->assertCount(0, $result['grouped']);
        // Но несгруппированный остается
        $this->assertCount(1, $result['ungrouped']);
    }

    public function test_gets_group_statistics_for_category()
    {
        $statistics = $this->service->getGroupStatisticsForCategory($this->category->id);
        
        $this->assertEquals(1, $statistics->count());
        
        $groupStat = $statistics->first();
        $this->assertEquals($this->group1->id, $groupStat->id);
        $this->assertEquals($this->group1->name, $groupStat->name);
        $this->assertEquals(1, $groupStat->filters_count);
    }

    public function test_updates_filter_grouping()
    {
        // Создаем фильтр без группы, но с атрибутом, у которого есть группа
        $filterWithoutGroupSet = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithGroup->id,
            'attribute_group_id' => null, // Не указана группа
            'name' => 'Мощность 2',
            'is_active' => true
        ]);

        $updatedCount = $this->service->updateFilterGrouping($this->category->id);
        
        $this->assertEquals(1, $updatedCount);
        
        // Проверяем, что группа была установлена
        $filterWithoutGroupSet->refresh();
        $this->assertEquals($this->group1->id, $filterWithoutGroupSet->attribute_group_id);
    }

    public function test_creates_group_if_not_exists()
    {
        $newGroupName = 'Новая группа';
        
        $this->assertDatabaseMissing('product_attribute_groups', [
            'name' => $newGroupName,
            'category_id' => $this->category->id
        ]);

        $group = $this->service->createGroupIfNotExists($newGroupName, $this->category->id);
        
        $this->assertDatabaseHas('product_attribute_groups', [
            'name' => $newGroupName,
            'category_id' => $this->category->id
        ]);
        
        $this->assertEquals($newGroupName, $group->name);
        $this->assertEquals($this->category->id, $group->category_id);
        $this->assertTrue($group->is_active);
        $this->assertEquals(999, $group->order_index); // Default order
    }

    public function test_does_not_create_duplicate_group()
    {
        $existingGroupName = $this->group1->name;
        $existingCategoryId = $this->category->id;
        
        // Создаем группу с теми же параметрами, что уже существует
        $group1 = $this->service->createGroupIfNotExists($existingGroupName, $existingCategoryId);
        $group2 = $this->service->createGroupIfNotExists($existingGroupName, $existingCategoryId);
        
        // Должны получить тот же объект
        $this->assertEquals($group1->id, $group2->id);
        
        // В БД должна быть только одна запись
        $this->assertEquals(1, ProductAttributeGroup::where([
            'name' => $existingGroupName,
            'category_id' => $existingCategoryId
        ])->count());
    }

    public function test_moves_filter_to_group()
    {
        $this->assertTrue($this->service->moveFilterToGroup($this->filterWithoutGroup->id, $this->group2->id));
        
        $this->filterWithoutGroup->refresh();
        $this->assertEquals($this->group2->id, $this->filterWithoutGroup->attribute_group_id);
    }

    public function test_moves_filter_to_null_group()
    {
        $this->assertTrue($this->service->moveFilterToGroup($this->filterWithGroup->id, null));
        
        $this->filterWithGroup->refresh();
        $this->assertNull($this->filterWithGroup->attribute_group_id);
    }

    public function test_returns_false_when_moving_nonexistent_filter()
    {
        $this->assertFalse($this->service->moveFilterToGroup(9999, $this->group1->id));
    }

    public function test_gets_filter_group_priority()
    {
        $priority = $this->service->getFilterGroupPriority($this->filterWithGroup->id);
        $this->assertEquals($this->group1->order_index, $priority);
        
        $priorityForUngrouped = $this->service->getFilterGroupPriority($this->filterWithoutGroup->id);
        $this->assertNull($priorityForUngrouped);
        
        $priorityForNonexistent = $this->service->getFilterGroupPriority(9999);
        $this->assertNull($priorityForNonexistent);
    }

    public function test_syncs_filters_with_attribute_groups()
    {
        // Создаем новый атрибут с группой
        $newAttribute = ProductAttribute::factory()->create([
            'name' => 'Вес',
            'group_id' => $this->group2->id
        ]);
        
        // Создаем фильтр без группы для этого атрибута
        $filterWithoutGroup = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $newAttribute->id,
            'attribute_group_id' => null,
            'name' => 'Вес',
            'is_active' => true
        ]);

        $stats = $this->service->syncFiltersWithAttributeGroups();
        
        $this->assertEquals(1, $stats['updated']);
        $this->assertEquals(0, $stats['created_groups']);
        $this->assertEquals(0, $stats['errors']);
        
        // Проверяем, что группа была установлена
        $filterWithoutGroup->refresh();
        $this->assertEquals($this->group2->id, $filterWithoutGroup->attribute_group_id);
    }

    public function test_respects_filter_ordering_in_grouped_results()
    {
        // Создаем дополнительные фильтры в той же группе с разными приоритетами
        $higherPriorityFilter = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithGroup->id,
            'attribute_group_id' => $this->group1->id,
            'name' => 'Высокий приоритет',
            'is_active' => true,
            'priority' => 20 // Выше чем у существующего (10)
        ]);

        $lowerPriorityFilter = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithGroup->id,
            'attribute_group_id' => $this->group1->id,
            'name' => 'Низкий приоритет',
            'is_active' => true,
            'priority' => 1 // Ниже чем у существующего (10)
        ]);

        $result = $this->service->getGroupedFiltersForCategory($this->category->id);
        
        $groupFilters = $result['grouped'][$this->group1->id]['filters'];
        $this->assertCount(3, $groupFilters);
        
        // Проверяем порядок: сначала по приоритету (desc), потом по имени (asc)
        $this->assertEquals($higherPriorityFilter->id, $groupFilters[0]->id);
        $this->assertEquals($this->filterWithGroup->id, $groupFilters[1]->id); 
        $this->assertEquals($lowerPriorityFilter->id, $groupFilters[2]->id);
    }

    public function test_respects_group_ordering_in_results()
    {
        // Создаем фильтр для второй группы
        $filterForGroup2 = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithoutGroup->id,
            'attribute_group_id' => $this->group2->id,
            'name' => 'Фильтр группы 2',
            'is_active' => true
        ]);

        $result = $this->service->getGroupedFiltersForCategory($this->category->id);
        
        $groupKeys = array_keys($result['grouped']);
        
        // Первой должна быть группа с меньшим order_index
        $this->assertEquals($this->group1->id, $groupKeys[0]);
        $this->assertEquals($this->group2->id, $groupKeys[1]);
    }
}
