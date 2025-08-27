<?php

namespace Tests\Feature\Orders;

use App\Domain\Orders\Domain\Entities\Order;
use App\Domain\Orders\Domain\Enums\DeliveryType;
use App\Domain\Orders\Domain\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_order_from_cart()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 1000]);
        
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 2000,
            'items_count' => 2
        ]);
        
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 1000,
            'total_price' => 2000
        ]);

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Иванов',
            'customer_phone' => '+79123456789',
            'customer_email' => 'ivan@example.com',
            'delivery_type' => DeliveryType::PICKUP->value,
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'order_number',
                    'status' => ['code', 'label', 'color'],
                    'customer' => ['first_name', 'last_name', 'phone', 'email'],
                    'delivery' => ['type', 'cost'],
                    'financial' => ['subtotal', 'delivery_cost', 'total_amount'],
                    'items'
                ]
            ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Иванов',
            'status' => OrderStatus::PENDING->value,
            'delivery_type' => DeliveryType::PICKUP->value,
            'subtotal' => 2000,
            'delivery_cost' => 0,
            'total_amount' => 2000,
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 1000,
            'total_price' => 2000,
        ]);
    }

    public function test_can_create_order_with_terminal_delivery()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 500]);
        
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 1000,
            'items_count' => 2
        ]);
        
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 500,
            'total_price' => 1000
        ]);

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Петр',
            'customer_last_name' => 'Петров',
            'customer_phone' => '+79123456789',
            'customer_email' => 'petr@example.com',
            'delivery_type' => DeliveryType::TERMINAL->value,
            'delivery_city' => 'Москва',
            'delivery_address' => 'ул. Ленина, д. 1',
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('orders', [
            'delivery_type' => DeliveryType::TERMINAL->value,
            'delivery_city' => 'Москва',
            'delivery_address' => 'ул. Ленина, д. 1',
            'delivery_cost' => 1000, // Стоимость доставки до терминала
            'total_amount' => 2000, // 1000 + 1000 доставка
        ]);
    }

    public function test_validates_required_fields_for_terminal_delivery()
    {
        $user = User::factory()->create();
        $cart = Cart::factory()->create(['user_id' => $user->id]);

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Иванов',
            'customer_phone' => '+79123456789',
            'customer_email' => 'ivan@example.com',
            'delivery_type' => DeliveryType::TERMINAL->value,
            // Отсутствуют delivery_city и delivery_address
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['delivery_city', 'delivery_address']);
    }

    public function test_validates_customer_data()
    {
        $user = User::factory()->create();
        $cart = Cart::factory()->create(['user_id' => $user->id]);

        $orderData = [
            'cart_id' => $cart->id,
            'delivery_type' => DeliveryType::PICKUP->value,
            // Отсутствуют обязательные поля клиента
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'customer_first_name',
                'customer_last_name',
                'customer_phone',
                'customer_email'
            ]);
    }

    public function test_can_get_order_by_number()
    {
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'order_number' => 'IND-250827-0001'
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/orders/IND-250827-0001');

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'order_number' => 'IND-250827-0001',
                ]
            ]);
    }

    public function test_can_confirm_order()
    {
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => OrderStatus::PENDING,
            'order_number' => 'IND-250827-0001'
        ]);

        $response = $this->actingAs($user)
            ->putJson('/api/orders/IND-250827-0001/confirm');

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'status' => ['code' => OrderStatus::CONFIRMED->value]
                ]
            ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::CONFIRMED->value,
        ]);
    }

    public function test_can_cancel_order()
    {
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => OrderStatus::PENDING,
            'order_number' => 'IND-250827-0001'
        ]);

        $response = $this->actingAs($user)
            ->putJson('/api/orders/IND-250827-0001/cancel');

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'status' => ['code' => OrderStatus::CANCELLED->value]
                ]
            ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::CANCELLED->value,
        ]);
    }

    public function test_cannot_access_other_user_order()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        
        $order = Order::factory()->create([
            'user_id' => $user1->id,
            'order_number' => 'IND-250827-0001'
        ]);

        $response = $this->actingAs($user2)
            ->getJson('/api/orders/IND-250827-0001');

        $response->assertStatus(403);
    }

    public function test_calculates_delivery_cost_for_industrial_equipment()
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 25000]);
        
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 50000,
            'items_count' => 2
        ]);
        
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 25000,
            'total_price' => 50000
        ]);

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Иванов',
            'customer_phone' => '+79123456789',
            'customer_email' => 'ivan@example.com',
            'delivery_type' => DeliveryType::TERMINAL->value,
            'delivery_city' => 'Москва',
            'delivery_address' => 'ул. Ленина, д. 1',
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('orders', [
            'subtotal' => 50000,
            'delivery_cost' => 1000, // Фиксированная стоимость доставки
            'total_amount' => 51000, // Стоимость товаров + доставка
        ]);
    }
}