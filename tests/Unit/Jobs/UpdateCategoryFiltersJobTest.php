<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValueOptimized;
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
            'type' => 'select',
            'is_filterable' => true,
            'priority' => 10
        ]);

        $this->pressureAttribute = ProductAttribute::factory()->create([
            'name' => 'Рабочее давление',
            'type' => 'number',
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
        ProductAttributeValueOptimized::create([
            'product_id' => $this->product1->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        ProductAttributeValueOptimized::create([
            'product_id' => $this->product1->id,
            'attribute_id' => $this->pressureAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => '16',
            'meta_value_num' => 16.0,
            'unit' => 'бар',
        ]);

        ProductAttributeValueOptimized::create([
            'product_id' => $this->product2->id,
            'attribute_id' => $this->manufacturerAttribute->id,
            'category_id' => $this->category->id,
            'meta_value' => 'Festo',
        ]);

        ProductAttributeValueOptimized::create([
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
            'attribute_id' => 999, // несуществующий атрибут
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
            'type' => 'range',
            'is_filterable' => true,
        ]);

        ProductAttributeValueOptimized::create([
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

        ProductAttributeValueOptimized::create([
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
            'type' => 'text',
            'is_filterable' => false, // нефильтруемый
        ]);

        ProductAttributeValueOptimized::create([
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
        // Создаем атрибут с null значением
        ProductAttributeValueOptimized::create([
            'product_id' => $this->product1->id,
            'attribute_id' => $this->manufacturerAttribute->id,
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

        ProductAttributeValueOptimized::create([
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

    public function test_job_processes_large_datasets_in_chunks(): void
    {
        // Создаем много товаров и атрибутов для тестирования chunking
        $products = Product::factory(1500)->create([
            'category_id' => $this->category->id,
            'status' => true,
        ]);

        foreach ($products as $product) {
            ProductAttributeValueOptimized::create([
                'product_id' => $product->id,
                'attribute_id' => $this->manufacturerAttribute->id,
                'category_id' => $this->category->id,
                'meta_value' => 'Bulk Manufacturer',
            ]);
        }

        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();

        // Проверяем, что данные обработались корректно
        $cacheRecord = DB::table('category_filters_cache')
            ->where('category_id', $this->category->id)
            ->where('filter_value', 'Bulk Manufacturer')
            ->first();

        $this->assertNotNull($cacheRecord);
        $this->assertEquals(1500, $cacheRecord->products_count);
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
        // Мокаем DB::transaction для проверки, что используется транзакция
        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(function ($callback) {
                return $callback();
            });

        // Остальные методы DB должны работать как обычно
        DB::shouldReceive('table')->andReturn(DB::table('category_filters_cache'));

        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();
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
        $beforeJob = now();
        
        $job = new UpdateCategoryFiltersJob($this->category->id);
        $job->handle();
        
        $afterJob = now();

        $cacheRecord = DB::table('category_filters_cache')
            ->where('category_id', $this->category->id)
            ->first();

        $this->assertNotNull($cacheRecord->created_at);
        $this->assertNotNull($cacheRecord->updated_at);
        
        $createdAt = \Carbon\Carbon::parse($cacheRecord->created_at);
        $this->assertTrue($createdAt->between($beforeJob, $afterJob));
    }
}
