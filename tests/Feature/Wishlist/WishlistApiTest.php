<?php

declare(strict_types=1);

namespace Tests\Feature\Wishlist;

use App\Models\User;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WishlistApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Product $product1;
    private Product $product2;

    protected function setUp(): void
    {
        parent::setUp();

        // Создаем тестового пользователя
        $this->user = User::factory()->create();

        // Создаем тестовые товары
        $this->product1 = Product::factory()->create([
            'name' => 'Test Product 1',
            'sku' => 'TEST001',
            'price' => 1000,
            'status' => true,
        ]);

        $this->product2 = Product::factory()->create([
            'name' => 'Test Product 2',
            'sku' => 'TEST002',
            'price' => 2000,
            'status' => true,
        ]);
    }

    public function test_get_wishlist_requires_authentication(): void
    {
        // Act
        $response = $this->getJson('/api/wishlist');

        // Assert
        $response->assertStatus(401);
    }

    public function test_get_empty_wishlist(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act
        $response = $this->getJson('/api/wishlist');

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'products' => [],
                    'count' => 0
                ]
            ]);
    }

    public function test_get_wishlist_with_products(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Добавляем товары в избранное
        DB::table('wishlist')->insert([
            [
                'user_id' => $this->user->id,
                'product_id' => $this->product1->id,
                'created_at' => now()->subHour(),
                'updated_at' => now()->subHour(),
            ],
            [
                'user_id' => $this->user->id,
                'product_id' => $this->product2->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Act
        $response = $this->getJson('/api/wishlist');

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'count' => 2
                ]
            ]);

        $products = $response->json('data.products');
        $this->assertCount(2, $products);
        
        // Проверяем, что товары отсортированы по дате добавления (новые сначала)
        $this->assertEquals($this->product2->id, $products[0]['id']);
        $this->assertEquals($this->product1->id, $products[1]['id']);
    }

    public function test_add_product_to_wishlist_success(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act
        $response = $this->postJson('/api/wishlist/add', [
            'product_id' => $this->product1->id
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Товар добавлен в избранное',
                'in_wishlist' => true,
                'wishlist_count' => 1
            ]);

        $this->assertDatabaseHas('wishlist', [
            'user_id' => $this->user->id,
            'product_id' => $this->product1->id,
        ]);
    }

    public function test_add_product_to_wishlist_requires_authentication(): void
    {
        // Act
        $response = $this->postJson('/api/wishlist/add', [
            'product_id' => $this->product1->id
        ]);

        // Assert
        $response->assertStatus(401);
    }

    public function test_add_product_to_wishlist_validates_product_id(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act
        $response = $this->postJson('/api/wishlist/add', [
            'product_id' => 'invalid'
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_id']);
    }

    public function test_add_product_to_wishlist_validates_product_exists(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act
        $response = $this->postJson('/api/wishlist/add', [
            'product_id' => 99999
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['product_id']);
    }

    public function test_add_duplicate_product_to_wishlist(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Добавляем товар в избранное
        DB::table('wishlist')->insert([
            'user_id' => $this->user->id,
            'product_id' => $this->product1->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Act
        $response = $this->postJson('/api/wishlist/add', [
            'product_id' => $this->product1->id
        ]);

        // Assert
        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'in_wishlist' => false
            ]);
    }

    public function test_remove_product_from_wishlist_success(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Добавляем товар в избранное
        DB::table('wishlist')->insert([
            'user_id' => $this->user->id,
            'product_id' => $this->product1->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Act
        $response = $this->deleteJson('/api/wishlist/remove', [
            'product_id' => $this->product1->id
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Товар удален из избранного',
                'in_wishlist' => false,
                'wishlist_count' => 0
            ]);

        $this->assertDatabaseMissing('wishlist', [
            'user_id' => $this->user->id,
            'product_id' => $this->product1->id,
        ]);
    }

    public function test_remove_product_from_wishlist_requires_authentication(): void
    {
        // Act
        $response = $this->deleteJson('/api/wishlist/remove', [
            'product_id' => $this->product1->id
        ]);

        // Assert
        $response->assertStatus(401);
    }

    public function test_remove_nonexistent_product_from_wishlist(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act
        $response = $this->deleteJson('/api/wishlist/remove', [
            'product_id' => $this->product1->id
        ]);

        // Assert
        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'in_wishlist' => true
            ]);
    }

    public function test_merge_guest_wishlist_success(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Создаем дополнительные товары
        $product3 = Product::factory()->create(['status' => true]);
        $product4 = Product::factory()->create(['status' => true]);

        // Добавляем один товар в пользовательское избранное
        DB::table('wishlist')->insert([
            'user_id' => $this->user->id,
            'product_id' => $this->product1->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Act - сливаем гостевое избранное (product1 уже есть, product2 и product3 новые)
        $response = $this->postJson('/api/wishlist/merge', [
            'guest_products' => [
                $this->product1->id, // уже есть
                $this->product2->id, // новый
                $product3->id,       // новый
            ]
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'added_products' => [$this->product2->id, $product3->id],
                'skipped_products' => [$this->product1->id],
                'total_count' => 3
            ]);

        // Проверяем, что товары добавлены в БД
        $this->assertDatabaseHas('wishlist', [
            'user_id' => $this->user->id,
            'product_id' => $this->product2->id,
        ]);
        $this->assertDatabaseHas('wishlist', [
            'user_id' => $this->user->id,
            'product_id' => $product3->id,
        ]);
    }

    public function test_merge_guest_wishlist_requires_authentication(): void
    {
        // Act
        $response = $this->postJson('/api/wishlist/merge', [
            'guest_products' => [$this->product1->id]
        ]);

        // Assert
        $response->assertStatus(401);
    }

    public function test_merge_guest_wishlist_validates_input(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act - отправляем невалидные данные
        $response = $this->postJson('/api/wishlist/merge', [
            'guest_products' => 'invalid'
        ]);

        // Assert
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['guest_products']);
    }

    public function test_merge_guest_wishlist_handles_nonexistent_products(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act - отправляем несуществующий товар
        $response = $this->postJson('/api/wishlist/merge', [
            'guest_products' => [99999]
        ]);

        // Assert - несуществующие товары должны быть пропущены
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'added_products' => [],
                'skipped_products' => [99999],
                'total_count' => 0
            ]);
    }

    public function test_merge_empty_guest_wishlist(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Act
        $response = $this->postJson('/api/wishlist/merge', [
            'guest_products' => []
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'added_products' => [],
                'skipped_products' => [],
                'total_count' => 0
            ]);
    }

    public function test_wishlist_isolation_between_users(): void
    {
        // Arrange
        $otherUser = User::factory()->create();
        
        Sanctum::actingAs($this->user);

        // Добавляем товар в избранное первого пользователя
        $this->postJson('/api/wishlist/add', [
            'product_id' => $this->product1->id
        ]);

        // Переключаемся на второго пользователя
        Sanctum::actingAs($otherUser);

        // Act - получаем избранное второго пользователя
        $response = $this->getJson('/api/wishlist');

        // Assert - у второго пользователя пустое избранное
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'products' => [],
                    'count' => 0
                ]
            ]);
    }
}
