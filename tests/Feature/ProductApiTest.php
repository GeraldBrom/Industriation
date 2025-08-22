<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductCategory;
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

    /**
     * Создает товар и связывает его с категорией
     */
    private function createProductWithCategory(Category $category, array $attributes = []): Product
    {
        $product = Product::factory()->create($attributes);
        
        ProductCategory::create([
            'product_id' => $product->id,
            'category_id' => $category->id,
            'is_primary' => true,
            'sort_order' => 0,
        ]);

        return $product->fresh();
    }

    // Тесты для GET /api/products
    public function test_can_get_products_list(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->createProductWithCategory($this->category);
        }

        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'products' => [
                        '*' => [
                            'id', 'sku', 'sku_org', 'upc', 'vat_rate', 'price', 'main_image',
                            'quantity', 'quantity_remote', 'quantity_days', 'is_active', 'is_featured',
                            'views_count', 'sales_count', 'sort_order', 'manufacturer_id', 'series_id'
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
        
        for ($i = 0; $i < 3; $i++) {
            $this->createProductWithCategory($this->category);
        }
        for ($i = 0; $i < 2; $i++) {
            $this->createProductWithCategory($otherCategory);
        }

        $response = $this->getJson("/api/products?category_id={$this->category->id}");

        $response->assertOk()
            ->assertJson(['success' => true]);
        
        // Проверяем, что возвращены только товары нужной категории
        $products = $response->json('data.products');
        $this->assertCount(3, $products);
    }

    public function test_can_search_products(): void
    {
        $this->createProductWithCategory($this->category, [
            'sku' => 'IPHONE-15-TEST'
        ]);
        $this->createProductWithCategory($this->category, [
            'sku' => 'SAMSUNG-GALAXY'
        ]);

        $response = $this->getJson('/api/products?search=IPHONE');

        $response->assertOk()
            ->assertJson(['success' => true]);
        
        $products = $response->json('data.products');
        $this->assertCount(1, $products);
        $this->assertStringContainsString('IPHONE', $products[0]['sku']);
    }

    public function test_can_filter_products_by_price_range(): void
    {
        $this->createProductWithCategory($this->category, ['price' => 1000]);
        $this->createProductWithCategory($this->category, ['price' => 5000]);
        $this->createProductWithCategory($this->category, ['price' => 10000]);

        $response = $this->getJson('/api/products?min_price=2000&max_price=8000');

        $response->assertOk();
        $products = $response->json('data.products');
        $this->assertCount(1, $products);
        $this->assertEquals(5000, $products[0]['price']);
    }

    public function test_can_filter_products_in_stock(): void
    {
        $this->createProductWithCategory($this->category, ['quantity' => 0]);
        $this->createProductWithCategory($this->category, ['quantity' => 10]);

        $response = $this->getJson('/api/products?in_stock=true');

        $response->assertOk();
        $products = $response->json('data.products');
        $this->assertCount(1, $products);
        $this->assertGreaterThan(0, $products[0]['quantity']);
    }

    public function test_can_sort_products(): void
    {
        $this->createProductWithCategory($this->category, ['sku' => 'Z-PRODUCT', 'price' => 1000]);
        $this->createProductWithCategory($this->category, ['sku' => 'A-PRODUCT', 'price' => 2000]);

        // Сортировка по SKU
        $response = $this->getJson('/api/products?sort=sku');
        $response->assertOk();
        $products = $response->json('data.products');
        $this->assertEquals('A-PRODUCT', $products[0]['sku']);

        // Сортировка по цене по убыванию
        $response = $this->getJson('/api/products?sort=price_desc');
        $response->assertOk();
        $products = $response->json('data.products');
        $this->assertEquals(2000, $products[0]['price']);
    }

    // Тесты для GET /api/products/{id}
    public function test_can_get_product_by_id(): void
    {
        $product = $this->createProductWithCategory($this->category);

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id', 'sku', 'sku_org', 'upc', 'vat_rate', 'price', 'main_image',
                    'quantity', 'quantity_remote', 'quantity_days', 'is_active', 'is_featured',
                    'views_count', 'sales_count', 'sort_order', 'manufacturer_id', 'series_id'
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
        for ($i = 0; $i < 3; $i++) {
            $this->createProductWithCategory($this->category, [
                'is_featured' => true,
                'is_active' => true
            ]);
        }
        for ($i = 0; $i < 2; $i++) {
            $this->createProductWithCategory($this->category, [
                'is_featured' => false,
                'is_active' => true
            ]);
        }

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
        for ($i = 0; $i < 4; $i++) {
            $this->createProductWithCategory($this->category, [
                'is_active' => true
            ]);
        }

        $response = $this->getJson("/api/products/category/{$this->category->id}");

        $response->assertOk()
            ->assertJson(['success' => true]);
        
        $products = $response->json('data.products');
        $this->assertCount(4, $products);
    }

    // Тесты для GET /api/products/{id}/related
    public function test_can_get_related_products(): void
    {
        $product = $this->createProductWithCategory($this->category, [
            'is_active' => true
        ]);
        for ($i = 0; $i < 3; $i++) {
            $this->createProductWithCategory($this->category, [
                'is_active' => true
            ]);
        }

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

        $response->assertNotFound();
    }

    // Тесты для POST /api/products (создание) - требует аутентификации
    public function test_unauthenticated_user_cannot_create_product(): void
    {
        $response = $this->postJson('/api/products', [
            'price' => 1000,
            'sku' => 'TEST-001',
            'sku_org' => 'TESTORG-001'
        ]);

        $response->assertUnauthorized();
    }

    public function test_customer_cannot_create_product(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/products', [
            'price' => 1000,
            'sku' => 'TEST-001',
            'sku_org' => 'TESTORG-001'
        ]);

        $response->assertForbidden();
    }

    public function test_admin_can_create_product(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $productData = [
            'price' => 1000,
            'category_id' => $this->category->id,
            'sku' => 'TEST-001',
            'sku_org' => 'TESTORG-001',
            'quantity' => 10,
            'is_active' => true,
            'is_featured' => false
        ];

        $response = $this->postJson('/api/products', $productData);

        $response->assertCreated()
            ->assertJsonStructure([
                'success',
                'data' => ['id', 'sku', 'sku_org']
            ])
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('products', [
            'sku' => 'TEST-001'
        ]);
    }

    public function test_manager_can_create_product(): void
    {
        $user = User::factory()->create(['role' => 'manager']);
        Sanctum::actingAs($user);

        $productData = [
            'price' => 2000,
            'sku' => 'MGR-001',
            'sku_org' => 'MGRORG-001',
            'category_id' => $this->category->id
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
            ->assertJsonValidationErrors(['sku_org', 'price']);

        // Невалидные данные
        $response = $this->postJson('/api/products', [
            'price' => -100, // отрицательная цена
            'sku' => str_repeat('x', 101), // слишком длинный SKU
        ]);

        $response->assertUnprocessableEntity()
            ->assertJsonValidationErrors([
                'sku_org', 'price'
            ]);
    }

    public function test_create_product_with_duplicate_sku(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        Product::factory()->create([
            'sku' => 'DUPLICATE-SKU',
            'sku_org' => 'DUPLICATE-ORG-1'
        ]);

        $response = $this->postJson('/api/products', [
            'price' => 1000,
            'sku' => 'DUPLICATE-SKU',
            'sku_org' => 'DUPLICATE-ORG-2'
        ]);

        $response->assertUnprocessableEntity()
            ->assertJsonValidationErrors(['sku']);
    }

    public function test_create_product_with_non_existent_category(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/products', [
            'price' => 1000,
            'sku' => 'TEST-001',
            'sku_org' => 'TESTORG-001',
            'category_id' => 99999 // Несуществующая категория
        ]);

        $response->assertUnprocessableEntity()
            ->assertJsonValidationErrors(['category_id']);
    }

    // Тесты для PUT /api/products/{id} (обновление)
    public function test_admin_can_update_product(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $product = $this->createProductWithCategory($this->category);

        $updateData = [
            'price' => 2000,
            'quantity' => 20
        ];

        $response = $this->putJson("/api/products/{$product->id}", $updateData);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'price' => 2000
        ]);
    }

    public function test_update_product_validation_errors(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $product = $this->createProductWithCategory($this->category);

        $response = $this->putJson("/api/products/{$product->id}", [
            'price' => -100, // отрицательная цена
        ]);

        $response->assertUnprocessableEntity()
            ->assertJsonValidationErrors(['price']);
    }

    public function test_update_non_existent_product(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $response = $this->putJson('/api/products/99999', [
            'price' => 1000
        ]);

        $response->assertNotFound();
    }

    // Тесты для DELETE /api/products/{id}
    public function test_admin_can_delete_product(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $product = $this->createProductWithCategory($this->category);

        $response = $this->deleteJson("/api/products/{$product->id}");

        $response->assertNoContent();

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_delete_non_existent_product(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/products/99999');

        $response->assertNotFound();
    }

    // Тесты для POST /api/products/{id}/stock
    public function test_admin_can_update_product_stock(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $product = $this->createProductWithCategory($this->category, [
            'quantity' => 10
        ]);

        $response = $this->postJson("/api/products/{$product->id}/stock", [
            'quantity' => 50
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'success' => true,
                    'message' => 'Остатки товара обновлены'
                ]
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'quantity' => 50
        ]);
    }

    public function test_update_stock_validation_errors(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($user);

        $product = $this->createProductWithCategory($this->category);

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

        $response->assertNotFound();
    }

    // Тесты производительности и граничных случаев
    public function test_pagination_works_correctly(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $this->createProductWithCategory($this->category);
        }

        $response = $this->getJson('/api/products?per_page=15&page=2');

        $response->assertOk();
        $data = $response->json('data');
        
        $this->assertCount(10, $data['products']); // На второй странице будет 10 элементов (25 - 15 = 10)
        $this->assertEquals(25, $data['pagination']['total']);
        $this->assertEquals(15, $data['pagination']['per_page']);
        $this->assertEquals(2, $data['pagination']['current_page']);
        $this->assertEquals(2, $data['pagination']['last_page']); // 25 элементов / 15 на страницу = 2 страницы
    }

    public function test_large_product_list_performance(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $this->createProductWithCategory($this->category);
        }

        $start = microtime(true);
        $response = $this->getJson('/api/products');
        $time = microtime(true) - $start;

        $response->assertOk();
        $this->assertLessThan(1.0, $time, 'API должен отвечать быстро даже с большим количеством товаров');
    }
} 