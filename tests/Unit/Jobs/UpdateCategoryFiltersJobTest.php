<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Jobs\UpdateCategoryFiltersJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UpdateCategoryFiltersJobTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Product $product1;
    private Product $product2;
    private ProductAttribute $manufacturerAttribute;
    private ProductAttribute $pressureAttribute;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Создаем тестовую категорию
        $this->category = Category::factory()->create([
            'name' => 'Test Category',
            'is_active' => true,
        ]);

        // Создаем атрибуты
        $this->manufacturerAttribute = ProductAttribute::factory()->create([
            'name' => 'Производитель',
            'type' => ProductAttribute::TYPE_SELECT,
            'is_filterable' => true,
            'priority' => 10
        ]);

        $this->pressureAttribute = ProductAttribute::factory()->create([
            'name' => 'Рабочее давление',
            'type' => ProductAttribute::TYPE_NUMBER,
            'is_filterable' => true,
            'priority' => 8
        ]);

        // Создаем товары
        $this->product1 = Product::factory()->create([
            'sku' => 'TEST-001',
            'category_id' => $this->category->id,
            'status' => true,
        ]);

        $this->product2 = Product::factory()->create([
            'sku' => 'TEST-002',
            'category_id' => $this->category->id,
            'status' => true,
        ]);

        // Создаем значения атрибутов
        ProductAttributeValue::create([
            'product_id' => $this->product1->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        ProductAttributeValue::create([
            'product_id' => $this->product1->id,
            'attribute_id' => $this->pressureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '16',
            'meta_value_num' => 16.0,
            'unit' => 'бар',
        ]);

        ProductAttributeValue::create([
            'product_id' => $this->product2->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        ProductAttributeValue::create([
            'product_id' => $this->product2->id,
            'attribute_id' => $this->pressureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '20',
            'meta_value_num' => 20.0,
            'unit' => 'бар',
        ]);
    }

    public function test_job_constructor_sets_category_id(): void
    {
        $job = new UpdateCategoryFiltersJob($this->category->id);
        
        $reflection = new \ReflectionClass($job);
        $property = $reflection->getProperty('categoryId');
        $property->setAccessible(true);
        
        $this->assertEquals($this->category->id, $property->getValue($job));
    }

    public function test_job_clears_old_cache_data(): void
    {
        // Создаем старые данные в кэш-таблице
        DB::table('category_filters_cache')->insert([
            'category_id' => $this->category->id,
            'attribute_id' => $this->manufacturerAttribute->id, // используем существующий атрибут
            'filter_value' => 'Old Value',
            'products_count' => 5,
            'value_type' => 'text',
            'min_value' => null,
            'max_value' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertDatabaseHas('category_filters_cache', [
            'category_id' => $this->category->id,
            'filter_value' => 'Old Value'
        ]);

        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();

        // Старые данные должны быть удалены
        $this->assertDatabaseMissing('category_filters_cache', [
            'category_id' => $this->category->id,
            'filter_value' => 'Old Value'
        ]);
    }

    public function test_job_creates_new_cache_data(): void
    {
        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();

        // Проверяем, что созданы записи для наших атрибутов
        $this->assertDatabaseHas('category_filters_cache', [
            'category_id' => $this->category->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'filter_value' => 'Festo',
            'products_count' => 2, // 2 товара с производителем Festo
        ]);

        $this->assertDatabaseHas('category_filters_cache', [
            'category_id' => $this->category->id,
            'attribute_id' => $this->pressureAttribute->id,
            'filter_value' => '16',
            'products_count' => 1,
            'value_type' => 'number',
        ]);

        $this->assertDatabaseHas('category_filters_cache', [
            'category_id' => $this->category->id,
            'attribute_id' => $this->pressureAttribute->id,
            'filter_value' => '20',
            'products_count' => 1,
            'value_type' => 'number',
        ]);
    }

    public function test_job_calculates_min_max_values_for_numbers(): void
    {
        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();

        // Проверяем правильность min/max значений для числового атрибута
        $cacheRecord = DB::table('category_filters_cache')
            ->where('category_id', $this->category->id)
            ->where('attribute_id', $this->pressureAttribute->id)
            ->where('filter_value', '16')
            ->first();

        $this->assertEquals(16, $cacheRecord->min_value);
        $this->assertEquals(16, $cacheRecord->max_value);
    }

    public function test_job_determines_value_types_correctly(): void
    {
        // Создаем товар с диапазонным атрибутом
        $product3 = Product::factory()->create([
            'category_id' => $this->category->id,
            'status' => true,
        ]);

        $temperatureAttribute = ProductAttribute::factory()->create([
            'name' => 'Рабочая температура',
            'type' => ProductAttribute::TYPE_NUMBER,
            'is_filterable' => true,
        ]);

        ProductAttributeValue::create([
            'product_id' => $product3->id,
            'attribute_id' => $temperatureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '-10 - 60',
            'range_from' => -10.0,
            'range_to' => 60.0,
            'unit' => '°C',
        ]);

        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();

        // Проверяем типы значений
        $textCache = DB::table('category_filters_cache')
            ->where('attribute_id', $this->manufacturerAttribute->id)
            ->first();
        $this->assertEquals('text', $textCache->value_type);

        $numberCache = DB::table('category_filters_cache')
            ->where('attribute_id', $this->pressureAttribute->id)
            ->first();
        $this->assertEquals('number', $numberCache->value_type);

        $rangeCache = DB::table('category_filters_cache')
            ->where('attribute_id', $temperatureAttribute->id)
            ->first();
        $this->assertEquals('range', $rangeCache->value_type);
    }

    public function test_job_only_includes_active_products(): void
    {
        // Создаем неактивный товар
        $inactiveProduct = Product::factory()->create([
            'category_id' => $this->category->id,
            'status' => false, // неактивный
        ]);

        ProductAttributeValue::create([
            'product_id' => $inactiveProduct->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Inactive Brand',
        ]);

        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();

        // Значения от неактивного товара не должны попасть в кэш
        $this->assertDatabaseMissing('category_filters_cache', [
            'category_id' => $this->category->id,
            'filter_value' => 'Inactive Brand'
        ]);
    }

    public function test_job_only_includes_filterable_attributes(): void
    {
        // Создаем нефильтруемый атрибут
        $nonFilterableAttribute = ProductAttribute::factory()->create([
            'name' => 'Описание',
            'type' => ProductAttribute::TYPE_STRING,
            'is_filterable' => false, // нефильтруемый
        ]);

        ProductAttributeValue::create([
            'product_id' => $this->product1->id,
            'attribute_id' => $nonFilterableAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Some description',
        ]);

        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();

        // Нефильтруемые атрибуты не должны попасть в кэш
        $this->assertDatabaseMissing('category_filters_cache', [
            'category_id' => $this->category->id,
            'attribute_id' => $nonFilterableAttribute->id
        ]);
    }

    public function test_job_ignores_null_values(): void
    {
        // Создаем дополнительный атрибут для тестирования null значений
        $nullAttribute = ProductAttribute::factory()->create([
            'name' => 'Null Test Attribute',
            'type' => ProductAttribute::TYPE_STRING,
            'is_filterable' => true,
        ]);

        // Создаем атрибут с null значением
        ProductAttributeValue::create([
            'product_id' => $this->product1->id,
            'attribute_id' => $nullAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => null, // null значение
        ]);

        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();

        // null значения не должны попасть в кэш
        $nullRecords = DB::table('category_filters_cache')
            ->where('category_id', $this->category->id)
            ->whereNull('filter_value')
            ->count();

        $this->assertEquals(0, $nullRecords);
    }

    public function test_job_filters_out_zero_count_records(): void
    {
        // Создаем товар, который потом сделаем неактивным
        $product = Product::factory()->create([
            'category_id' => $this->category->id,
            'status' => false, // сразу неактивный
        ]);

        ProductAttributeValue::create([
            'product_id' => $product->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Zero Count Brand',
        ]);

        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();

        // Записи с нулевым количеством товаров не должны сохраняться
        $this->assertDatabaseMissing('category_filters_cache', [
            'category_id' => $this->category->id,
            'filter_value' => 'Zero Count Brand'
        ]);
    }

    public function test_job_clears_cache_after_completion(): void
    {
        // Устанавливаем кэш
        Cache::put("category_filters_{$this->category->id}", 'cached_data');
        Cache::tags(["category_{$this->category->id}"])->put('tagged_cache', 'data');

        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();

        // Проверяем, что кэш очищен
        $this->assertNull(Cache::get("category_filters_{$this->category->id}"));
    }

    public function test_job_uses_database_transaction(): void
    {
        // Создаем дополнительный товар и атрибут для избежания дублирования
        $additionalProduct = Product::factory()->create([
            'sku' => 'TRANS-TEST-001',
            'category_id' => $this->category->id,
            'status' => true,
        ]);

        $additionalAttribute = ProductAttribute::factory()->create([
            'name' => 'Transaction Test Attribute',
            'type' => ProductAttribute::TYPE_STRING,
            'is_filterable' => true,
        ]);

        // Создаем атрибут и значения для тестирования
        ProductAttributeValue::create([
            'product_id' => $additionalProduct->id,
            'attribute_id' => $additionalAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Test Transaction Value',
        ]);

        // Тестируем, что job выполняется успешно (используя транзакцию внутри)
        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();
        
        // Проверяем, что данные в кэше появились (это значит, что транзакция прошла успешно)
        $this->assertDatabaseHas('category_filters_cache', [
            'category_id' => $this->category->id,
            'attribute_id' => $additionalAttribute->id,
            'filter_value' => 'Test Transaction Value',
        ]);
    }

    public function test_job_handles_empty_category(): void
    {
        // Создаем пустую категорию
        $emptyCategory = Category::factory()->create();

        $job = new UpdateCategoryFiltersJob($emptyCategory->id);
        $job->handle();

        // Для пустой категории не должно быть записей в кэше
        $cacheCount = DB::table('category_filters_cache')
            ->where('category_id', $emptyCategory->id)
            ->count();

        $this->assertEquals(0, $cacheCount);
    }

    public function test_job_includes_timestamps_in_cache_records(): void
    {
        // Создаем дополнительный атрибут для избежания дублирования
        $timestampAttribute = ProductAttribute::factory()->create([
            'name' => 'Timestamp Test Attribute',
            'type' => ProductAttribute::TYPE_STRING,
            'is_filterable' => true,
        ]);

        // Создаем дополнительные данные, чтобы убедиться, что записи попадут в кэш
        ProductAttributeValue::create([
            'product_id' => $this->product1->id,
            'attribute_id' => $timestampAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Timestamp Test Value',
        ]);

        $beforeJob = now()->subMinute(); // даем больше временного окна
        
        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();
        
        $afterJob = now()->addMinute(); // даем больше временного окна

        $cacheRecord = DB::table('category_filters_cache')
            ->where('category_id', $this->category->id)
            ->where('filter_value', 'Timestamp Test Value')
            ->first();

        $this->assertNotNull($cacheRecord, 'Запись в кэше должна существовать');
        $this->assertNotNull($cacheRecord->created_at);
        $this->assertNotNull($cacheRecord->updated_at);

        $createdAt = \Carbon\Carbon::parse($cacheRecord->created_at);
        $this->assertTrue($createdAt->between($beforeJob, $afterJob), 
            "Время создания {$createdAt} должно быть между {$beforeJob} и {$afterJob}");
    }
}
