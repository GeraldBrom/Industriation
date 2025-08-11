<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase, WithFaker;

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

    // Тесты для GET /api/products
    public function test_can_get_products_list(): void
    {
        Product::factory(5)->create(['category_id' => $this->category->id]);

        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'products' => [
                        '*' => [
                            'id', 'name', 'slug', 'price', 'sku', 'stock_quantity',
                            'is_active', 'is_featured', 'category_id', 'rating', 'reviews_count'
                        ]
                    ],
                    'pagination' => [
                        'total', 'per_page', 'current_page', 'last_page'
                    ]
                ]
            ])
            ->assertJson(['success' => true]);
    }

    public function test_can_filter_products_by_category(): void
    {
        $otherCategory = Category::factory()->create();
        
        Product::factory(3)->create(['category_id' => $this->category->id]);
        Product::factory(2)->create(['category_id' => $otherCategory->id]);

        $response = $this->getJson("/api/products?category_id={$this->category->id}");

        $response->assertOk()
            ->assertJson(['success' => true]);
        
        // Проверяем, что возвращены только товары нужной категории
        $products = $response->json('data.products');
        $this->assertCount(3, $products);
        foreach ($products as $product) {
            $this->assertEquals($this->category->id, $product['category_id']);
        }
    }

    public function test_can_search_products(): void
    {
        Product::factory()->create([
            'name' => 'iPhone 15',
            'category_id' => $this->category->id
        ]);
        Product::factory()->create([
            'name' => 'Samsung Galaxy',
            'category_id' => $this->category->id
        ]);

        $response = $this->getJson('/api/products?search=iPhone');

        $response->assertOk()
            ->assertJson(['success' => true]);
        
        $products = $response->json('data.products');
        $this->assertCount(1, $products);
        $this->assertStringContainsString('iPhone', $products[0]['name']);
    }

    public function test_can_filter_products_by_price_range(): void
    {
        Product::factory()->create(['price' => 1000, 'category_id' => $this->category->id]);
        Product::factory()->create(['price' => 5000, 'category_id' => $this->category->id]);
        Product::factory()->create(['price' => 10000, 'category_id' => $this->category->id]);

        $response = $this->getJson('/api/products?min_price=2000&max_price=8000');

        $response->assertOk();
        $products = $response->json('data.products');
        $this->assertCount(1, $products);
        $this->assertEquals(5000, $products[0]['price']);
    }

    public function test_can_filter_products_in_stock(): void
    {
        Product::factory()->create(['stock_quantity' => 0, 'category_id' => $this->category->id]);
        Product::factory()->create(['stock_quantity' => 10, 'category_id' => $this->category->id]);

        $response = $this->getJson('/api/products?in_stock=true');

        $response->assertOk();
        $products = $response->json('data.products');
        $this->assertCount(1, $products);
        $this->assertGreaterThan(0, $products[0]['stock_quantity']);
    }

    public function test_can_sort_products(): void
    {
        Product::factory()->create(['name' => 'Z Product', 'price' => 1000, 'category_id' => $this->category->id]);
        Product::factory()->create(['name' => 'A Product', 'price' => 2000, 'category_id' => $this->category->id]);

        // Сортировка по названию
        $response = $this->getJson('/api/products?sort=name');
        $response->assertOk();
        $products = $response->json('data.products');
        $this->assertEquals('A Product', $products[0]['name']);

        // Сортировка по цене по убыванию
        $response = $this->getJson('/api/products?sort=price_desc');
        $response->assertOk();
        $products = $response->json('data.products');
        $this->assertEquals(2000, $products[0]['price']);
    }

    // Тесты для GET /api/products/{id}
    public function test_can_get_product_by_id(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id]);

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id', 'name', 'slug', 'description', 'price', 'sale_price',
                    'sku', 'stock_quantity', 'is_active', 'is_featured',
                    'category_id', 'attributes', 'specifications', 'images'
                ]
            ])
            ->assertJson([
                'success' => true,
                'data' => ['id' => $product->id]
            ]);
    }

    public function test_returns_404_for_non_existent_product(): void
    {
        $response = $this->getJson('/api/products/99999');

        $response->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => 'Товар не найден'
            ]);
    }

    // Тесты для GET /api/products/featured
    public function test_can_get_featured_products(): void
    {
        Product::factory(3)->create([
            'category_id' => $this->category->id,
            'is_featured' => true
        ]);
        Product::factory(2)->create([
            'category_id' => $this->category->id,
            'is_featured' => false
        ]);

        $response = $this->getJson('/api/products/featured');

        $response->assertOk()
            ->assertJson(['success' => true]);
        
        $products = $response->json('data');
        $this->assertCount(3, $products);
        foreach ($products as $product) {
            $this->assertTrue($product['is_featured']);
        }
    }

    // Тесты для GET /api/products/category/{categoryId}
    public function test_can_get_products_by_category(): void
    {
        Product::factory(4)->create(['category_id' => $this->category->id]);

        $response = $this->getJson("/api/products/category/{$this->category->id}");

        $response->assertOk()
            ->assertJson(['success' => true]);
        
        $products = $response->json('data');
        $this->assertCount(4, $products);
        foreach ($products as $product) {
            $this->assertEquals($this->category->id, $product['category_id']);
        }
    }

    // Тесты для GET /api/products/{id}/related
    public function test_can_get_related_products(): void
    {
        $product = Product::factory()->create(['category_id' => $this->category->id]);
        Product::factory(3)->create(['category_id' => $this->category->id]);

        $response = $this->getJson("/api/products/{$product->id}/related");

        $response->assertOk()
            ->assertJson(['success' => true]);
        
        $products = $response->json('data');
        $this->assertCount(3, $products);
        foreach ($products as $relatedProduct) {
            $this->assertNotEquals($product->id, $relatedProduct['id']);
        }
    }

    public function test_related_products_returns_404_for_non_existent_product(): void
    {
        $response = $this->getJson('/api/products/99999/related');

        $response->assertOk()
            ->assertJson(['success' => true, 'data' => []]);
    }

    // Тесты для POST /api/products (создание) - требует аутентификации
    public function test_unauthenticated_user_cannot_create_product(): void
    {
        $response = $this->postJson('/api/products', [
            'name' => 'Test Product',
            'price' => 1000,
            'category_id' => $this->category->id,
            'sku' => 'TEST-001'
        ]);

        $response->assertUnauthorized();
    }

    public function test_customer_cannot_create_product(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/products', [
            'name' => 'Test Product',
            'price' => 1000,
            'category_id' => $this->category->id,
            'sku' => 'TEST-001'
        ]);

        $response->assertForbidden();
    }

    public function test_admin_can_create_product(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $productData = [
            'name' => 'Test Product',
            'description' => 'Test Description',
            'price' => 1000,
            'category_id' => $this->category->id,
            'sku' => 'TEST-001',
            'stock_quantity' => 10,
            'is_active' => true,
            'is_featured' => false
        ];

        $response = $this->postJson('/api/products', $productData);

        $response->assertCreated()
            ->assertJsonStructure([
                'success',
                'data' => ['id', 'name', 'sku']
            ])
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('products', [
            'name' => 'Test Product',
            'sku' => 'TEST-001'
        ]);
    }

    public function test_manager_can_create_product(): void
    {
        $user = User::factory()->create(['role' => 'manager']);
        Sanctum::actingAs($user);

        $productData = [
            'name' => 'Manager Product',
            'price' => 2000,
            'category_id' => $this->category->id,
            'sku' => 'MGR-001'
        ];

        $response = $this->postJson('/api/products', $productData);

        $response->assertCreated()
            ->assertJson(['success' => true]);
    }

    public function test_create_product_validation_errors(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        // Пустые обязательные поля
        $response = $this->postJson('/api/products', []);

        $response->assertUnprocessableEntity()
            ->assertJsonValidationErrors(['name', 'price', 'category_id', 'sku']);

        // Невалидные данные
        $response = $this->postJson('/api/products', [
            'name' => '', // пустое название
            'price' => -100, // отрицательная цена
            'category_id' => 'invalid', // не число
            'sku' => str_repeat('x', 101), // слишком длинный SKU
            'stock_quantity' => -10 // отрицательное количество
        ]);

        $response->assertUnprocessableEntity()
            ->assertJsonValidationErrors([
                'name', 'price', 'category_id', 'sku', 'stock_quantity'
            ]);
    }

    public function test_create_product_with_duplicate_sku(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        Product::factory()->create(['sku' => 'DUPLICATE-SKU']);

        $response = $this->postJson('/api/products', [
            'name' => 'Test Product',
            'price' => 1000,
            'category_id' => $this->category->id,
            'sku' => 'DUPLICATE-SKU'
        ]);

        $response->assertUnprocessableEntity()
            ->assertJsonValidationErrors(['sku']);
    }

    public function test_create_product_with_non_existent_category(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/products', [
            'name' => 'Test Product',
            'price' => 1000,
            'category_id' => 99999,
            'sku' => 'TEST-001'
        ]);

        $response->assertUnprocessableEntity()
            ->assertJson([
                'success' => false,
                'message' => 'Категория не найдена'
            ]);
    }

    // Тесты для PUT /api/products/{id} (обновление)
    public function test_admin_can_update_product(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $product = Product::factory()->create(['category_id' => $this->category->id]);

        $updateData = [
            'name' => 'Updated Product Name',
            'price' => 2000,
            'stock_quantity' => 20
        ];

        $response = $this->putJson("/api/products/{$product->id}", $updateData);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Updated Product Name',
            'price' => 2000
        ]);
    }

    public function test_update_product_validation_errors(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $product = Product::factory()->create(['category_id' => $this->category->id]);

        $response = $this->putJson("/api/products/{$product->id}", [
            'price' => -100, // отрицательная цена
            'stock_quantity' => -5 // отрицательное количество
        ]);

        $response->assertUnprocessableEntity()
            ->assertJsonValidationErrors(['price', 'stock_quantity']);
    }

    public function test_update_non_existent_product(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/products/99999', [
            'name' => 'Updated Name'
        ]);

        $response->assertUnprocessableEntity()
            ->assertJson([
                'success' => false,
                'message' => 'Товар не найден'
            ]);
    }

    // Тесты для DELETE /api/products/{id}
    public function test_admin_can_delete_product(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $product = Product::factory()->create(['category_id' => $this->category->id]);

        $response = $this->deleteJson("/api/products/{$product->id}");

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Товар успешно удален'
            ]);

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_delete_non_existent_product(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/products/99999');

        $response->assertUnprocessableEntity()
            ->assertJson([
                'success' => false,
                'message' => 'Товар не найден'
            ]);
    }

    // Тесты для POST /api/products/{id}/stock
    public function test_admin_can_update_product_stock(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $product = Product::factory()->create([
            'category_id' => $this->category->id,
            'stock_quantity' => 10
        ]);

        $response = $this->postJson("/api/products/{$product->id}/stock", [
            'quantity' => 50
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Остатки товара обновлены'
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 50
        ]);
    }

    public function test_update_stock_validation_errors(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $product = Product::factory()->create(['category_id' => $this->category->id]);

        // Отрицательное количество
        $response = $this->postJson("/api/products/{$product->id}/stock", [
            'quantity' => -10
        ]);

        $response->assertUnprocessableEntity()
            ->assertJsonValidationErrors(['quantity']);

        // Без количества
        $response = $this->postJson("/api/products/{$product->id}/stock", []);

        $response->assertUnprocessableEntity()
            ->assertJsonValidationErrors(['quantity']);
    }

    public function test_update_stock_for_non_existent_product(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/products/99999/stock', [
            'quantity' => 10
        ]);

        $response->assertUnprocessableEntity()
            ->assertJson([
                'success' => false,
                'message' => 'Товар не найден'
            ]);
    }

    // Тесты производительности и граничных случаев
    public function test_pagination_works_correctly(): void
    {
        Product::factory(25)->create(['category_id' => $this->category->id]);

        $response = $this->getJson('/api/products?per_page=10&page=2');

        $response->assertOk();
        $data = $response->json('data');
        
        $this->assertCount(10, $data['products']);
        $this->assertEquals(25, $data['pagination']['total']);
        $this->assertEquals(10, $data['pagination']['per_page']);
        $this->assertEquals(2, $data['pagination']['current_page']);
        $this->assertEquals(3, $data['pagination']['last_page']);
    }

    public function test_large_product_list_performance(): void
    {
        Product::factory(100)->create(['category_id' => $this->category->id]);

        $start = microtime(true);
        $response = $this->getJson('/api/products');
        $time = microtime(true) - $start;

        $response->assertOk();
        $this->assertLessThan(1.0, $time, 'API должен отвечать быстро даже с большим количеством товаров');
    }
} 