<?php

namespace Tests\Feature\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CartApiTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    private $sessionCookieName;
    private $sessionId;
    private User $user;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Создаем тестового пользователя
        $this->user = User::factory()->create();
        
        // Создаем тестовый товар
        $this->product = Product::factory()->create([
            'price' => 100.00,
            'quantity' => 50
        ]);

        // Получаем имя cookie сессии
        $this->sessionCookieName = config('session.cookie');
        
        // Создаем фиксированный session ID для всех запросов в тесте
        $this->sessionId = 'test_session_' . $this->faker->uuid();
    }

    /**
     * Выполняем запрос с постоянным session_id
     */
    private function withPersistentSession()
    {
        return $this->withCookies([
            $this->sessionCookieName => $this->sessionId
        ]);
    }

    public function test_can_get_empty_cart()
    {
        $response = $this->getJson('/api/cart/');
        
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'user_id',
                    'session_id',
                    'total_amount',
                    'currency',
                    'items_count',
                    'items'
                ]
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'items_count' => 0,
                    'total_amount' => 0,
                    'items' => []
                ]
            ]);
    }

    public function test_can_add_item_to_cart()
    {
        $response = $this->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'quantity' => 2
        ]);
        
        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Товар добавлен в корзину',
                'data' => [
                    'items_count' => 2,
                    'total_amount' => 200.00
                ]
            ]);
        
        $this->assertDatabaseHas('carts', [
            'items_count' => 2,
            'total_amount' => 200.00
        ]);
        
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $this->product->id,
            'quantity' => 2,
            'unit_price' => 100.00,
            'total_price' => 200.00
        ]);
    }

    public function test_can_add_same_product_multiple_times()
    {
        // Добавляем товар первый раз
        $response1 = $this->withPersistentSession()
            ->postJson('/api/cart/items', [
                'product_id' => $this->product->id,
                'quantity' => 2
            ]);
        
        $response1->assertStatus(201);
        
        // Добавляем тот же товар второй раз с тем же session_id
        $response2 = $this->withPersistentSession()
            ->postJson('/api/cart/items', [
                'product_id' => $this->product->id,
                'quantity' => 3
            ]);
        
        $response2->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'items_count' => 5, // 2 + 3
                    'total_amount' => 500.00 // 5 * 100
                ]
            ]);
    }

    public function test_cannot_add_nonexistent_product()
    {
        $response = $this->postJson('/api/cart/items', [
            'product_id' => 99999,
            'quantity' => 1
        ]);
        
        $response->assertStatus(422)
            ->assertJsonValidationErrors('product_id');
    }

    public function test_cannot_add_invalid_quantity()
    {
        $response = $this->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'quantity' => 0
        ]);
        
        $response->assertStatus(422)
            ->assertJsonValidationErrors('quantity');
        
        $response = $this->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'quantity' => 1000
        ]);
        
        $response->assertStatus(422)
            ->assertJsonValidationErrors('quantity');
    }

    public function test_can_update_item_quantity()
    {
        // Сначала добавляем товар
        $this->withPersistentSession()
            ->postJson('/api/cart/items', [
                'product_id' => $this->product->id,
                'quantity' => 2
            ]);
        
        // Обновляем количество в той же сессии
        $response = $this->withPersistentSession()
            ->putJson("/api/cart/items/{$this->product->id}", [
                'quantity' => 5
            ]);
        
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Количество товара обновлено',
                'data' => [
                    'items_count' => 5,
                    'total_amount' => 500.00
                ]
            ]);
    }

    public function test_can_remove_item_by_zero_quantity()
    {
        // Добавляем товар
        $this->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'quantity' => 2
        ]);
        
        // Устанавливаем количество в 0
        $response = $this->putJson("/api/cart/items/{$this->product->id}", [
            'quantity' => 0
        ]);
        
        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'items_count' => 0,
                    'total_amount' => 0
                ]
            ]);
    }

    public function test_can_remove_item_directly()
    {
        // Добавляем товар
        $this->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'quantity' => 2
        ]);
        
        // Удаляем товар
        $response = $this->deleteJson("/api/cart/items/{$this->product->id}");
        
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Товар удален из корзины',
                'data' => [
                    'items_count' => 0,
                    'total_amount' => 0
                ]
            ]);
    }

    public function test_can_clear_cart()
    {
        // Добавляем несколько товаров
        $this->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'quantity' => 2
        ]);
        
        $product2 = Product::factory()->create(['price' => 50.00]);
        $this->postJson('/api/cart/items', [
            'product_id' => $product2->id,
            'quantity' => 1
        ]);
        
        // Очищаем корзину
        $response = $this->deleteJson('/api/cart/clear');
        
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Корзина очищена',
                'data' => [
                    'items_count' => 0,
                    'total_amount' => 0
                ]
            ]);
    }

    public function test_can_get_items_count()
    {
        $response = $this->withPersistentSession()
            ->getJson('/api/cart/items-count');
        
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'items_count' => 0
                ]
            ]);
        
        // Добавляем товар в ту же сессию
        $this->withPersistentSession()
            ->postJson('/api/cart/items', [
                'product_id' => $this->product->id,
                'quantity' => 3
            ]);
        
        $response = $this->withPersistentSession()
            ->getJson('/api/cart/items-count');
        
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'items_count' => 3
                ]
            ]);
    }

    public function test_can_get_total_amount()
    {
        $response = $this->withPersistentSession()
            ->getJson('/api/cart/total');
        
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'total_amount' => 0,
                    'currency' => 'RUB'
                ]
            ]);
        
        // Добавляем товар в ту же сессию
        $this->withPersistentSession()
            ->postJson('/api/cart/items', [
                'product_id' => $this->product->id,
                'quantity' => 2
            ]);
        
        $response = $this->withPersistentSession()
            ->getJson('/api/cart/total');
        
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'total_amount' => 200.00,
                    'currency' => 'RUB'
                ]
            ]);
    }

    public function test_authenticated_user_can_merge_carts()
    {
        // Создаем корзину для гостя (по session_id)
        $this->withPersistentSession()
            ->postJson('/api/cart/items', [
                'product_id' => $this->product->id,
                'quantity' => 2
            ]);
        
        // Авторизуемся и объединяем корзины в той же сессии
        Sanctum::actingAs($this->user);
        $response = $this->withPersistentSession()
            ->postJson('/api/cart/merge');
        
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Корзины объединены'
            ]);
        
        // Проверяем, что корзина теперь привязана к пользователю
        $this->assertDatabaseHas('carts', [
            'user_id' => $this->user->id,
            'items_count' => 2
        ]);
    }

    public function test_guest_cannot_merge_carts()
    {
        $response = $this->postJson('/api/cart/merge');
        
        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Unauthenticated.'
            ]);
    }

    public function test_cart_handles_session_properly()
    {
        // Первый запрос создает корзину для сессии
        $response1 = $this->withPersistentSession()
            ->postJson('/api/cart/items', [
                'product_id' => $this->product->id,
                'quantity' => 1
            ]);
        
        // Второй запрос в той же сессии должен использовать ту же корзину
        $response2 = $this->withPersistentSession()
            ->postJson('/api/cart/items', [
                'product_id' => $this->product->id,
                'quantity' => 1
            ]);
        
        $response2->assertJson([
            'success' => true,
            'data' => [
                'items_count' => 2 // 1 + 1
            ]
        ]);
    }
}