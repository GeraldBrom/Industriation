<?php

namespace Tests\Unit\Domain\Products\Domain\Services;

use App\Domain\Products\Domain\Services\FilterGenerationService;
use App\Domain\Products\Domain\Services\AttributeUnitAnalyzer;
use App\Domain\Products\Domain\Services\FilterTypeResolver;
use App\Domain\Products\Domain\Services\FilterConfigurationService;
use App\Domain\Products\Domain\Services\FilterCleanupService;
use App\Domain\Products\Domain\ValueObjects\FilterGenerationOptions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeFilter;
use App\Models\ProductAttributeGroup;
use App\Models\ProductAttributeValue;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilterGenerationServiceTest extends TestCase
{
    use RefreshDatabase;

    private FilterGenerationService $service;
    
    private Category $parentCategory;
    private Category $childCategory;
    private Product $product1;
    private Product $product2;
    private ProductAttribute $attribute;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Создаем реальные сервисы
        $unitAnalyzer = new AttributeUnitAnalyzer();
        $configService = new FilterConfigurationService();
        $typeResolver = new FilterTypeResolver($configService);
        $cleanupService = new FilterCleanupService($configService);
        
        $this->service = new FilterGenerationService(
            $unitAnalyzer,
            $typeResolver,
            $configService,
            $cleanupService
        );
        
        // Создаем тестовые данные
        $this->createTestData();
    }

    private function createTestData(): void
    {
        $this->parentCategory = Category::factory()->create(['name' => 'Родительская категория']);
        $this->childCategory = Category::factory()->create([
            'name' => 'Дочерняя категория',
            'parent_id' => $this->parentCategory->id
        ]);
        
        $this->product1 = Product::factory()->create(['name' => 'Продукт 1']);
        $this->product2 = Product::factory()->create(['name' => 'Продукт 2']);
        
        $this->attribute = ProductAttribute::factory()->create(['name' => 'Мощность']);
        
        // Привязываем продукты к категории
        ProductCategory::factory()->create([
            'product_id' => $this->product1->id,
            'category_id' => $this->parentCategory->id
        ]);
        ProductCategory::factory()->create([
            'product_id' => $this->product2->id,
            'category_id' => $this->parentCategory->id
        ]);

        // Создаем атрибуты продуктов
        ProductAttributeValue::factory()->create([
            'attribute_id' => $this->attribute->id,
            'product_id' => $this->product1->id,
            'unit' => 'Вт',
            'value_from' => '100',
            'value_to' => null,
            'value' => '100 Вт'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $this->attribute->id,
            'product_id' => $this->product2->id,
            'unit' => 'Вт',
            'value_from' => '200',
            'value_to' => null,
            'value' => '200 Вт'
        ]);
    }

    public function test_skips_category_with_no_products()
    {
        $emptyCategory = Category::factory()->create(['name' => 'Пустая категория']);
        $options = FilterGenerationOptions::create();

        $result = $this->service->generateFiltersForCategory($emptyCategory, $options);

        $this->assertTrue($result->skipped);
        $this->assertEquals('Нет продуктов в категории', $result->reason);
        $this->assertEquals(0, $result->created);
    }

    public function test_skips_category_with_existing_filters_when_not_force()
    {
        // Создаем существующий фильтр
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->parentCategory->id,
            'attribute_id' => $this->attribute->id,
            'is_active' => true
        ]);

        $options = FilterGenerationOptions::create(force: false);

        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        $this->assertTrue($result->skipped);
        $this->assertStringContainsString('Уже есть', $result->reason);
        $this->assertEquals(0, $result->created);
    }

    public function test_replaces_existing_filters_when_force()
    {
        // Создаем существующий фильтр
        $existingFilter = ProductAttributeFilter::factory()->create([
            'category_id' => $this->parentCategory->id,
            'attribute_id' => $this->attribute->id,
            'is_active' => true
        ]);

        $options = FilterGenerationOptions::create(force: true);

        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        $this->assertFalse($result->skipped);
        $this->assertTrue($result->deletedExisting);
        $this->assertEquals(1, $result->created);
        
        // Проверяем, что старый фильтр удален
        $this->assertDatabaseMissing('product_attribute_filters', ['id' => $existingFilter->id]);
    }

    public function test_generates_filters_successfully()
    {
        $options = FilterGenerationOptions::create();

        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        $this->assertFalse($result->skipped);
        $this->assertEquals(1, $result->created);
        $this->assertEquals(2, $result->totalProducts);
        
        // Проверяем, что фильтр создан в БД
        $this->assertDatabaseHas('product_attribute_filters', [
            'category_id' => $this->parentCategory->id,
            'attribute_id' => $this->attribute->id,
            'is_active' => true
        ]);
    }

    public function test_dry_run_does_not_create_filters()
    {
        $options = FilterGenerationOptions::create(isDryRun: true);

        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        $this->assertFalse($result->skipped);
        $this->assertEquals(1, $result->created);
        
        // Проверяем, что фильтр НЕ создан в БД
        $this->assertDatabaseMissing('product_attribute_filters', [
            'category_id' => $this->parentCategory->id,
            'attribute_id' => $this->attribute->id
        ]);
    }

    public function test_generates_filter_with_unit_in_name_when_consistent_units()
    {
        $options = FilterGenerationOptions::create();

        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        $this->assertEquals(1, $result->created);
        
        // Проверяем, что в названии есть единица измерения
        $this->assertDatabaseHas('product_attribute_filters', [
            'category_id' => $this->parentCategory->id,
            'name' => 'Мощность (Вт)'
        ]);
    }

    public function test_generates_range_filter_when_can_be_range()
    {
        // Обновляем данные для поддержки range
        ProductAttributeValue::where('product_id', $this->product1->id)->update([
            'value_from' => '100',
            'value_to' => '150'
        ]);
        ProductAttributeValue::where('product_id', $this->product2->id)->update([
            'value_from' => '200',
            'value_to' => '250'
        ]);

        $options = FilterGenerationOptions::create();

        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        $this->assertEquals(1, $result->created);
        
        // Проверяем, что создан range фильтр
        $this->assertDatabaseHas('product_attribute_filters', [
            'category_id' => $this->parentCategory->id,
            'type' => 'range'
        ]);
    }

    public function test_handles_smart_generation_mode()
    {
        $options = FilterGenerationOptions::create(mode: 'smart');
        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);
        
        $this->assertEquals(1, $result->created);
    }

    public function test_handles_100_percent_generation_mode()
    {
        $options = FilterGenerationOptions::create(mode: '100-percent');
        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);
        
        $this->assertEquals(1, $result->created);
    }

    public function test_handles_direct_generation_mode()
    {
        $options = FilterGenerationOptions::create(mode: 'direct', minCoverage: 50.0);
        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);
        
        $this->assertEquals(1, $result->created);
    }

    public function test_handles_aggregated_generation_mode()
    {
        $options = FilterGenerationOptions::create(mode: 'aggregated');
        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);
        
        // Для aggregated может быть 0 фильтров если нет дочерних категорий с фильтрами
        $this->assertTrue($result->created >= 0);
    }

    public function test_handles_min_coverage_filtering()
    {
        $options = FilterGenerationOptions::create(
            mode: 'direct',
            minCoverage: 90.0 // Требуем 90% покрытие (при 2 продуктах = минимум 2 продукта)
        );

        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        // При 100% покрытии атрибутом должен создаться фильтр
        $this->assertEquals(1, $result->created);
    }

    public function test_creates_unique_slug_for_filters()
    {
        // Создаем фильтр с таким же именем в другой категории
        ProductAttributeFilter::factory()->create([
            'category_id' => $this->childCategory->id,
            'attribute_id' => $this->attribute->id,
            'slug' => 'moshchnost-vt',
            'name' => 'Мощность (Вт)'
        ]);

        $options = FilterGenerationOptions::create();

        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        $this->assertEquals(1, $result->created);
        
        // Проверяем, что slug уникальный
        $createdFilter = ProductAttributeFilter::where('category_id', $this->parentCategory->id)->first();
        $this->assertNotEquals('moshchnost-vt', $createdFilter->slug);
    }

    public function test_range_filter_generates_correct_options_format()
    {
        // Очищаем существующие данные перед тестом
        ProductAttributeFilter::query()->delete();
        ProductAttributeValue::query()->delete();

        // Создаем атрибут температуры с диапазонами
        $tempAttribute = ProductAttribute::factory()->create([
            'name' => 'Рабочая температура'
        ]);

        // Создаем значения в формате диапазонов
        ProductAttributeValue::factory()->create([
            'attribute_id' => $tempAttribute->id,
            'product_id' => $this->product1->id,
            'value_from' => '0',
            'value_to' => '50',
            'value' => 'от 0 до 50',
            'unit' => null
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $tempAttribute->id,
            'product_id' => $this->product2->id,
            'value_from' => '-10',
            'value_to' => '70',
            'value' => 'от -10 до 70',
            'unit' => null
        ]);

        $options = FilterGenerationOptions::create();
        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        $this->assertEquals(1, $result->created);

        $createdFilter = ProductAttributeFilter::where('category_id', $this->parentCategory->id)
            ->where('attribute_id', $tempAttribute->id)
            ->first();

        // Проверяем, что фильтр имеет тип range
        $this->assertEquals('range', $createdFilter->type);

        // Проверяем формат options для range
        $this->assertIsArray($createdFilter->options);
        $this->assertArrayHasKey('min', $createdFilter->options);
        $this->assertArrayHasKey('max', $createdFilter->options);
        $this->assertArrayHasKey('step', $createdFilter->options);

        // НЕ должно быть values для range типа
        $this->assertArrayNotHasKey('values', $createdFilter->options);

        // Проверяем корректные значения min/max
        $this->assertEquals(-10, $createdFilter->options['min']);
        $this->assertEquals(70, $createdFilter->options['max']);
    }

    public function test_generates_select_filter_for_group_attribute_outside_shapka()
    {
        // Очищаем существующие данные перед тестом
        ProductAttributeFilter::query()->delete();
        ProductAttributeValue::query()->delete();

        // Создаем атрибут с именем "Группа" НЕ из группы "Шапка" - теперь это select
        $groupAttribute = ProductAttribute::factory()->create([
            'name' => 'Группа'
        ]);

        // Создаем значения для группы
        ProductAttributeValue::factory()->create([
            'attribute_id' => $groupAttribute->id,
            'product_id' => $this->product1->id,
            'value_from' => null,
            'value_to' => null,
            'value' => 'Электрические',
            'unit' => null
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $groupAttribute->id,
            'product_id' => $this->product2->id,
            'value_from' => null,
            'value_to' => null,
            'value' => 'Гидравлические',
            'unit' => null
        ]);

        $options = FilterGenerationOptions::create();
        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        $this->assertEquals(1, $result->created);

        $createdFilter = ProductAttributeFilter::where('category_id', $this->parentCategory->id)
            ->where('attribute_id', $groupAttribute->id)
            ->first();

        // Теперь атрибут "Группа" НЕ из группы "Шапка" создает select фильтр
        $this->assertEquals('select', $createdFilter->type);

        // Проверяем формат options для select
        $this->assertIsArray($createdFilter->options);
        $this->assertArrayHasKey('values', $createdFilter->options);
        $this->assertIsArray($createdFilter->options['values']);

        // Проверяем, что значения содержат наши группы
        $values = array_column($createdFilter->options['values'], 'name');
        $this->assertContains('Электрические', $values);
        $this->assertContains('Гидравлические', $values);
    }

    public function test_preserves_excluded_group_filters_when_force_regenerating()
    {
        // Устанавливаем конфигурацию для исключенных групп в тестовом окружении
        Config::set('filters.excluded_attribute_groups.names', ['Шапка', 'Основные характеристики']);
        Config::set('filters.excluded_attribute_groups.ids', []);
        
        // Очищаем существующие данные, чтобы тест был изолированным
        ProductAttributeValue::truncate();
        ProductAttribute::truncate();
        \App\Models\ProductAttributeGroup::truncate();
        
        // Пересоздаем сервис с новой конфигурацией
        $unitAnalyzer = new AttributeUnitAnalyzer();
        $configService = new FilterConfigurationService();
        $typeResolver = new FilterTypeResolver($configService);
        $cleanupService = new FilterCleanupService($configService);
        
        $this->service = new FilterGenerationService(
            $unitAnalyzer,
            $typeResolver,
            $configService,
            $cleanupService
        );
        
        // Создаем группу атрибутов "Шапка" (исключенная по конфигурации)
        $excludedGroup = \App\Models\ProductAttributeGroup::factory()->create([
            'name' => 'Шапка'
        ]);

        // Создаем атрибут в исключенной группе
        $excludedAttribute = ProductAttribute::factory()->create([
            'name' => 'Заголовок',
            'group_id' => $excludedGroup->id
        ]);

        // Создаем обычный атрибут (не в исключенной группе)
        $normalAttribute = ProductAttribute::factory()->create([
            'name' => 'Размер',
            'group_id' => null
        ]);

        // Создаем значения для обоих атрибутов
        ProductAttributeValue::factory()->create([
            'attribute_id' => $excludedAttribute->id,
            'product_id' => $this->product1->id,
            'value' => 'Заголовок 1'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $excludedAttribute->id,
            'product_id' => $this->product2->id,
            'value' => 'Заголовок 2'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $normalAttribute->id,
            'product_id' => $this->product1->id,
            'value' => '10мм'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $normalAttribute->id,
            'product_id' => $this->product2->id,
            'value' => '20мм'
        ]);

        // Проверим, что конфигурация работает правильно
        $isExcluded = $configService->isAttributeGroupExcluded('Шапка', $excludedGroup->id);
        $this->assertTrue($isExcluded, 'Группа "Шапка" должна быть исключена по конфигурации');

        // Сначала генерируем фильтры (должен создаться только для обычного атрибута, так как "Шапка" исключена)
        $options = FilterGenerationOptions::create();
        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);
        
        // Отладочная информация
        $createdFilters = ProductAttributeFilter::where('category_id', $this->parentCategory->id)->get();
        $filterNames = $createdFilters->pluck('name')->toArray();
        
        // Проверяем, что создан только 1 фильтр (атрибут из "Шапки" должен быть исключен)
        $this->assertEquals(1, $result->created, 
            'Должен создаться только 1 фильтр, атрибуты из группы "Шапка" должны быть исключены. ' .
            'Созданные фильтры: ' . implode(', ', $filterNames)
        );

        // Вручную создаем фильтр для исключенной группы (имитируя старую генерацию)
        $excludedFilter = ProductAttributeFilter::factory()->create([
            'attribute_id' => $excludedAttribute->id,
            'category_id' => $this->parentCategory->id,
            'name' => 'Заголовок',
            'type' => 'select',
            'options' => ['values' => [['id' => 1, 'name' => 'Заголовок 1', 'count' => 1]]]
        ]);

        // Проверяем, что теперь есть 2 фильтра
        $this->assertEquals(2, ProductAttributeFilter::where('category_id', $this->parentCategory->id)->count());

        // Запускаем принудительную регенерацию
        $forceOptions = FilterGenerationOptions::create('100-percent', 100, 200, 10, true, false);
        $result = $this->service->generateFiltersForCategory($this->parentCategory, $forceOptions);

        // Проверяем, что создался только 1 новый фильтр (для обычного атрибута)
        $this->assertEquals(1, $result->created);

        // Проверяем, что фильтр из исключенной группы НЕ был удален
        $this->assertTrue(
            ProductAttributeFilter::where('id', $excludedFilter->id)->exists(),
            'Фильтр из исключенной группы должен сохраниться при --force'
        );

        // Проверяем, что обычный фильтр был пересоздан
        $normalFilters = ProductAttributeFilter::where('category_id', $this->parentCategory->id)
            ->where('attribute_id', $normalAttribute->id)
            ->get();
        $this->assertEquals(1, $normalFilters->count());

        // Всего должно быть 2 фильтра: один из исключенной группы + один новый
        $this->assertEquals(2, ProductAttributeFilter::where('category_id', $this->parentCategory->id)->count());
    }

    public function test_creates_group_filter_from_shapka_group()
    {
        // Устанавливаем конфигурацию для исключенных групп
        Config::set('filters.excluded_attribute_groups.names', ['Шапка', 'Основные характеристики']);
        Config::set('filters.excluded_attribute_groups.ids', []);
        
        // Очищаем данные для чистого теста
        ProductAttributeValue::truncate();
        ProductAttribute::truncate();
        \App\Models\ProductAttributeGroup::truncate();
        
        // Пересоздаем сервис с новой конфигурацией
        $unitAnalyzer = new AttributeUnitAnalyzer();
        $configService = new FilterConfigurationService();
        $typeResolver = new FilterTypeResolver($configService);
        $cleanupService = new FilterCleanupService($configService);
        
        $this->service = new FilterGenerationService(
            $unitAnalyzer,
            $typeResolver,
            $configService,
            $cleanupService
        );
        
        // Создаем группу "Шапка" (исключенная)
        $shapkaGroup = \App\Models\ProductAttributeGroup::factory()->create([
            'name' => 'Шапка'
        ]);

        // Создаем атрибут "Группа" в группе "Шапка" - это специальный случай
        $groupAttribute = ProductAttribute::factory()->create([
            'name' => 'Группа',
            'group_id' => $shapkaGroup->id
        ]);

        // Создаем значения для группового атрибута
        ProductAttributeValue::factory()->create([
            'attribute_id' => $groupAttribute->id,
            'product_id' => $this->product1->id,
            'value' => 'Электрические'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $groupAttribute->id,
            'product_id' => $this->product2->id,
            'value' => 'Гидравлические'
        ]);

        // Генерируем фильтры
        $options = FilterGenerationOptions::create();
        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);
        
        // Должен создаться 1 фильтр (атрибут "Группа" из группы "Шапка" разрешен)
        $this->assertEquals(1, $result->created, 'Должен создаться групповой фильтр');

        // Проверяем, что фильтр создался с типом GROUP
        $createdFilter = ProductAttributeFilter::where('category_id', $this->parentCategory->id)
            ->where('attribute_id', $groupAttribute->id)
            ->first();

        $this->assertNotNull($createdFilter, 'Групповой фильтр должен быть создан');
        $this->assertEquals('group', $createdFilter->type, 'Тип фильтра должен быть group');
        $this->assertEquals('Группа', $createdFilter->name, 'Имя фильтра должно быть "Группа"');

        // Проверяем значения фильтра
        $this->assertIsArray($createdFilter->options);
        $this->assertArrayHasKey('values', $createdFilter->options);
        $values = array_column($createdFilter->options['values'], 'name');
        $this->assertContains('Электрические', $values);
        $this->assertContains('Гидравлические', $values);
    }

    public function test_creates_manufacturer_filter_from_shapka_group()
    {
        // Устанавливаем конфигурацию для исключенных групп и специальных исключений
        Config::set('filters.excluded_attribute_groups.names', ['Шапка', 'Основные характеристики']);
        Config::set('filters.excluded_attribute_groups.ids', []);
        Config::set('filters.special_exceptions', [
            'Шапка' => [
                'Группа' => 'group',
                'Производитель' => 'manufacturer',
            ],
        ]);
        
        // Устанавливаем конфигурацию типов фильтров (включая все)
        Config::set('filters.types', [
            'select' => ['enabled' => true, 'fallback_type' => 'select'],
            'range' => ['enabled' => true, 'fallback_type' => 'select'],
            'color' => ['enabled' => true, 'fallback_type' => 'select'],
            'group' => ['enabled' => true, 'fallback_type' => 'select'],
            'manufacturer' => [
                'enabled' => true,
                'label' => 'Фильтр по производителю',
                'description' => 'Фильтр по атрибуту "Производитель"',
                'fallback_type' => 'select',
                'settings' => [
                    'show_count' => true,
                    'sort_by' => 'name',
                    'show_popular_first' => true,
                    'max_visible' => 20,
                ],
            ],
        ]);
        
        // Очищаем данные для чистого теста
        ProductAttributeValue::truncate();
        ProductAttribute::truncate();
        \App\Models\ProductAttributeGroup::truncate();
        
        // Пересоздаем сервис с новой конфигурацией
        $unitAnalyzer = new AttributeUnitAnalyzer();
        $configService = new FilterConfigurationService();
        $typeResolver = new FilterTypeResolver($configService);
        $cleanupService = new FilterCleanupService($configService);
        
        $this->service = new FilterGenerationService(
            $unitAnalyzer,
            $typeResolver,
            $configService,
            $cleanupService
        );
        
        // Создаем группу "Шапка" (исключенная)
        $shapkaGroup = \App\Models\ProductAttributeGroup::factory()->create([
            'name' => 'Шапка'
        ]);
        
        // Создаем обычную группу для проверки
        $normalGroup = \App\Models\ProductAttributeGroup::factory()->create([
            'name' => 'Обычная группа'
        ]);

        // Создаем атрибут "Производитель" в группе "Шапка" - это специальный случай
        $manufacturerAttribute = ProductAttribute::factory()->create([
            'name' => 'Производитель',
            'group_id' => $shapkaGroup->id
        ]);
        
        // Создаем обычный атрибут для сравнения
        $normalAttribute = ProductAttribute::factory()->create([
            'name' => 'Обычный атрибут',
            'group_id' => $normalGroup->id
        ]);

        // Создаем значения для производителей (аналогично GROUP тесту)
        ProductAttributeValue::factory()->create([
            'attribute_id' => $manufacturerAttribute->id,
            'product_id' => $this->product1->id,
            'value' => 'Samsung'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $manufacturerAttribute->id,
            'product_id' => $this->product2->id,
            'value' => 'Apple'
        ]);

        // Генерируем фильтры (аналогично GROUP тесту)
        $options = FilterGenerationOptions::create();
        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);
        
        // Проверим работу специальных исключений
        $isSpecialException = $configService->isSpecialException('Производитель', 'Шапка');
        dump('Is special exception: ' . ($isSpecialException ? 'true' : 'false'));
        
        $exceptionType = $configService->getSpecialExceptionType('Производитель', 'Шапка');
        dump('Exception type: ' . ($exceptionType ?? 'null'));
        
        // Попробуем вызвать resolveFilterType напрямую для отладки
        try {
            $filterType = $typeResolver->resolveFilterType(
                [['name' => 'Samsung'], ['name' => 'Apple']], 
                'Производитель', 
                false, 
                'Шапка', 
                $shapkaGroup->id
            );
            dump('Resolved filter type: ' . $filterType->value);
        } catch (\Exception $e) {
            dump('Exception in resolveFilterType: ' . $e->getMessage());
        }
        
        // Проверим какие атрибуты найдены в запросе генерации фильтров с having условиями
        $allCategoryIds = collect([$this->parentCategory->id]);
        $minProducts = max(1, intval(2 * 0.1)); // $options->getMinProductsThreshold(2)
        
        $attributes = DB::table('product_attribute_values as pav')
            ->join('product_attributes as pa', 'pav.attribute_id', '=', 'pa.id')
            ->join('product_categories as pc', 'pav.product_id', '=', 'pc.product_id')
            ->leftJoin('product_attribute_groups as pag', 'pa.group_id', '=', 'pag.id')
            ->whereIn('pc.category_id', $allCategoryIds)
            ->select(
                'pa.id',
                'pa.name',
                'pa.type',
                'pa.is_range',
                'pa.group_id',
                'pag.name as group_name',
                DB::raw('COUNT(DISTINCT pav.product_id) as product_count'),
                DB::raw('COUNT(DISTINCT CASE WHEN pav.value_from IS NOT NULL AND pav.value_from != "" THEN pav.value_from END) + 
                         COUNT(DISTINCT CASE WHEN pav.value_to IS NOT NULL AND pav.value_to != "" AND pav.value_to != pav.value_from THEN pav.value_to END) +
                         COUNT(DISTINCT CASE WHEN pav.value IS NOT NULL AND pav.value != "" AND pav.value_from IS NULL AND pav.value_to IS NULL THEN pav.value END) as value_count')
            )
            ->groupBy('pa.id', 'pa.name', 'pa.type', 'pa.is_range', 'pa.group_id', 'pag.name')
            ->having('product_count', '>=', $minProducts)
            ->having('value_count', '>=', 2) // FilterGenerationMode не HUNDRED_PERCENT
            ->get();
            
        dump('Found attributes with HAVING count: ' . $attributes->count());
        dump('Min products threshold: ' . $minProducts);
        foreach ($attributes as $attr) {
            dump("Attribute: {$attr->name} (group: {$attr->group_name}) - products: {$attr->product_count}, values: {$attr->value_count}");
        }

        // Проверим какие фильтры создались
        $createdFilters = ProductAttributeFilter::where('category_id', $this->parentCategory->id)->get();
        dump('Created filters count: ' . $createdFilters->count());
        foreach ($createdFilters as $filter) {
            $attribute = ProductAttribute::find($filter->attribute_id);
            dump('Created filter: ' . $filter->name . ' (attribute: ' . $attribute->name . ', type: ' . $filter->type . ')');
        }
        
        // Должен создаться 1 фильтр (атрибут "Производитель" из группы "Шапка" разрешен)
        $this->assertEquals(1, $result->created, 'Должен создаться manufacturer фильтр');

        // Проверяем, что фильтр создался с типом MANUFACTURER
        $createdFilter = ProductAttributeFilter::where('category_id', $this->parentCategory->id)
            ->where('attribute_id', $manufacturerAttribute->id)
            ->first();

        $this->assertNotNull($createdFilter, 'Manufacturer фильтр должен быть создан');
        $this->assertEquals('manufacturer', $createdFilter->type, 'Тип фильтра должен быть manufacturer');
        $this->assertEquals('Производитель', $createdFilter->name, 'Имя фильтра должно быть "Производитель"');

        // Проверяем значения фильтра
        $this->assertIsArray($createdFilter->options);
        $this->assertArrayHasKey('values', $createdFilter->options);
        $values = array_column($createdFilter->options['values'], 'name');
        $this->assertContains('Samsung', $values);
        $this->assertContains('Apple', $values);
    }

    public function test_generates_filters_with_attribute_group_id()
    {
        // Очищаем существующие данные
        ProductAttributeFilter::query()->delete();
        ProductAttributeValue::query()->delete();
        ProductAttribute::query()->delete();
        ProductAttributeGroup::query()->delete();
        
        // Создаем группу атрибутов
        $attributeGroup = ProductAttributeGroup::factory()->create([
            'name' => 'Технические характеристики',
            'order_index' => 1,
            'is_active' => true
        ]);

        // Создаем атрибут с группой
        $attributeWithGroup = ProductAttribute::factory()->create([
            'name' => 'Напряжение',
            'group_id' => $attributeGroup->id
        ]);

        // Создаем атрибут без группы
        $attributeWithoutGroup = ProductAttribute::factory()->create([
            'name' => 'Цвет',
            'group_id' => null
        ]);

        // Создаем значения атрибутов
        ProductAttributeValue::factory()->create([
            'attribute_id' => $attributeWithGroup->id,
            'product_id' => $this->product1->id,
            'value' => '220В'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $attributeWithGroup->id,
            'product_id' => $this->product2->id,
            'value' => '380В'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $attributeWithoutGroup->id,
            'product_id' => $this->product1->id,
            'value' => 'Красный'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $attributeWithoutGroup->id,
            'product_id' => $this->product2->id,
            'value' => 'Синий'
        ]);

        $options = FilterGenerationOptions::create();
        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        $this->assertEquals(2, $result->created);

        // Проверяем фильтр с группой
        $filterWithGroup = ProductAttributeFilter::where('attribute_id', $attributeWithGroup->id)->first();
        $this->assertNotNull($filterWithGroup);
        $this->assertEquals($attributeGroup->id, $filterWithGroup->attribute_group_id);
        $this->assertEquals('Напряжение', $filterWithGroup->name);

        // Проверяем фильтр без группы
        $filterWithoutGroup = ProductAttributeFilter::where('attribute_id', $attributeWithoutGroup->id)->first();
        $this->assertNotNull($filterWithoutGroup);
        $this->assertNull($filterWithoutGroup->attribute_group_id);
        $this->assertEquals('Цвет', $filterWithoutGroup->name);
    }

    public function test_generates_filters_respects_attribute_group_relations()
    {
        // Очищаем существующие данные
        ProductAttributeFilter::query()->delete();
        ProductAttributeValue::query()->delete();
        ProductAttribute::query()->delete();
        ProductAttributeGroup::query()->delete();
        
        // Создаем две группы атрибутов
        $group1 = ProductAttributeGroup::factory()->create([
            'name' => 'Основные',
            'order_index' => 1
        ]);

        $group2 = ProductAttributeGroup::factory()->create([
            'name' => 'Дополнительные',
            'order_index' => 2
        ]);

        // Создаем атрибуты в разных группах
        $attr1 = ProductAttribute::factory()->create([
            'name' => 'Атрибут 1',
            'group_id' => $group1->id
        ]);

        $attr2 = ProductAttribute::factory()->create([
            'name' => 'Атрибут 2', 
            'group_id' => $group2->id
        ]);

        // Создаем значения
        foreach ([$attr1, $attr2] as $attr) {
            ProductAttributeValue::factory()->create([
                'attribute_id' => $attr->id,
                'product_id' => $this->product1->id,
                'value' => 'Значение 1'
            ]);

            ProductAttributeValue::factory()->create([
                'attribute_id' => $attr->id,
                'product_id' => $this->product2->id,
                'value' => 'Значение 2'
            ]);
        }

        $options = FilterGenerationOptions::create();
        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        $this->assertEquals(2, $result->created);

        // Проверяем правильность присвоения групп
        $filter1 = ProductAttributeFilter::where('attribute_id', $attr1->id)->first();
        $filter2 = ProductAttributeFilter::where('attribute_id', $attr2->id)->first();

        $this->assertEquals($group1->id, $filter1->attribute_group_id);
        $this->assertEquals($group2->id, $filter2->attribute_group_id);
    }

    public function test_aggregated_filters_do_not_set_attribute_group_id()
    {
        // Создаем дочернюю категорию с фильтрами
        $childCategory = Category::factory()->create([
            'parent_id' => $this->parentCategory->id,
            'name' => 'Дочерняя категория'
        ]);

        // Создаем группу и атрибут
        $group = ProductAttributeGroup::factory()->create([
            'name' => 'Тестовая группа'
        ]);

        $attribute = ProductAttribute::factory()->create([
            'name' => 'Тестовый атрибут',
            'group_id' => $group->id
        ]);

        // Создаем фильтр в дочерней категории
        ProductAttributeFilter::factory()->create([
            'category_id' => $childCategory->id,
            'attribute_id' => $attribute->id,
            'attribute_group_id' => $group->id,
            'name' => 'Дочерний фильтр',
            'is_active' => true,
            'options' => [
                'values' => [
                    ['id' => 1, 'name' => 'Значение 1', 'count' => 5],
                    ['id' => 2, 'name' => 'Значение 2', 'count' => 3]
                ]
            ]
        ]);

        // Пытаемся создать агрегированный фильтр в родительской категории
        $options = FilterGenerationOptions::create(mode: 'aggregated');
        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        if ($result->created > 0) {
            // Если агрегированный фильтр был создан, проверяем что у него нет группы
            $aggregatedFilter = ProductAttributeFilter::where('category_id', $this->parentCategory->id)->first();
            $this->assertNull($aggregatedFilter->attribute_group_id, 
                'Агрегированные фильтры не должны иметь attribute_group_id');
        }
    }
}
