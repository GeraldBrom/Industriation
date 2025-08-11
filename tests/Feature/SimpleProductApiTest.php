<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Product;
use App\Models\Category;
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
            'category_id' => $this->category->id,
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'is_active' => true
        ]);

        $this->assertDatabaseHas('products', [
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'category_id' => $this->category->id
        ]);
    }

    public function test_product_model_relationships(): void
    {
        $product = Product::factory()->create([
            'category_id' => $this->category->id
        ]);

        // Проверяем что связь с категорией работает
        $this->assertInstanceOf(Category::class, $product->category);
        $this->assertEquals($this->category->id, $product->category->id);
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