<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Jobs\UpdateCategoryFiltersJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProductAttributeValueTest extends TestCase
{
    use RefreshDatabase;

    private $product;
    private $category;
    private $attribute;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->category = Category::factory()->create([
            'name' => 'Test Category',
            'is_active' => true,
        ]);

        $this->product = Product::factory()->create([
            'category_id' => $this->category->id
        ]);

        $this->attribute = ProductAttribute::factory()->create([
            'name' => 'Производитель',
            'type' => 'select',
            'is_filterable' => true
        ]);
    }

    public function test_can_create_optimized_attribute_value(): void
    {
        $attributeValue = ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        $this->assertDatabaseHas('product_attribute_values_optimized', [
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        $this->assertEquals('Festo', $attributeValue->meta_value);
    }

    public function test_belongs_to_relationships(): void
    {
        $attributeValue = ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Test Value',
        ]);

        $this->assertInstanceOf(Product::class, $attributeValue->product);
        $this->assertEquals($this->product->id, $attributeValue->product->id);

        $this->assertInstanceOf(ProductAttribute::class, $attributeValue->attribute);
        $this->assertEquals($this->attribute->id, $attributeValue->attribute->id);

        $this->assertInstanceOf(Category::class, $attributeValue->category);
        $this->assertEquals($this->category->id, $attributeValue->category->id);
    }

    public function test_scopes_work_correctly(): void
    {
        $attributeValue1 = ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Value 1',
        ]);

        $otherProduct = Product::factory()->create(['category_id' => $this->category->id]);
        $attributeValue2 = ProductAttributeValue::create([
            'product_id' => $otherProduct->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Value 2',
        ]);

        // Тест scope ForProduct
        $result = ProductAttributeValue::forProduct($this->product->id)->get();
        $this->assertCount(1, $result);
        $this->assertEquals($attributeValue1->id, $result->first()->id);

        // Тест scope ForAttribute
        $result = ProductAttributeValue::forAttribute($this->attribute->id)->get();
        $this->assertCount(2, $result);

        // Тест scope ForCategory
        $result = ProductAttributeValue::forCategory($this->category->id)->get();
        $this->assertCount(2, $result);
    }

    public function test_set_value_with_text_type(): void
    {
        $attributeValue = new ProductAttributeValue([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
        ]);

        $attributeValue->setValue('Festo', 'text');

        $this->assertEquals('Festo', $attributeValue->meta_value);
        $this->assertNull($attributeValue->meta_value_num);
    }

    public function test_set_value_with_number_type(): void
    {
        $attributeValue = new ProductAttributeValue([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
        ]);

        $attributeValue->setValue('16', 'number', 'бар');

        $this->assertEquals('16', $attributeValue->meta_value);
        $this->assertEquals(16.0, $attributeValue->meta_value_num);
        $this->assertEquals('бар', $attributeValue->unit);
    }

    public function test_set_value_with_range_type(): void
    {
        $attributeValue = new ProductAttributeValue([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
        ]);

        $rangeValue = ['from' => 10, 'to' => 20];
        $attributeValue->setValue($rangeValue, 'range', '°C');

        $this->assertEquals('10 - 20', $attributeValue->meta_value);
        $this->assertEquals(10.0, $attributeValue->range_from);
        $this->assertEquals(20.0, $attributeValue->range_to);
        $this->assertEquals(15.0, $attributeValue->meta_value_num); // среднее значение
        $this->assertEquals('°C', $attributeValue->unit);
    }

    public function test_set_value_with_boolean_type(): void
    {
        $attributeValue = new ProductAttributeValue([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
        ]);

        $attributeValue->setValue(true, 'boolean');
        $this->assertEquals('Да', $attributeValue->meta_value);
        $this->assertEquals(1.0, $attributeValue->meta_value_num);

        $attributeValue->setValue(false, 'boolean');
        $this->assertEquals('Нет', $attributeValue->meta_value);
        $this->assertEquals(0.0, $attributeValue->meta_value_num);
    }

    public function test_set_value_with_date_type(): void
    {
        $attributeValue = new ProductAttributeValue([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
        ]);

        $date = '2024-01-15';
        $attributeValue->setValue($date, 'date');

        $this->assertEquals($date, $attributeValue->meta_value);
        $this->assertEquals($date, $attributeValue->meta_value_date->format('Y-m-d'));
    }

    public function test_get_display_value_for_text(): void
    {
        $attributeValue = ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        $this->assertEquals('Festo', $attributeValue->getDisplayValue());
    }

    public function test_get_display_value_for_number_with_unit(): void
    {
        $attributeValue = ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '16',
            'meta_value_num' => 16.0,
            'unit' => 'бар',
        ]);

        $this->assertEquals('16 бар', $attributeValue->getDisplayValue());
    }

    public function test_get_display_value_for_range(): void
    {
        $attributeValue = ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '10 - 20',
            'range_from' => 10.0,
            'range_to' => 20.0,
            'unit' => '°C',
        ]);

        $this->assertEquals('10 - 20 °C', $attributeValue->getDisplayValue());
    }

    public function test_get_raw_value_for_text(): void
    {
        $attributeValue = ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        $this->assertEquals('Festo', $attributeValue->getRawValue());
    }

    public function test_get_raw_value_for_number(): void
    {
        $attributeValue = ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '16',
            'meta_value_num' => 16.0,
        ]);

        $this->assertEquals(16.0, $attributeValue->getRawValue());
    }

    public function test_get_raw_value_for_range(): void
    {
        $attributeValue = ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'range_from' => 10.0,
            'range_to' => 20.0,
        ]);

        $result = $attributeValue->getRawValue();
        $this->assertIsArray($result);
        $this->assertEquals(10.0, $result['from']);
        $this->assertEquals(20.0, $result['to']);
    }

    public function test_is_in_range_for_number(): void
    {
        $attributeValue = ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value_num' => 15.0,
        ]);

        $this->assertTrue($attributeValue->isInRange(10, 20));
        $this->assertFalse($attributeValue->isInRange(20, 30));
    }

    public function test_is_in_range_for_range(): void
    {
        $attributeValue = ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'range_from' => 10.0,
            'range_to' => 20.0,
        ]);

        // Полное пересечение
        $this->assertTrue($attributeValue->isInRange(5, 25));
        // Частичное пересечение
        $this->assertTrue($attributeValue->isInRange(15, 25));
        // Без пересечения
        $this->assertFalse($attributeValue->isInRange(25, 30));
        $this->assertFalse($attributeValue->isInRange(1, 5));
    }

    public function test_triggers_cache_update_job_on_save(): void
    {
        Queue::fake();

        ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Test Value',
        ]);

        Queue::assertPushed(UpdateCategoryFiltersJob::class, function ($job) {
            $reflection = new \ReflectionClass($job);
            $property = $reflection->getProperty('categoryId');
            $property->setAccessible(true);
            return $property->getValue($job) === $this->category->id;
        });
    }

    public function test_triggers_cache_update_job_on_delete(): void
    {
        Queue::fake();

        $attributeValue = ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Test Value',
        ]);

        $attributeValue->delete();

        Queue::assertPushed(UpdateCategoryFiltersJob::class, function ($job) {
            $reflection = new \ReflectionClass($job);
            $property = $reflection->getProperty('categoryId');
            $property->setAccessible(true);
            return $property->getValue($job) === $this->category->id;
        });
    }

    public function test_casts_work_correctly(): void
    {
        $attributeValue = ProductAttributeValue::create([
            'product_id' => $this->product->id,
            'attribute_id' => $this->attribute->id,
            'category_id' => $this->category->id,
            'meta_value_num' => '16.5000',
            'range_from' => '10.2500',
            'range_to' => '20.7500',
            'meta_value_date' => '2024-01-15',
            'sort_order' => '5',
        ]);

        $this->assertEquals('16.5000', $attributeValue->meta_value_num);
        $this->assertEquals(16.5, (float) $attributeValue->meta_value_num);
        
        $this->assertEquals('10.2500', $attributeValue->range_from);
        $this->assertEquals(10.25, (float) $attributeValue->range_from);
        
        $this->assertEquals('20.7500', $attributeValue->range_to);
        $this->assertEquals(20.75, (float) $attributeValue->range_to);
        
        $this->assertInstanceOf(\Carbon\Carbon::class, $attributeValue->meta_value_date);
        
        $this->assertIsInt($attributeValue->sort_order);
        $this->assertEquals(5, $attributeValue->sort_order);
    }
}
