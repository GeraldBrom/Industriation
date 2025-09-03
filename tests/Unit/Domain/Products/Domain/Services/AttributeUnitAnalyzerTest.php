<?php

namespace Tests\Unit\Domain\Products\Domain\Services;

use App\Domain\Products\Domain\Services\AttributeUnitAnalyzer;
use App\Domain\Products\Domain\ValueObjects\FilterUnit;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class AttributeUnitAnalyzerTest extends TestCase
{
    use RefreshDatabase;

    private AttributeUnitAnalyzer $analyzer;
    private ProductAttribute $attribute;
    private Category $category1;
    private Category $category2;
    private Product $product1;
    private Product $product2;
    private Product $product3;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->analyzer = new AttributeUnitAnalyzer();
        
        // Создаем тестовые данные
        $this->attribute = ProductAttribute::factory()->create(['name' => 'Мощность']);
        $this->category1 = Category::factory()->create(['name' => 'Категория 1']);
        $this->category2 = Category::factory()->create(['name' => 'Категория 2']);
        
        $this->product1 = Product::factory()->create(['name' => 'Продукт 1']);
        $this->product2 = Product::factory()->create(['name' => 'Продукт 2']);
        $this->product3 = Product::factory()->create(['name' => 'Продукт 3']);
        
        // Привязываем продукты к категориям
        ProductCategory::factory()->create([
            'product_id' => $this->product1->id,
            'category_id' => $this->category1->id
        ]);
        ProductCategory::factory()->create([
            'product_id' => $this->product2->id,
            'category_id' => $this->category1->id
        ]);
        ProductCategory::factory()->create([
            'product_id' => $this->product3->id,
            'category_id' => $this->category2->id
        ]);
    }

    public function test_analyzes_consistent_units()
    {
        // Все продукты имеют одинаковую единицу измерения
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

        $categoryIds = collect([$this->category1->id]);
        $result = $this->analyzer->analyzeUnits($this->attribute->id, $categoryIds);

        $this->assertTrue($result->hasConsistentUnit);
        $this->assertEquals('Вт', $result->commonUnit->getValue());
        $this->assertEquals(2, $result->totalRecords);
    }

    public function test_analyzes_inconsistent_units()
    {
        // Продукты имеют разные единицы измерения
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
            'unit' => 'кВт',
            'value_from' => '1',
            'value_to' => null,
            'value' => '1 кВт'
        ]);

        $categoryIds = collect([$this->category1->id]);
        $result = $this->analyzer->analyzeUnits($this->attribute->id, $categoryIds);

        $this->assertFalse($result->hasConsistentUnit);
        $this->assertTrue($result->commonUnit->isEmpty());
        $this->assertEquals(2, $result->totalRecords);
    }

    public function test_analyzes_mixed_units_with_nulls()
    {
        // Один продукт с единицей, один без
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
            'unit' => null,
            'value_from' => '200',
            'value_to' => null,
            'value' => '200'
        ]);

        $categoryIds = collect([$this->category1->id]);
        $result = $this->analyzer->analyzeUnits($this->attribute->id, $categoryIds);

        $this->assertFalse($result->hasConsistentUnit);
        $this->assertTrue($result->commonUnit->isEmpty());
        $this->assertEquals(2, $result->totalRecords);
    }

    public function test_filters_by_category_ids()
    {
        // Создаем данные в разных категориях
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
            'product_id' => $this->product3->id, // в другой категории
            'unit' => 'кВт',
            'value_from' => '1',
            'value_to' => null,
            'value' => '1 кВт'
        ]);

        // Анализируем только первую категорию
        $categoryIds = collect([$this->category1->id]);
        $result = $this->analyzer->analyzeUnits($this->attribute->id, $categoryIds);

        $this->assertTrue($result->hasConsistentUnit);
        $this->assertEquals('Вт', $result->commonUnit->getValue());
        $this->assertEquals(1, $result->totalRecords);
    }

    public function test_can_be_range_type_when_all_have_range_values()
    {
        // Все продукты имеют value_from и value_to
        ProductAttributeValue::factory()->create([
            'attribute_id' => $this->attribute->id,
            'product_id' => $this->product1->id,
            'value_from' => '100',
            'value_to' => '200',
            'value' => '100-200 Вт'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $this->attribute->id,
            'product_id' => $this->product2->id,
            'value_from' => '150',
            'value_to' => '300',
            'value' => '150-300 Вт'
        ]);

        $categoryIds = collect([$this->category1->id]);
        $result = $this->analyzer->canBeRangeType($this->attribute->id, $categoryIds);

        $this->assertTrue($result);
    }

    public function test_cannot_be_range_type_when_some_missing_range_values()
    {
        // Один продукт без value_to
        ProductAttributeValue::factory()->create([
            'attribute_id' => $this->attribute->id,
            'product_id' => $this->product1->id,
            'value_from' => '100',
            'value_to' => '200',
            'value' => '100-200 Вт'
        ]);

        ProductAttributeValue::factory()->create([
            'attribute_id' => $this->attribute->id,
            'product_id' => $this->product2->id,
            'value_from' => '150',
            'value_to' => null, // отсутствует value_to
            'value' => '150 Вт'
        ]);

        $categoryIds = collect([$this->category1->id]);
        $result = $this->analyzer->canBeRangeType($this->attribute->id, $categoryIds);

        $this->assertFalse($result);
    }

    public function test_cannot_be_range_type_when_empty_range_values()
    {
        // Продукт с пустыми range значениями
        ProductAttributeValue::factory()->create([
            'attribute_id' => $this->attribute->id,
            'product_id' => $this->product1->id,
            'value_from' => '',
            'value_to' => '',
            'value' => 'Не указано'
        ]);

        $categoryIds = collect([$this->category1->id]);
        $result = $this->analyzer->canBeRangeType($this->attribute->id, $categoryIds);

        $this->assertFalse($result);
    }

    public function test_handles_empty_category_list()
    {
        $categoryIds = collect([]);
        $result = $this->analyzer->analyzeUnits($this->attribute->id, $categoryIds);

        $this->assertFalse($result->hasConsistentUnit);
        $this->assertTrue($result->commonUnit->isEmpty());
        $this->assertEquals(0, $result->totalRecords);
    }

    public function test_handles_nonexistent_attribute()
    {
        $categoryIds = collect([$this->category1->id]);
        $result = $this->analyzer->analyzeUnits(99999, $categoryIds);

        $this->assertFalse($result->hasConsistentUnit);
        $this->assertTrue($result->commonUnit->isEmpty());
        $this->assertEquals(0, $result->totalRecords);
    }
}
