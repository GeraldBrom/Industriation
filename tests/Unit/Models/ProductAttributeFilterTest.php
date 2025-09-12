<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeFilter;
use App\Models\ProductAttributeGroup;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductAttributeFilterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_filter_belongs_to_attribute_group()
    {
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Тестовая группа'
        ]);
        
        $attribute = ProductAttribute::factory()->create([
            'name' => 'Тестовый атрибут',
            'group_id' => $group->id
        ]);
        
        $category = Category::factory()->create(['name' => 'Тестовая категория']);
        
        $filter = ProductAttributeFilter::factory()->create([
            'category_id' => $category->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => $group->id,
            'name' => 'Тестовый фильтр'
        ]);

        $this->assertInstanceOf(ProductAttributeGroup::class, $filter->attributeGroup);
        $this->assertEquals($group->id, $filter->attributeGroup->id);
        $this->assertEquals('Тестовая группа', $filter->attributeGroup->name);
    }

    public function test_filter_can_exist_without_attribute_group()
    {
        $attribute = ProductAttribute::factory()->create([
            'name' => 'Атрибут без группы',
            'group_id' => null
        ]);
        
        $category = Category::factory()->create(['name' => 'Тестовая категория']);
        
        $filter = ProductAttributeFilter::factory()->create([
            'category_id' => $category->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => null,
            'name' => 'Фильтр без группы'
        ]);

        $this->assertNull($filter->attributeGroup);
        $this->assertNull($filter->attribute_group_id);
    }

    public function test_attribute_group_has_many_filters()
    {
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Группа с несколькими фильтрами'
        ]);
        
        $category = Category::factory()->create(['name' => 'Тестовая категория']);
        
        $attribute1 = ProductAttribute::factory()->create([
            'name' => 'Атрибут 1',
            'group_id' => $group->id
        ]);
        
        $attribute2 = ProductAttribute::factory()->create([
            'name' => 'Атрибут 2', 
            'group_id' => $group->id
        ]);

        $filter1 = ProductAttributeFilter::factory()->create([
            'category_id' => $category->id,
            'attribute_id' => $attribute1->id,
            'attribute_group_id' => $group->id,
            'name' => 'Фильтр 1'
        ]);

        $filter2 = ProductAttributeFilter::factory()->create([
            'category_id' => $category->id,
            'attribute_id' => $attribute2->id,
            'attribute_group_id' => $group->id,
            'name' => 'Фильтр 2'
        ]);

        $this->assertEquals(2, $group->filters->count());
        $this->assertTrue($group->filters->contains($filter1));
        $this->assertTrue($group->filters->contains($filter2));
    }

    public function test_filter_is_mass_assignable_with_attribute_group_id()
    {
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Тестовая группа'
        ]);
        
        $attribute = ProductAttribute::factory()->create([
            'name' => 'Тестовый атрибут'
        ]);
        
        $category = Category::factory()->create(['name' => 'Тестовая категория']);

        $filterData = [
            'attribute_id' => $attribute->id,
            'attribute_group_id' => $group->id,
            'category_id' => $category->id,
            'name' => 'Массово присваиваемый фильтр',
            'slug' => 'massovyj-filtr',
            'type' => 'select',
            'options' => ['values' => []],
            'is_active' => true,
            'priority' => 10,
            'unit' => 'шт'
        ];

        $filter = ProductAttributeFilter::create($filterData);

        $this->assertEquals($group->id, $filter->attribute_group_id);
        $this->assertEquals('Массово присваиваемый фильтр', $filter->name);
        $this->assertDatabaseHas('product_attribute_filters', [
            'id' => $filter->id,
            'attribute_group_id' => $group->id
        ]);
    }

    public function test_filter_can_be_updated_with_attribute_group_id()
    {
        $group1 = ProductAttributeGroup::factory()->create([
            'name' => 'Первая группа'
        ]);
        
        $group2 = ProductAttributeGroup::factory()->create([
            'name' => 'Вторая группа'
        ]);
        
        $attribute = ProductAttribute::factory()->create([
            'name' => 'Тестовый атрибут'
        ]);
        
        $category = Category::factory()->create(['name' => 'Тестовая категория']);

        // Создаем фильтр с первой группой
        $filter = ProductAttributeFilter::factory()->create([
            'category_id' => $category->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => $group1->id,
            'name' => 'Обновляемый фильтр'
        ]);

        $this->assertEquals($group1->id, $filter->attribute_group_id);

        // Обновляем на вторую группу
        $filter->update(['attribute_group_id' => $group2->id]);
        $filter->refresh();

        $this->assertEquals($group2->id, $filter->attribute_group_id);
        $this->assertEquals('Вторая группа', $filter->attributeGroup->name);
    }

    public function test_filter_can_be_unlinked_from_attribute_group()
    {
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Группа для отвязки'
        ]);
        
        $attribute = ProductAttribute::factory()->create([
            'name' => 'Тестовый атрибут'
        ]);
        
        $category = Category::factory()->create(['name' => 'Тестовая категория']);

        // Создаем фильтр с группой
        $filter = ProductAttributeFilter::factory()->create([
            'category_id' => $category->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => $group->id,
            'name' => 'Отвязываемый фильтр'
        ]);

        $this->assertNotNull($filter->attribute_group_id);

        // Отвязываем от группы
        $filter->update(['attribute_group_id' => null]);
        $filter->refresh();

        $this->assertNull($filter->attribute_group_id);
        $this->assertNull($filter->attributeGroup);
    }

    public function test_filter_relationship_eager_loading()
    {
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Группа для тестирования eager loading'
        ]);
        
        $attribute = ProductAttribute::factory()->create([
            'name' => 'Атрибут для eager loading'
        ]);
        
        $category = Category::factory()->create(['name' => 'Тестовая категория']);

        ProductAttributeFilter::factory()->create([
            'category_id' => $category->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => $group->id,
            'name' => 'Фильтр для eager loading'
        ]);

        // Тестируем eager loading
        $filters = ProductAttributeFilter::with('attributeGroup')->get();
        
        $this->assertTrue($filters->isNotEmpty());
        $this->assertInstanceOf(ProductAttributeGroup::class, $filters->first()->attributeGroup);
        $this->assertEquals('Группа для тестирования eager loading', $filters->first()->attributeGroup->name);
    }

    public function test_filter_scopes_work_with_attribute_groups()
    {
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Группа для скоупов',
            'is_active' => true
        ]);
        
        $attribute = ProductAttribute::factory()->create([
            'name' => 'Атрибут для скоупов'
        ]);
        
        $category = Category::factory()->create(['name' => 'Тестовая категория']);

        // Создаем активный фильтр с группой
        $activeFilter = ProductAttributeFilter::factory()->create([
            'category_id' => $category->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => $group->id,
            'name' => 'Активный фильтр',
            'is_active' => true,
            'priority' => 10
        ]);

        // Создаем неактивный фильтр с группой
        $inactiveFilter = ProductAttributeFilter::factory()->create([
            'category_id' => $category->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => $group->id,
            'name' => 'Неактивный фильтр',
            'is_active' => false,
            'priority' => 5
        ]);

        // Тестируем скоуп active
        $activeFilters = ProductAttributeFilter::active()->get();
        $this->assertTrue($activeFilters->contains($activeFilter));
        $this->assertFalse($activeFilters->contains($inactiveFilter));

        // Тестируем скоуп ordered
        $orderedFilters = ProductAttributeFilter::ordered()->get();
        $this->assertTrue($orderedFilters->first()->priority >= $orderedFilters->last()->priority);
    }

    public function test_filter_factory_creates_valid_attribute_group_relations()
    {
        $group = ProductAttributeGroup::factory()->create();
        $attribute = ProductAttribute::factory()->create(['group_id' => $group->id]);
        $category = Category::factory()->create();

        $filter = ProductAttributeFilter::factory()->create([
            'category_id' => $category->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => $group->id
        ]);

        // Проверяем что все связи корректны
        $this->assertEquals($attribute->id, $filter->attribute_id);
        $this->assertEquals($group->id, $filter->attribute_group_id);
        $this->assertEquals($category->id, $filter->category_id);
        
        // Проверяем что связи работают
        $this->assertInstanceOf(ProductAttribute::class, $filter->attribute);
        $this->assertInstanceOf(ProductAttributeGroup::class, $filter->attributeGroup);
        $this->assertInstanceOf(Category::class, $filter->category);
    }
}
