<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SimpleProductApiTest extends TestCase
{
    use RefreshDatabase;

    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Создаем тестовую категорию
        $this->category = Category::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_active' => true,
        ]);
    }

    public function test_products_endpoint_exists(): void
    {
        $response = $this->getJson('/api/products');
        
        // Проверяем что эндпоинт отвечает (может быть 200 или ошибка, но не 404)
        $this->assertNotEquals(404, $response->getStatusCode());
    }

    public function test_can_create_products_with_factory(): void
    {
        $product = Product::factory()->create([
            'sku' => 'TEST-001',
            'sku_org' => 'TESTORG-001',
            'is_active' => true
        ]);
        
        // Создаем связь с категорией
        ProductCategory::create([
            'product_id' => $product->id,
            'category_id' => $this->category->id,
            'is_primary' => true,
        ]);

        $this->assertDatabaseHas('products', [
            'sku' => 'TEST-001'
        ]);
        
        $this->assertDatabaseHas('product_categories', [
            'product_id' => $product->id,
            'category_id' => $this->category->id
        ]);
    }

    public function test_product_model_relationships(): void
    {
        $product = Product::factory()->create();
        
        // Создаем связь с категорией
        ProductCategory::create([
            'product_id' => $product->id,
            'category_id' => $this->category->id,
            'is_primary' => true,
        ]);

        // Проверяем что связь с категориями работает
        $this->assertCount(1, $product->categories);
        $this->assertEquals($this->category->id, $product->categories->first()->id);
    }

    public function test_category_factory_works(): void
    {
        $category = Category::factory()->create([
            'name' => 'Electronics',
            'is_active' => true
        ]);

        $this->assertDatabaseHas('categories', [
            'name' => 'Electronics',
            'is_active' => true
        ]);
    }
} 