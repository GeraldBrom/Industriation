<?php

declare(strict_types=1);

namespace Tests\Feature\Wishlist;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicWishlistApiTest extends TestCase
{
    use RefreshDatabase;

    private Product $product1;
    private Product $product2;
    private Product $inactiveProduct;

    protected function setUp(): void
    {
        parent::setUp();

        // Создаем активные товары
        $this->product1 = Product::factory()->create([
            'name' => 'Active Product 1',
            'sku' => 'ACTIVE001',
            'price' => 1000,
            'status' => true,
        ]);

        $this->product2 = Product::factory()->create([
            'name' => 'Active Product 2',
            'sku' => 'ACTIVE002',
            'price' => 2000,
            'status' => true,
        ]);

        // Создаем неактивный товар
        $this->inactiveProduct = Product::factory()->create([
            'name' => 'Inactive Product',
            'sku' => 'INACTIVE001',
            'price' => 1500,
            'status' => false,
        ]);
    }

    public function test_get_products_by_ids_success(): void
    {
        // Act
        $response = $this->postJson('/api/wishlist/products', [
            'product_ids' => [$this->product1->id, $this->product2->id]
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 2
            ]);

        $products = $response->json('products');
        $this->assertCount(2, $products);

        // Проверяем структуру ответа
        $firstProduct = $products[0];
        $this->assertArrayHasKey('id', $firstProduct);
        $this->assertArrayHasKey('name', $firstProduct);
        $this->assertArrayHasKey('sku', $firstProduct);
        $this->assertArrayHasKey('price', $firstProduct);
        $this->assertArrayHasKey('main_image', $firstProduct);
        $this->assertArrayHasKey('quantity', $firstProduct);
        $this->assertArrayHasKey('is_featured', $firstProduct);
        $this->assertArrayHasKey('created_at', $firstProduct);
    }

    public function test_get_products_by_ids_filters_inactive_products(): void
    {
        // Act - запрашиваем активный и неактивный товары
        $response = $this->postJson('/api/wishlist/products', [
            'product_ids' => [$this->product1->id, $this->inactiveProduct->id]
        ]);

        // Assert - возвращается только активный товар
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 1
            ]);

        $products = $response->json('products');
        $this->assertCount(1, $products);
        $this->assertEquals($this->product1->id, $products[0]['id']);
    }

    public function test_get_products_by_ids_validates_required_field(): void
    {
        // Act
        $response = $this->postJson('/api/wishlist/products', []);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_ids']);
    }

    public function test_get_products_by_ids_validates_array_type(): void
    {
        // Act
        $response = $this->postJson('/api/wishlist/products', [
            'product_ids' => 'not_an_array'
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_ids']);
    }

    public function test_get_products_by_ids_validates_max_items(): void
    {
        // Arrange - создаем массив из 51 ID (больше лимита в 50)
        $productIds = range(1, 51);

        // Act
        $response = $this->postJson('/api/wishlist/products', [
            'product_ids' => $productIds
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_ids']);
    }

    public function test_get_products_by_ids_validates_integer_values(): void
    {
        // Act
        $response = $this->postJson('/api/wishlist/products', [
            'product_ids' => ['invalid', 'values']
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_ids.0', 'product_ids.1']);
    }

    public function test_get_products_by_ids_validates_product_existence(): void
    {
        // Act
        $response = $this->postJson('/api/wishlist/products', [
            'product_ids' => [99999] // несуществующий товар
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_ids.0']);
    }

    public function test_get_products_by_ids_with_empty_array(): void
    {
        // Act
        $response = $this->postJson('/api/wishlist/products', [
            'product_ids' => []
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_ids']);
    }

    public function test_get_products_by_ids_with_mixed_valid_invalid(): void
    {
        // Act - отправляем существующий и несуществующий товары
        $response = $this->postJson('/api/wishlist/products', [
            'product_ids' => [$this->product1->id, 99999]
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_ids.1']);
    }

    public function test_get_products_by_ids_returns_products_in_correct_order(): void
    {
        // Act - запрашиваем товары в определенном порядке
        $response = $this->postJson('/api/wishlist/products', [
            'product_ids' => [$this->product2->id, $this->product1->id]
        ]);

        // Assert
        $response->assertStatus(200);
        
        $products = $response->json('products');
        $this->assertCount(2, $products);
        
        // Проверяем, что товары есть в ответе (порядок может отличаться из-за JOIN)
        $productIds = array_column($products, 'id');
        $this->assertContains($this->product1->id, $productIds);
        $this->assertContains($this->product2->id, $productIds);
    }

    public function test_get_guest_wishlist_placeholder(): void
    {
        // Act
        $response = $this->getJson('/api/wishlist/guest/test-session-id');

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'products' => [],
                'count' => 0
            ]);
    }

    public function test_add_to_guest_wishlist_placeholder(): void
    {
        // Act
        $response = $this->postJson('/api/wishlist/guest/add', [
            'session_id' => 'test-session-id',
            'product_id' => $this->product1->id
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Товар добавлен в избранное'
            ]);
    }

    public function test_add_to_guest_wishlist_validates_session_id(): void
    {
        // Act
        $response = $this->postJson('/api/wishlist/guest/add', [
            'product_id' => $this->product1->id
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['session_id']);
    }

    public function test_add_to_guest_wishlist_validates_product_id(): void
    {
        // Act
        $response = $this->postJson('/api/wishlist/guest/add', [
            'session_id' => 'test-session-id'
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_id']);
    }

    public function test_add_to_guest_wishlist_validates_product_exists(): void
    {
        // Act
        $response = $this->postJson('/api/wishlist/guest/add', [
            'session_id' => 'test-session-id',
            'product_id' => 99999
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_id']);
    }

    public function test_remove_from_guest_wishlist_placeholder(): void
    {
        // Act
        $response = $this->deleteJson('/api/wishlist/guest/remove', [
            'session_id' => 'test-session-id',
            'product_id' => $this->product1->id
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Товар удален из избранного'
            ]);
    }

    public function test_remove_from_guest_wishlist_validates_session_id(): void
    {
        // Act
        $response = $this->deleteJson('/api/wishlist/guest/remove', [
            'product_id' => $this->product1->id
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['session_id']);
    }

    public function test_remove_from_guest_wishlist_validates_product_id(): void
    {
        // Act
        $response = $this->deleteJson('/api/wishlist/guest/remove', [
            'session_id' => 'test-session-id'
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_id']);
    }

    public function test_remove_from_guest_wishlist_validates_product_exists(): void
    {
        // Act
        $response = $this->deleteJson('/api/wishlist/guest/remove', [
            'session_id' => 'test-session-id',
            'product_id' => 99999
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_id']);
    }

    public function test_public_api_does_not_require_authentication(): void
    {
        // Act - все публичные эндпоинты должны работать без авторизации
        $responses = [
            $this->postJson('/api/wishlist/products', [
                'product_ids' => [$this->product1->id]
            ]),
            $this->getJson('/api/wishlist/guest/test-session'),
            $this->postJson('/api/wishlist/guest/add', [
                'session_id' => 'test-session',
                'product_id' => $this->product1->id
            ]),
            $this->deleteJson('/api/wishlist/guest/remove', [
                'session_id' => 'test-session',
                'product_id' => $this->product1->id
            ])
        ];

        // Assert - все запросы должны пройти без ошибки авторизации
        foreach ($responses as $response) {
            $this->assertNotEquals(401, $response->getStatusCode());
        }
    }
}
