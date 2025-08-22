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

    public function test_job_constructor_sets_category_id(): void
    {
        $categoryId = 1;
        $job = new UpdateCategoryFiltersJob($categoryId);
        
        $reflection = new \ReflectionClass($job);
        $property = $reflection->getProperty('categoryId');
        $property->setAccessible(true);
        
        $this->assertEquals($categoryId, $property->getValue($job));
    }

    public function test_job_clears_old_cache_data(): void
    {
        $categoryId = 1;
        
        // Создаем тестовые данные в базе  
        Category::create(['id' => $categoryId, 'name' => 'Test', 'slug' => 'test', 'is_active' => true]);
        $attribute = ProductAttribute::create([
            'name' => 'Test Attr',
            'type' => 'select',
            'is_filterable' => true,
            'is_range' => false,
            'priority' => 10
        ]);
        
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
        $categoryId = 2;
        
        // Создаем тестовые данные
        $category = Category::create(['id' => $categoryId, 'name' => 'Test', 'slug' => 'test', 'is_active' => true]);
        $attribute = ProductAttribute::create([
            'name' => 'Производитель',
            'type' => 'select',
            'is_filterable' => true,
            'is_range' => false,
            'priority' => 10
        ]);

        $product1 = Product::create([
            'sku' => 'TEST-001',
            'sku_org' => 'ORG-001',
            'vat_rate' => 0.20,
            'price' => 100.00,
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
            'sku_org' => 'ORG-002',
            'vat_rate' => 0.20,
            'price' => 200.00,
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

    public function test_job_handles_empty_category(): void
    {
        // Создаем пустую категорию
        $categoryId = 999;
        Category::create(['id' => $categoryId, 'name' => 'Empty', 'slug' => 'empty', 'is_active' => true]);

        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();

        // Для пустой категории не должно быть записей в кэше
        $cacheCount = DB::table('category_filters_cache')
            ->where('category_id', $categoryId)
            ->count();

        $this->assertEquals(0, $cacheCount);
    }

    public function test_job_only_includes_active_products(): void
    {
        $categoryId = 3;
        
        // Создаем тестовые данные
        Category::create(['id' => $categoryId, 'name' => 'Test', 'slug' => 'test', 'is_active' => true]);
        $attribute = ProductAttribute::create([
            'name' => 'Производитель',
            'type' => 'select',
            'is_filterable' => true,
            'is_range' => false,
            'priority' => 10
        ]);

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

        // Связываем товар с категорией
        ProductCategory::create([
            'product_id' => $inactiveProduct->id,
            'category_id' => $categoryId,
            'is_primary' => true,
        ]);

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
        $categoryId = 4;
        
        // Создаем тестовые данные
        Category::create(['id' => $categoryId, 'name' => 'Test', 'slug' => 'test', 'is_active' => true]);
        
        // Создаем нефильтруемый атрибут
        $nonFilterableAttribute = ProductAttribute::create([
            'name' => 'Описание',
            'type' => 'string',
            'is_filterable' => false, // нефильтруемый
            'is_range' => false,
            'priority' => 10
        ]);

        $product = Product::create([
            'sku' => 'TEST-001',
            'sku_org' => 'ORG-001',
            'vat_rate' => 0.20,
            'price' => 100.00,
            'quantity' => 10,
            'quantity_remote' => 5,
            'status' => true,
            'is_active' => true,
            'is_featured' => false,
            'views_count' => 0,
            'sales_count' => 0,
            'sort_order' => 0,
        ]);

        ProductCategory::create([
            'product_id' => $product->id,
            'category_id' => $categoryId,
            'is_primary' => true,
        ]);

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

    public function test_job_clears_cache_after_completion(): void
    {
        $categoryId = 5;
        
        // Устанавливаем кэш
        Cache::put("category_filters_{$categoryId}", 'cached_data');

        $job = new UpdateCategoryFiltersJob($categoryId);
        $job->handle();

        // Проверяем, что кэш очищен
        $this->assertNull(Cache::get("category_filters_{$categoryId}"));
    }
}