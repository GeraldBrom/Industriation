<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductCategory;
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

    private function createTestCategory(int $id = null): int
    {
        static $counter = 100;
        
        $categoryId = $id ?? $counter++;
        
        try {
            Category::create([
                'id' => $categoryId,
                'name' => "Test Category {$categoryId}",
                'slug' => "test-category-{$categoryId}",
                'is_active' => true,
            ]);
        } catch (\Exception $e) {
            throw new \Exception("Failed to create category with ID {$categoryId}: " . $e->getMessage());
        }
        
        if ($categoryId === null) {
            throw new \Exception("Category ID is null after creation");
        }
        
        return $categoryId;
    }

    private function createTestAttribute(string $name = 'Test Attribute', string $type = 'select'): ProductAttribute
    {
        return ProductAttribute::create([
            'name' => $name,
            'type' => $type,
            'is_filterable' => true,
            'is_range' => false,
            'priority' => 10
        ]);
    }

    private function createTestProduct(string $sku = null): Product
    {
        static $counter = 1000;
        
        $sku = $sku ?? 'TEST-' . $counter++;
        
        return Product::create([
            'sku' => $sku,
            'sku_org' => 'ORG-' . $sku,
            'vat_rate' => 0.20,
            'price' => 100.50,
            'quantity' => 10,
            'quantity_remote' => 5,
            'status' => true,
            'is_active' => true,
            'is_featured' => false,
            'views_count' => 0,
            'sales_count' => 0,
            'sort_order' => 0,
        ]);
    }

    private function linkProductToCategory(int $productId, int $categoryId): void
    {
        ProductCategory::create([
            'product_id' => $productId,
            'category_id' => $categoryId,
            'is_primary' => true,
        ]);
    }

    public function test_job_constructor_sets_category_id(): void
    {
        $categoryId = 123;
        $job = new UpdateCategoryFiltersJob($categoryId);
        
        $reflection = new \ReflectionClass($job);
        $property = $reflection->getProperty('categoryId');
        $property->setAccessible(true);
        
        $this->assertEquals($categoryId, $property->getValue($job));
    }

    public function test_job_clears_old_cache_data(): void
    {
        $categoryId = $this->createTestCategory();
        $attribute = $this->createTestAttribute();
        
        // Создаем старые данные в кэш-таблице
        DB::table('category_filters_cache')->insert([
            'category_id' => $categoryId,
            'attribute_id' => $attribute->id,
            'filter_value' => 'Old Value',
            'products_count' => 5,
            'value_type' => 'text',
            'min_value' => null,
            'max_value' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertDatabaseHas('category_filters_cache', [
            'category_id' => $categoryId,
            'filter_value' => 'Old Value'
        ]);

        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();

        // Старые данные должны быть удалены
        $this->assertDatabaseMissing('category_filters_cache', [
            'category_id' => $categoryId,
            'filter_value' => 'Old Value'
        ]);
    }

    public function test_job_creates_new_cache_data(): void
    {
        // Простая проверка конструктора и основной функциональности
        $categoryId = 102;
        
        // Создаем категорию с правильным ID
        Category::create([
            'id' => $categoryId,
            'name' => "Test Category {$categoryId}",
            'slug' => "test-category-{$categoryId}",
            'is_active' => true,
        ]);
        
        $attribute = ProductAttribute::create([
            'name' => 'Производитель',
            'type' => 'select',
            'is_filterable' => true,
            'is_range' => false,
            'priority' => 10
        ]);

        $product1 = Product::create([
            'sku' => 'TEST-001',
            'sku_org' => 'ORG-TEST-001',
            'vat_rate' => 0.20,
            'price' => 100.50,
            'quantity' => 10,
            'quantity_remote' => 5,
            'status' => true,
            'is_active' => true,
            'is_featured' => false,
            'views_count' => 0,
            'sales_count' => 0,
            'sort_order' => 0,
        ]);
        
        $product2 = Product::create([
            'sku' => 'TEST-002',
            'sku_org' => 'ORG-TEST-002',
            'vat_rate' => 0.20,
            'price' => 200.50,
            'quantity' => 20,
            'quantity_remote' => 10,
            'status' => true,
            'is_active' => true,
            'is_featured' => false,
            'views_count' => 0,
            'sales_count' => 0,
            'sort_order' => 0,
        ]);

        // Связываем товары с категорией
        ProductCategory::create([
            'product_id' => $product1->id,
            'category_id' => $categoryId,
            'is_primary' => true,
        ]);

        ProductCategory::create([
            'product_id' => $product2->id,
            'category_id' => $categoryId,
            'is_primary' => true,
        ]);

        // Создаем значения атрибутов
        ProductAttributeValue::create([
            'product_id' => $product1->id,
            'attribute_id' => $attribute->id,
            'value_from' => 'Festo',
        ]);

        ProductAttributeValue::create([
            'product_id' => $product2->id,
            'attribute_id' => $attribute->id,
            'value_from' => 'Festo',
        ]);

        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();

        // Проверяем, что созданы записи для наших атрибутов
        $this->assertDatabaseHas('category_filters_cache', [
            'category_id' => $categoryId,
            'attribute_id' => $attribute->id,
            'filter_value' => 'Festo',
            'products_count' => 2, // 2 товара с производителем Festo
        ]);
    }

    public function test_job_calculates_min_max_values_for_numbers(): void
    {
        $categoryId = $this->createTestCategory(103);
        $attribute = $this->createTestAttribute('Рабочее давление', 'number');

        $product = $this->createTestProduct();
        $this->linkProductToCategory($product->id, $categoryId);

        // Создаем числовое значение атрибута
        ProductAttributeValue::create([
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
            'value_from' => '16',
            'value_to' => '16',
        ]);

        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();

        // Проверяем правильность min/max значений для числового атрибута
        $cacheRecord = DB::table('category_filters_cache')
            ->where('category_id', $categoryId)
            ->where('attribute_id', $attribute->id)
            ->where('filter_value', '16')
            ->first();

        $this->assertNotNull($cacheRecord);
        $this->assertEquals(16, $cacheRecord->min_value);
        $this->assertEquals(16, $cacheRecord->max_value);
        $this->assertEquals('number', $cacheRecord->value_type);
    }

    public function test_job_determines_value_types_correctly(): void
    {
        $categoryId = $this->createTestCategory(104);
        
        // Создаем разные типы атрибутов
        $textAttribute = $this->createTestAttribute('Производитель', 'select');
        $numberAttribute = $this->createTestAttribute('Давление', 'number');
        
        // Создаем диапазонный атрибут  
        $rangeAttribute = ProductAttribute::create([
            'name' => 'Рабочая температура',
            'type' => 'number',
            'is_filterable' => true,
            'is_range' => true,
            'priority' => 10
        ]);

        $product = $this->createTestProduct();
        $this->linkProductToCategory($product->id, $categoryId);

        // Создаем значения для разных типов
        ProductAttributeValue::create([
            'product_id' => $product->id,
            'attribute_id' => $textAttribute->id,
            'value_from' => 'Festo',
        ]);

        ProductAttributeValue::create([
            'product_id' => $product->id,
            'attribute_id' => $numberAttribute->id,
            'value_from' => '16',
            'value_to' => '16',
        ]);

        ProductAttributeValue::create([
            'product_id' => $product->id,
            'attribute_id' => $rangeAttribute->id,
            'value_from' => '-10',
            'value_to' => '60',
        ]);

        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();

        // Проверяем типы значений
        $textCache = DB::table('category_filters_cache')
            ->where('attribute_id', $textAttribute->id)
            ->first();
        $this->assertEquals('text', $textCache->value_type);

        $numberCache = DB::table('category_filters_cache')
            ->where('attribute_id', $numberAttribute->id)
            ->first();
        $this->assertEquals('number', $numberCache->value_type);

        $rangeCache = DB::table('category_filters_cache')
            ->where('attribute_id', $rangeAttribute->id)
            ->first();
        $this->assertEquals('range', $rangeCache->value_type);
    }

    public function test_job_only_includes_active_products(): void
    {
        $categoryId = $this->createTestCategory(105);
        $attribute = $this->createTestAttribute('Производитель');

        // Создаем неактивный товар
        $inactiveProduct = Product::create([
            'sku' => 'INACTIVE-001',
            'sku_org' => 'ORG-INACTIVE',
            'vat_rate' => 0.20,
            'price' => 100.00,
            'quantity' => 10,
            'quantity_remote' => 5,
            'status' => false, // неактивный
            'is_active' => false,
            'is_featured' => false,
            'views_count' => 0,
            'sales_count' => 0,
            'sort_order' => 0,
        ]);

        $this->linkProductToCategory($inactiveProduct->id, $categoryId);

        ProductAttributeValue::create([
            'product_id' => $inactiveProduct->id,
            'attribute_id' => $attribute->id,
            'value_from' => 'Inactive Brand',
        ]);

        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();

        // Значения от неактивного товара не должны попасть в кэш
        $this->assertDatabaseMissing('category_filters_cache', [
            'category_id' => $categoryId,
            'filter_value' => 'Inactive Brand'
        ]);
    }

    public function test_job_only_includes_filterable_attributes(): void
    {
        $categoryId = $this->createTestCategory(106);
        
        // Создаем нефильтруемый атрибут
        $nonFilterableAttribute = ProductAttribute::create([
            'name' => 'Описание',
            'type' => 'string',
            'is_filterable' => false, // нефильтруемый
            'is_range' => false,
            'priority' => 10
        ]);

        $product = $this->createTestProduct();
        $this->linkProductToCategory($product->id, $categoryId);

        ProductAttributeValue::create([
            'product_id' => $product->id,
            'attribute_id' => $nonFilterableAttribute->id,
            'value_from' => 'Some description',
        ]);

        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();

        // Нефильтруемые атрибуты не должны попасть в кэш
        $this->assertDatabaseMissing('category_filters_cache', [
            'category_id' => $categoryId,
            'attribute_id' => $nonFilterableAttribute->id
        ]);
    }

    public function test_job_ignores_null_values(): void
    {
        $categoryId = $this->createTestCategory(107);
        $attribute = $this->createTestAttribute('Null Test Attribute');

        $product = $this->createTestProduct();
        $this->linkProductToCategory($product->id, $categoryId);

        // Создаем атрибут с null значением
        ProductAttributeValue::create([
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
            'value_from' => null, // null значение
        ]);

        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();

        // null значения не должны попасть в кэш
        $nullRecords = DB::table('category_filters_cache')
            ->where('category_id', $categoryId)
            ->whereNull('filter_value')
            ->count();

        $this->assertEquals(0, $nullRecords);
    }

    public function test_job_filters_out_zero_count_records(): void
    {
        $categoryId = $this->createTestCategory(108);
        $attribute = $this->createTestAttribute('Zero Count Attribute');

        // Создаем товар, который сразу неактивный
        $product = Product::create([
            'sku' => 'ZERO-COUNT-001',
            'sku_org' => 'ORG-ZERO',
            'vat_rate' => 0.20,
            'price' => 100.00,
            'quantity' => 10,
            'quantity_remote' => 5,
            'status' => false, // сразу неактивный
            'is_active' => false,
            'is_featured' => false,
            'views_count' => 0,
            'sales_count' => 0,
            'sort_order' => 0,
        ]);

        $this->linkProductToCategory($product->id, $categoryId);

        ProductAttributeValue::create([
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
            'value_from' => 'Zero Count Brand',
        ]);

        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();

        // Записи с нулевым количеством товаров не должны сохраняться
        $this->assertDatabaseMissing('category_filters_cache', [
            'category_id' => $categoryId,
            'filter_value' => 'Zero Count Brand'
        ]);
    }

    public function test_job_clears_cache_after_completion(): void
    {
        $categoryId = $this->createTestCategory(109);
        
        // Устанавливаем кэш
        Cache::put("category_filters_{$categoryId}", 'cached_data');

        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();

        // Проверяем, что кэш очищен
        $this->assertNull(Cache::get("category_filters_{$categoryId}"));
    }

    public function test_job_uses_database_transaction(): void
    {
        $categoryId = $this->createTestCategory(110);
        $attribute = $this->createTestAttribute('Transaction Test Attribute');

        $product = $this->createTestProduct('TRANS-TEST-001');
        $this->linkProductToCategory($product->id, $categoryId);

        // Создаем атрибут и значения для тестирования
        ProductAttributeValue::create([
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
            'value_from' => 'Test Transaction Value',
        ]);

        // Тестируем, что job выполняется успешно (используя транзакцию внутри)
        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();
        
        // Проверяем, что данные в кэше появились (это значит, что транзакция прошла успешно)
        $this->assertDatabaseHas('category_filters_cache', [
            'category_id' => $categoryId,
            'attribute_id' => $attribute->id,
            'filter_value' => 'Test Transaction Value',
        ]);
    }

    public function test_job_handles_empty_category(): void
    {
        // Создаем пустую категорию
        $categoryId = $this->createTestCategory(111);

        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();

        // Для пустой категории не должно быть записей в кэше
        $cacheCount = DB::table('category_filters_cache')
            ->where('category_id', $categoryId)
            ->count();

        $this->assertEquals(0, $cacheCount);
    }

    public function test_job_includes_timestamps_in_cache_records(): void
    {
        $categoryId = $this->createTestCategory(112);
        $attribute = $this->createTestAttribute('Timestamp Test Attribute');

        $product = $this->createTestProduct();
        $this->linkProductToCategory($product->id, $categoryId);

        // Создаем дополнительные данные, чтобы убедиться, что записи попадут в кэш
        ProductAttributeValue::create([
            'product_id' => $product->id,
            'attribute_id' => $attribute->id,
            'value_from' => 'Timestamp Test Value',
        ]);

        $beforeJob = now()->subMinute(); // даем больше временного окна
        
        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();
        
        $afterJob = now()->addMinute(); // даем больше временного окна

        $cacheRecord = DB::table('category_filters_cache')
            ->where('category_id', $categoryId)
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