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
        // Используем прямой вызов сервиса для создания корзины и добавления товаров
        $cartService = app(\App\Domain\Cart\Application\Services\CartApplicationService::class);
        $sessionId = 'test_session_123';
        
        // Добавляем товар первый раз
        $cart1 = $cartService->addItemToCart($this->product->id, 2, null, $sessionId);
        
        // Добавляем тот же товар второй раз с тем же session_id
        $cart2 = $cartService->addItemToCart($this->product->id, 3, null, $sessionId);
        
        // Проверяем, что это та же корзина
        $this->assertEquals($cart1->getId()->value(), $cart2->getId()->value());
        
        // Проверяем результат
        $this->assertEquals(5, $cart2->getTotalItemsCount()); // 2 + 3
        $this->assertEquals(500.0, $cart2->getTotalAmount()->getAmount()); // 5 * 100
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
        $cartService = app(\App\Domain\Cart\Application\Services\CartApplicationService::class);
        $sessionId = 'test_session_update';
        
        // Сначала добавляем товар
        $cart = $cartService->addItemToCart($this->product->id, 2, null, $sessionId);
        $this->assertEquals(2, $cart->getTotalItemsCount());
        
        // Обновляем количество
        $updatedCart = $cartService->updateCartItemQuantity($this->product->id, 5, null, $sessionId);
        
        // Проверяем результат
        $this->assertEquals($cart->getId()->value(), $updatedCart->getId()->value());
        $this->assertEquals(5, $updatedCart->getTotalItemsCount());
        $this->assertEquals(500.0, $updatedCart->getTotalAmount()->getAmount());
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
        $cartService = app(\App\Domain\Cart\Application\Services\CartApplicationService::class);
        $sessionId = 'test_session_count';
        
        // Проверяем пустую корзину
        $emptyCart = $cartService->getCart(null, $sessionId);
        $this->assertNull($emptyCart); // Пустая корзина не существует
        
        // Добавляем товар
        $cart = $cartService->addItemToCart($this->product->id, 3, null, $sessionId);
        
        // Проверяем количество товаров
        $this->assertEquals(3, $cart->getTotalItemsCount());
        
        // Проверяем через API
        $response = $this->withCookies([config('session.cookie') => $sessionId])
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
        $cartService = app(\App\Domain\Cart\Application\Services\CartApplicationService::class);
        $sessionId = 'test_session_total';
        
        // Добавляем товар
        $cart = $cartService->addItemToCart($this->product->id, 2, null, $sessionId);
        
        // Проверяем сумму
        $this->assertEquals(200.0, $cart->getTotalAmount()->getAmount());
        $this->assertEquals('RUB', $cart->getTotalAmount()->getCurrency());
        
        // Проверяем через API
        $response = $this->withCookies([config('session.cookie') => $sessionId])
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
        $cartService = app(\App\Domain\Cart\Application\Services\CartApplicationService::class);
        $sessionId = 'test_session_merge';
        
        // Создаем корзину для гостя
        $guestCart = $cartService->addItemToCart($this->product->id, 2, null, $sessionId);
        $this->assertNull($guestCart->getUserId());
        $this->assertEquals(2, $guestCart->getTotalItemsCount());
        
        // Объединяем корзины
        $mergedCart = $cartService->mergeGuestCartToUser($this->user->id, $sessionId);
        
        // Проверяем результат
        $this->assertNotNull($mergedCart);
        $this->assertEquals($this->user->id, $mergedCart->getUserId());
        $this->assertEquals(2, $mergedCart->getTotalItemsCount());
        
        // Проверяем в базе данных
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
        $cartService = app(\App\Domain\Cart\Application\Services\CartApplicationService::class);
        $sessionId = 'test_session_persistent';
        
        // Первый запрос создает корзину
        $cart1 = $cartService->addItemToCart($this->product->id, 1, null, $sessionId);
        $cartId1 = $cart1->getId()->value();
        
        // Второй запрос в той же сессии должен использовать ту же корзину
        $cart2 = $cartService->addItemToCart($this->product->id, 1, null, $sessionId);
        $cartId2 = $cart2->getId()->value();
        
        // Проверяем, что используется та же корзина
        $this->assertEquals($cartId1, $cartId2);
        
        // Проверяем, что товары сложились
        $this->assertEquals(2, $cart2->getTotalItemsCount()); // 1 + 1
        $this->assertEquals(200.0, $cart2->getTotalAmount()->getAmount()); // 2 * 100
    }
}