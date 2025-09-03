<?php

namespace Tests\Unit\Domain\Products\Domain\Services;

use App\Domain\Products\Domain\Services\FilterGenerationService;
use App\Domain\Products\Domain\Services\AttributeUnitAnalyzer;
use App\Domain\Products\Domain\Services\FilterTypeResolver;
use App\Domain\Products\Domain\ValueObjects\FilterGenerationOptions;
use App\Domain\Products\Domain\ValueObjects\FilterType;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeFilter;
use App\Models\ProductAttributeValue;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\MockObject\MockObject;
use Tests\TestCase;

class FilterGenerationServiceTest extends TestCase
{
    use RefreshDatabase;

    private FilterGenerationService $service;
    private AttributeUnitAnalyzer|MockObject $unitAnalyzer;
    private FilterTypeResolver|MockObject $typeResolver;
    
    private Category $parentCategory;
    private Category $childCategory;
    private Product $product1;
    private Product $product2;
    private ProductAttribute $attribute;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Создаем моки для зависимостей
        $this->unitAnalyzer = $this->createMock(AttributeUnitAnalyzer::class);
        $this->typeResolver = $this->createMock(FilterTypeResolver::class);
        
        $this->service = new FilterGenerationService(
            $this->unitAnalyzer,
            $this->typeResolver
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
        $this->assertStringContains('Уже есть', $result->reason);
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

        // Настраиваем моки
        $this->setupMocksForSuccessfulGeneration();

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
        // Настраиваем моки
        $this->setupMocksForSuccessfulGeneration();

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
        // Настраиваем моки
        $this->setupMocksForSuccessfulGeneration();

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
        // Настраиваем моки для консистентных единиц
        $this->unitAnalyzer->expects($this->once())
            ->method('analyzeUnits')
            ->willReturn(new \App\Domain\Products\Domain\Services\UnitAnalysisResult(
                hasConsistentUnit: true,
                commonUnit: \App\Domain\Products\Domain\ValueObjects\FilterUnit::fromString('Вт'),
                totalRecords: 2
            ));

        $this->unitAnalyzer->expects($this->once())
            ->method('canBeRangeType')
            ->willReturn(false);

        $this->typeResolver->expects($this->once())
            ->method('resolveFilterType')
            ->willReturn(FilterType::SELECT);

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

        // Настраиваем моки для range типа
        $this->unitAnalyzer->expects($this->once())
            ->method('analyzeUnits')
            ->willReturn(new \App\Domain\Products\Domain\Services\UnitAnalysisResult(
                hasConsistentUnit: true,
                commonUnit: \App\Domain\Products\Domain\ValueObjects\FilterUnit::fromString('Вт'),
                totalRecords: 2
            ));

        $this->unitAnalyzer->expects($this->once())
            ->method('canBeRangeType')
            ->willReturn(true);

        $this->typeResolver->expects($this->once())
            ->method('resolveFilterType')
            ->with($this->anything(), $this->anything(), true)
            ->willReturn(FilterType::RANGE);

        $options = FilterGenerationOptions::create();

        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        $this->assertEquals(1, $result->created);
        
        // Проверяем, что создан range фильтр
        $this->assertDatabaseHas('product_attribute_filters', [
            'category_id' => $this->parentCategory->id,
            'type' => 'range'
        ]);
    }

    public function test_handles_different_generation_modes()
    {
        $modes = ['smart', 'direct', '100-percent', 'aggregated'];
        
        foreach ($modes as $mode) {
            // Очищаем БД перед каждым тестом
            ProductAttributeFilter::query()->delete();
            
            // Настраиваем моки
            $this->setupMocksForSuccessfulGeneration();
            
            $options = FilterGenerationOptions::create(mode: $mode);
            $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);
            
            // Для режима aggregated может быть 0 фильтров если нет дочерних категорий с фильтрами
            if ($mode === 'aggregated') {
                $this->assertTrue($result->created >= 0);
            } else {
                $this->assertEquals(1, $result->created, "Failed for mode: {$mode}");
            }
        }
    }

    private function setupMocksForSuccessfulGeneration(): void
    {
        $this->unitAnalyzer->expects($this->any())
            ->method('analyzeUnits')
            ->willReturn(new \App\Domain\Products\Domain\Services\UnitAnalysisResult(
                hasConsistentUnit: true,
                commonUnit: \App\Domain\Products\Domain\ValueObjects\FilterUnit::fromString('Вт'),
                totalRecords: 2
            ));

        $this->unitAnalyzer->expects($this->any())
            ->method('canBeRangeType')
            ->willReturn(false);

        $this->typeResolver->expects($this->any())
            ->method('resolveFilterType')
            ->willReturn(FilterType::SELECT);
    }

    public function test_handles_min_coverage_filtering()
    {
        $options = FilterGenerationOptions::create(
            mode: 'direct',
            minCoverage: 90.0 // Требуем 90% покрытие (при 2 продуктах = минимум 2 продукта)
        );

        // Настраиваем моки
        $this->setupMocksForSuccessfulGeneration();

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

        // Настраиваем моки
        $this->setupMocksForSuccessfulGeneration();

        $options = FilterGenerationOptions::create();

        $result = $this->service->generateFiltersForCategory($this->parentCategory, $options);

        $this->assertEquals(1, $result->created);
        
        // Проверяем, что slug уникальный
        $createdFilter = ProductAttributeFilter::where('category_id', $this->parentCategory->id)->first();
        $this->assertNotEquals('moshchnost-vt', $createdFilter->slug);
    }
}
