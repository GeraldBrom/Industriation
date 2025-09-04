<?php

namespace Tests\Unit\Domain\Products\Domain\Services;

use App\Domain\Products\Domain\Services\FilterCleanupService;
use App\Domain\Products\Domain\Services\FilterConfigurationService;
use App\Models\Category;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeFilter;
use App\Models\ProductAttributeGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class FilterCleanupServiceTest extends TestCase
{
    use RefreshDatabase;

    private FilterCleanupService $service;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Устанавливаем конфигурацию для исключенных групп
        Config::set('filters.excluded_attribute_groups.names', ['Шапка', 'Основные характеристики']);
        
        $configService = new FilterConfigurationService();
        $this->service = new FilterCleanupService($configService);
        
        $this->category = Category::factory()->create(['name' => 'Тестовая категория']);
    }

    public function test_deletes_regular_filters_but_preserves_excluded_groups()
    {
        // Создаем исключенную группу
        $excludedGroup = ProductAttributeGroup::factory()->create(['name' => 'Шапка']);
        
        // Создаем обычную группу
        $regularGroup = ProductAttributeGroup::factory()->create(['name' => 'Размеры']);
        
        // Создаем атрибуты
        $excludedAttribute = ProductAttribute::factory()->create([
            'name' => 'Заголовок',
            'group_id' => $excludedGroup->id
        ]);
        
        $regularAttribute = ProductAttribute::factory()->create([
            'name' => 'Размер',
            'group_id' => $regularGroup->id
        ]);
        
        // Создаем фильтры
        $excludedFilter = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $excludedAttribute->id,
            'name' => 'Заголовок'
        ]);
        
        $regularFilter = ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $regularAttribute->id,
            'name' => 'Размер'
        ]);
        
        // Проверяем, что оба фильтра существуют
        $this->assertEquals(2, ProductAttributeFilter::where('category_id', $this->category->id)->count());
        
        // Запускаем очистку
        $deletedCount = $this->service->deleteFiltersExceptExcludedGroups($this->category->id);
        
        // Проверяем результат
        $this->assertEquals(1, $deletedCount, 'Должен быть удален 1 фильтр (обычный)');
        
        // Проверяем, что исключенный фильтр остался
        $this->assertTrue(
            ProductAttributeFilter::where('id', $excludedFilter->id)->exists(),
            'Фильтр из исключенной группы должен остаться'
        );
        
        // Проверяем, что обычный фильтр удален
        $this->assertFalse(
            ProductAttributeFilter::where('id', $regularFilter->id)->exists(),
            'Обычный фильтр должен быть удален'
        );
        
        // Всего должен остаться 1 фильтр
        $this->assertEquals(1, ProductAttributeFilter::where('category_id', $this->category->id)->count());
    }

    public function test_get_preserved_filters_count()
    {
        // Создаем исключенную группу
        $excludedGroup = ProductAttributeGroup::factory()->create(['name' => 'Шапка']);
        
        // Создаем атрибуты в исключенной группе
        $excludedAttribute1 = ProductAttribute::factory()->create([
            'name' => 'Заголовок',
            'group_id' => $excludedGroup->id
        ]);
        
        $excludedAttribute2 = ProductAttribute::factory()->create([
            'name' => 'Подзаголовок',
            'group_id' => $excludedGroup->id
        ]);
        
        // Создаем обычный атрибут
        $regularAttribute = ProductAttribute::factory()->create([
            'name' => 'Размер',
            'group_id' => null
        ]);
        
        // Создаем фильтры
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $excludedAttribute1->id
        ]);
        
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $excludedAttribute2->id
        ]);
        
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $regularAttribute->id
        ]);
        
        // Проверяем количество сохраняемых фильтров
        $preservedCount = $this->service->getPreservedFiltersCount($this->category->id);
        $this->assertEquals(2, $preservedCount, 'Должно быть 2 фильтра из исключенной группы');
    }

    public function test_has_excluded_group_filters()
    {
        // Создаем категорию без исключенных фильтров
        $categoryWithoutExcluded = Category::factory()->create();
        
        // Создаем обычный атрибут
        $regularAttribute = ProductAttribute::factory()->create(['name' => 'Размер']);
        
        ProductAttributeFilter::factory()->create([
            'category_id' => $categoryWithoutExcluded->id,
            'attribute_id' => $regularAttribute->id
        ]);
        
        // Проверяем, что нет исключенных фильтров
        $this->assertFalse(
            $this->service->hasExcludedGroupFilters($categoryWithoutExcluded->id),
            'Не должно быть фильтров из исключенных групп'
        );
        
        // Создаем исключенную группу и фильтр
        $excludedGroup = ProductAttributeGroup::factory()->create(['name' => 'Шапка']);
        $excludedAttribute = ProductAttribute::factory()->create([
            'name' => 'Заголовок',
            'group_id' => $excludedGroup->id
        ]);
        
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $excludedAttribute->id
        ]);
        
        // Проверяем, что есть исключенные фильтры
        $this->assertTrue(
            $this->service->hasExcludedGroupFilters($this->category->id),
            'Должен быть фильтр из исключенной группы'
        );
    }

    public function test_does_nothing_when_no_filters_to_delete()
    {
        // Создаем только исключенные фильтры
        $excludedGroup = ProductAttributeGroup::factory()->create(['name' => 'Шапка']);
        $excludedAttribute = ProductAttribute::factory()->create([
            'name' => 'Заголовок',
            'group_id' => $excludedGroup->id
        ]);
        
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->category->id,
            'attribute_id' => $excludedAttribute->id
        ]);
        
        // Запускаем очистку
        $deletedCount = $this->service->deleteFiltersExceptExcludedGroups($this->category->id);
        
        // Проверяем, что ничего не удалено
        $this->assertEquals(0, $deletedCount, 'Не должно быть удалено ни одного фильтра');
        
        // Проверяем, что фильтр остался
        $this->assertEquals(1, ProductAttributeFilter::where('category_id', $this->category->id)->count());
    }
}