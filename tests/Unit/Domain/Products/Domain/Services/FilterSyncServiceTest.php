<?php

namespace Tests\Unit\Domain\Products\Domain\Services;

use App\Domain\Products\Domain\Services\FilterSyncService;
use App\Domain\Products\Domain\Services\FilterGroupingService;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeFilter;
use App\Models\ProductAttributeGroup;
use App\Models\ProductAttributeValue;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FilterSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    private FilterSyncService $service;
    private FilterGroupingService $groupingService;
    private Category $category;
    private Product $product1;
    private Product $product2;
    private ProductAttributeGroup $group1;
    private ProductAttributeGroup $group2;
    private ProductAttribute $attributeWithGroup;
    private ProductAttribute $attributeWithoutGroup;
    private ProductAttribute $orphanedAttribute;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->groupingService = new FilterGroupingService();
        $this->service = new FilterSyncService($this->groupingService);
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
        
        // Атрибут, у которого раньше была группа, но теперь нет
        $this->orphanedAttribute = ProductAttribute::factory()->create([
            'name' => 'Устаревший атрибут',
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
    }

    public function test_syncs_all_filters_successfully()
    {
        // Создаем фильтр без группы, но с атрибутом, у которого есть группа
        $filterWithoutGroup = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithGroup->id,
            'attribute_group_id' => null,
            'name' => 'Мощность',
            'is_active' => true
        ]);

        // Создаем фильтр с неправильной группой
        $filterWithWrongGroup = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithGroup->id,
            'attribute_group_id' => $this->group2->id, // Неправильная группа
            'name' => 'Мощность 2',
            'is_active' => true
        ]);

        // Создаем фильтр с orphaned attribute
        $orphanedFilter = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->orphanedAttribute->id,
            'attribute_group_id' => $this->group1->id, // Должен быть убран
            'name' => 'Устаревший',
            'is_active' => true
        ]);

        $result = $this->service->syncAllFilters();
        
        $this->assertTrue($result->success);
        $this->assertEquals(2, $result->updated); // Два фильтра должны обновиться
        $this->assertEquals(1, $result->unlinked); // Один должен потерять связь
        $this->assertEquals(0, $result->groupsCreated);
        $this->assertNull($result->error);
        
        // Проверяем результаты
        $filterWithoutGroup->refresh();
        $this->assertEquals($this->group1->id, $filterWithoutGroup->attribute_group_id);
        
        $filterWithWrongGroup->refresh();
        $this->assertEquals($this->group1->id, $filterWithWrongGroup->attribute_group_id);
        
        $orphanedFilter->refresh();
        $this->assertNull($orphanedFilter->attribute_group_id);
    }

    public function test_syncs_category_filters_successfully()
    {
        // Создаем фильтр без группы для категории
        $filterWithoutGroup = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithGroup->id,
            'attribute_group_id' => null,
            'name' => 'Мощность',
            'is_active' => true
        ]);

        // Создаем фильтр для другой категории (не должен затрагиваться)
        $otherCategory = Category::factory()->create(['name' => 'Другая категория']);
        $filterInOtherCategory = ProductAttributeFilter::factory()->create([
            'category_id' => $otherCategory->id,
            'attribute_id' => $this->attributeWithGroup->id,
            'attribute_group_id' => null,
            'name' => 'Мощность в другой категории',
            'is_active' => true
        ]);

        $result = $this->service->syncCategoryFilters($this->category->id);
        
        $this->assertTrue($result->success);
        $this->assertEquals(1, $result->updated);
        $this->assertEquals(0, $result->unlinked);
        $this->assertNull($result->error);
        
        // Проверяем, что фильтр в нашей категории обновился
        $filterWithoutGroup->refresh();
        $this->assertEquals($this->group1->id, $filterWithoutGroup->attribute_group_id);
        
        // Проверяем, что фильтр в другой категории остался без изменений
        $filterInOtherCategory->refresh();
        $this->assertNull($filterInOtherCategory->attribute_group_id);
    }

    public function test_validates_filter_group_consistency_with_no_issues()
    {
        // Создаем правильно настроенные фильтры
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithGroup->id,
            'attribute_group_id' => $this->group1->id,
            'name' => 'Правильный фильтр',
            'is_active' => true
        ]);

        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithoutGroup->id,
            'attribute_group_id' => null,
            'name' => 'Фильтр без группы',
            'is_active' => true
        ]);

        $validation = $this->service->validateFilterGroupConsistency();
        
        $this->assertTrue($validation->isValid);
        $this->assertEquals([], $validation->issues);
        $this->assertEquals(0, $validation->totalIssues);
    }

    public function test_validates_filter_group_consistency_with_invalid_group_reference()
    {
        // Временно отключаем проверку foreign keys для SQLite
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        }

        try {
            // Создаем фильтр с несуществующим ID группы напрямую через DB
            DB::table('product_attribute_filters')->insert([
                'category_id' => $this->category->id,
                'attribute_id' => $this->attributeWithoutGroup->id,
                'attribute_group_id' => 99999, // Несуществующий ID
                'name' => 'Фильтр с invalid reference',
                'slug' => 'invalid-ref-filter',
                'type' => 'select',
                'options' => json_encode(['values' => []]),
                'is_active' => true,
                'priority' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $validation = $this->service->validateFilterGroupConsistency();
            
            $this->assertFalse($validation->isValid);
            $this->assertEquals(1, $validation->totalIssues);
            
            $this->assertCount(1, $validation->issues);
            $issue = $validation->issues[0];
            $this->assertEquals('invalid_group_reference', $issue['type']);
            $this->assertEquals(1, $issue['count']);
            $this->assertArrayHasKey('details', $issue);

        } finally {
            // Включаем обратно проверку foreign keys
            if (DB::getDriverName() === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = ON');
            }
        }
    }

    public function test_validates_filter_group_consistency_with_missing_group_link()
    {
        // Создаем фильтр без группы, но его атрибут принадлежит группе
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithGroup->id,
            'attribute_group_id' => null, // Должна быть группа
            'name' => 'Фильтр без группы',
            'is_active' => true
        ]);

        $validation = $this->service->validateFilterGroupConsistency();
        
        $this->assertFalse($validation->isValid);
        $this->assertEquals(1, $validation->totalIssues);
        
        $this->assertCount(1, $validation->issues);
        $issue = $validation->issues[0];
        $this->assertEquals('missing_group_link', $issue['type']);
        $this->assertEquals(1, $issue['count']);
    }

    public function test_validates_filter_group_consistency_with_wrong_group_link()
    {
        // Создаем фильтр с неправильной группой
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithGroup->id,
            'attribute_group_id' => $this->group2->id, // Неправильная группа
            'name' => 'Фильтр с неправильной группой',
            'is_active' => true
        ]);

        $validation = $this->service->validateFilterGroupConsistency();
        
        $this->assertFalse($validation->isValid);
        $this->assertEquals(1, $validation->totalIssues);
        
        $this->assertCount(1, $validation->issues);
        $issue = $validation->issues[0];
        $this->assertEquals('wrong_group_link', $issue['type']);
        $this->assertEquals(1, $issue['count']);
    }

    public function test_validates_filter_group_consistency_with_multiple_issues()
    {
        // Временно отключаем проверку foreign keys для SQLite
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        }

        try {
            // 1. Создаем фильтр с несуществующей группой (invalid_group_reference)
            DB::table('product_attribute_filters')->insert([
                'category_id' => $this->category->id,
                'attribute_id' => $this->attributeWithoutGroup->id,
                'attribute_group_id' => 99999, // Несуществующий ID
                'name' => 'Фильтр с broken ссылкой',
                'slug' => 'broken-ref-filter',
                'type' => 'select',
                'options' => json_encode(['values' => []]),
                'is_active' => true,
                'priority' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 2. Создаем фильтр без группы, но его атрибут принадлежит группе (missing_group_link)
            ProductAttributeFilter::factory()->create([
                'category_id' => $this->category->id,
                'attribute_id' => $this->attributeWithGroup->id,
                'attribute_group_id' => null,
                'name' => 'Без группы',
                'is_active' => true
            ]);

            // 3. Создаем фильтр с неправильной группой (wrong_group_link)
            ProductAttributeFilter::factory()->create([
                'category_id' => $this->category->id,
                'attribute_id' => $this->attributeWithGroup->id,
                'attribute_group_id' => $this->group2->id,
                'name' => 'Неправильная группа',
                'is_active' => true
            ]);

            $validation = $this->service->validateFilterGroupConsistency();
            
            $this->assertFalse($validation->isValid);
            $this->assertEquals(3, $validation->totalIssues);
            $this->assertCount(3, $validation->issues);
            
            // Проверяем типы проблем
            $issueTypes = array_column($validation->issues, 'type');
            $this->assertContains('invalid_group_reference', $issueTypes);
            $this->assertContains('missing_group_link', $issueTypes);
            $this->assertContains('wrong_group_link', $issueTypes);

        } finally {
            // Включаем обратно проверку foreign keys
            if (DB::getDriverName() === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = ON');
            }
        }
    }

    public function test_fixes_consistency_issues_when_validation_is_valid()
    {
        // Создаем правильно настроенные фильтры
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithGroup->id,
            'attribute_group_id' => $this->group1->id,
            'name' => 'Правильный фильтр',
            'is_active' => true
        ]);

        $result = $this->service->fixConsistencyIssues();
        
        $this->assertTrue($result->success);
        $this->assertEquals(0, $result->updated);
        $this->assertEquals(0, $result->unlinked);
        $this->assertEquals(0, $result->groupsCreated);
    }

    public function test_fixes_consistency_issues_when_validation_has_problems()
    {
        // Создаем проблемные фильтры
        $filterWithoutGroup = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->attributeWithGroup->id,
            'attribute_group_id' => null,
            'name' => 'Без группы',
            'is_active' => true
        ]);

        $orphanedFilter = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $this->orphanedAttribute->id,
            'attribute_group_id' => $this->group1->id,
            'name' => 'Устаревший',
            'is_active' => true
        ]);

        $result = $this->service->fixConsistencyIssues();
        
        $this->assertTrue($result->success);
        $this->assertEquals(1, $result->updated); // Один фильтр обновился
        $this->assertEquals(1, $result->unlinked); // Один фильтр потерял связь
        
        // Проверяем результаты
        $filterWithoutGroup->refresh();
        $this->assertEquals($this->group1->id, $filterWithoutGroup->attribute_group_id);
        
        $orphanedFilter->refresh();
        $this->assertNull($orphanedFilter->attribute_group_id);
    }

    public function test_handles_database_errors_gracefully()
    {
        // Имитируем ошибку базы данных, создав фильтр с невалидным foreign key
        // Это должно произойти только в случае проблем с базой данных
        
        // Создаем фильтр, а затем удаляем его атрибут
        $attribute = ProductAttribute::factory()->create([
            'name' => 'Временный атрибут',
            'group_id' => $this->group1->id
        ]);
        
        $filter = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => null,
            'name' => 'Проблемный фильтр',
            'is_active' => true
        ]);

        // Удаляем атрибут, что должно привести к проблемам
        $attribute->delete();

        // Попытка синхронизации должна обработать ошибку
        $result = $this->service->syncAllFilters();
        
        // Результат должен содержать информацию об успехе/неудаче
        $this->assertNotNull($result->success);
        
        if (!$result->success) {
            $this->assertNotNull($result->error);
        }
    }

    public function test_sync_result_structure()
    {
        $result = $this->service->syncAllFilters();
        
        // Проверяем структуру SyncResult
        $this->assertObjectHasProperty('success', $result);
        $this->assertObjectHasProperty('updated', $result);
        $this->assertObjectHasProperty('unlinked', $result);
        $this->assertObjectHasProperty('groupsCreated', $result);
        $this->assertObjectHasProperty('error', $result);
        
        $this->assertIsBool($result->success);
        $this->assertIsInt($result->updated);
        $this->assertIsInt($result->unlinked);
        $this->assertIsInt($result->groupsCreated);
        $this->assertTrue(is_string($result->error) || is_null($result->error));
    }

    public function test_validation_result_structure()
    {
        $validation = $this->service->validateFilterGroupConsistency();
        
        // Проверяем структуру ValidationResult
        $this->assertObjectHasProperty('isValid', $validation);
        $this->assertObjectHasProperty('issues', $validation);
        $this->assertObjectHasProperty('totalIssues', $validation);
        
        $this->assertIsBool($validation->isValid);
        $this->assertIsArray($validation->issues);
        $this->assertIsInt($validation->totalIssues);
    }
}
