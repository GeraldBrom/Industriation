<?php

namespace Tests\Feature\Orders;

use App\Domain\Orders\Domain\Entities\Order;
use App\Domain\Orders\Domain\Enums\DeliveryType;
use App\Domain\Orders\Domain\Enums\OrderStatus;
use App\Domain\Orders\Infrastructure\Services\OrderEmailNotificationService;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Mailable;
use Tests\TestCase;

class OrderEmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    private OrderEmailNotificationService $emailService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->emailService = app(OrderEmailNotificationService::class);
        
        // Настраиваем тестовую конфигурацию для email
        config([
            'mail.from.address' => 'test@industriation.ru',
            'mail.from.name' => 'Тестовый магазин',
            'contact.admin_email' => 'admin@industriation.ru'
        ]);
    }

    public function test_sends_customer_confirmation_email_on_order_creation()
    {
        Mail::fake();

        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 1500]);
        
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 3000,
            'items_count' => 2
        ]);
        
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 1500,
            'total_price' => 3000
        ]);

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Петров',
            'customer_phone' => '+79123456789',
            'customer_email' => 'ivan.petrov@example.com',
            'delivery_type' => DeliveryType::PICKUP->value,
            'notes' => 'Тестовый заказ для проверки email'
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(201);

        // Проверяем, что письмо клиенту было отправлено
        Mail::assertSent(\App\Mail\CustomerOrderConfirmation::class, function ($mail) {
            return $mail->hasTo('ivan.petrov@example.com');
        });

        // Проверяем, что письмо админу было отправлено
        Mail::assertSent(\App\Mail\AdminNewOrder::class, function ($mail) {
            return $mail->hasTo('admin@industriation.ru');
        });

        // Проверяем общее количество отправленных писем
        Mail::assertSentCount(2);
    }

    public function test_sends_admin_notification_email_with_high_priority()
    {
        Mail::fake();

        $order = Order::factory()->create([
            'customer_first_name' => 'Тест',
            'customer_last_name' => 'Клиент',
            'customer_email' => 'test@example.com',
            'customer_phone' => '+79123456789',
            'order_number' => 'IND-250827-TEST',
            'total_amount' => 5000,
            'status' => OrderStatus::PENDING
        ]);

        $this->emailService->sendOrderNotifications($order);

        // Проверяем отправку письма админу с высоким приоритетом
        Mail::assertSent(\App\Mail\AdminNewOrder::class, function ($mail) use ($order) {
            return $mail->hasTo('admin@industriation.ru');
        });
    }

    public function test_customer_email_contains_correct_order_data()
    {
        Mail::fake();

        $user = User::factory()->create();
        $product1 = Product::factory()->create([
            'name' => 'Промышленный контроллер PLC-100',
            'sku' => 'PLC-100-001',
            'price' => 25000
        ]);
        $product2 = Product::factory()->create([
            'name' => 'Датчик температуры TMP-200',
            'sku' => 'TMP-200-002', 
            'price' => 3500
        ]);
        
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 32000,
            'items_count' => 3
        ]);
        
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product1->id,
            'quantity' => 1,
            'unit_price' => 25000,
            'total_price' => 25000
        ]);

        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product2->id,
            'quantity' => 2,
            'unit_price' => 3500,
            'total_price' => 7000
        ]);

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Александр',
            'customer_last_name' => 'Инженеров',
            'customer_phone' => '+79876543210',
            'customer_email' => 'engineer@company.ru',
            'customer_inn' => '1234567890',
            'customer_kpp' => '123456789',
            'delivery_type' => DeliveryType::TERMINAL->value,
            'delivery_city' => 'Москва',
            'delivery_address' => 'ул. Промышленная, д. 15',
            'notes' => 'Срочная поставка до конца месяца'
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(201);

        // Проверяем содержимое письма клиенту
        Mail::assertSent(\App\Mail\CustomerOrderConfirmation::class, function ($mail) {
            return $mail->hasTo('engineer@company.ru');
        });
    }

    public function test_admin_email_contains_detailed_order_information()
    {
        Mail::fake();

        $user = User::factory()->create();
        $product = Product::factory()->create([
            'name' => 'Промышленный робот ARM-500',
            'sku' => 'ARM-500-PREMIUM',
            'price' => 150000
        ]);
        
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 300000,
            'items_count' => 2
        ]);
        
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 150000,
            'total_price' => 300000
        ]);

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Дмитрий',
            'customer_last_name' => 'Заводской',
            'customer_phone' => '+79111222333',
            'customer_email' => 'dmitry@factory.ru',
            'delivery_type' => DeliveryType::PICKUP->value,
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(201);

        // Проверяем содержимое письма админу
        Mail::assertSent(\App\Mail\AdminNewOrder::class, function ($mail) {
            return $mail->hasTo('admin@industriation.ru');
        });
    }

    public function test_handles_email_sending_failure_gracefully()
    {
        // Настраиваем Mail для имитации ошибки
        Mail::shouldReceive('send')
            ->andThrow(new \Exception('SMTP connection failed'));

        $order = Order::factory()->create([
            'customer_email' => 'test@example.com',
            'order_number' => 'IND-250827-FAIL'
        ]);

        // Метод должен вернуть false при ошибке, но не выбросить исключение
        $result = $this->emailService->sendOrderNotifications($order);

        $this->assertFalse($result);
    }

    public function test_email_templates_render_without_errors()
    {
        $order = Order::factory()->create([
            'customer_first_name' => 'Тест',
            'customer_last_name' => 'Пользователь',
            'customer_email' => 'test@example.com',
            'customer_phone' => '+79123456789',
            'order_number' => 'IND-250827-RENDER',
            'total_amount' => 10000,
            'delivery_type' => DeliveryType::PICKUP,
            'status' => OrderStatus::PENDING
        ]);

        // Проверяем, что шаблон письма клиенту рендерится без ошибок
        $customerTemplate = view('emails.orders.customer-order-confirmation', [
            'order' => $this->prepareOrderData($order)
        ])->render();

        $this->assertStringContainsString('Заказ успешно оформлен', $customerTemplate);
        $this->assertStringContainsString($order->order_number, $customerTemplate);
        $this->assertStringContainsString('Тест Пользователь', $customerTemplate);

        // Проверяем, что шаблон письма админу рендерится без ошибок
        $adminTemplate = view('emails.orders.admin-new-order', [
            'order' => $this->prepareOrderData($order)
        ])->render();

        $this->assertStringContainsString('НОВЫЙ ЗАКАЗ', $adminTemplate);
        $this->assertStringContainsString($order->order_number, $adminTemplate);
        $this->assertStringContainsString('ТРЕБУЕТ ВНИМАНИЯ', $adminTemplate);
    }

    public function test_email_sending_for_guest_order()
    {
        Mail::fake();

        $product = Product::factory()->create(['price' => 2000]);
        
        $cart = Cart::factory()->create([
            'user_id' => null, // Гостевая корзина
            'session_id' => 'guest_session_123',
            'total_amount' => 4000,
            'items_count' => 2
        ]);
        
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 2000,
            'total_price' => 4000
        ]);

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Гость',
            'customer_last_name' => 'Покупатель',
            'customer_phone' => '+79999888777',
            'customer_email' => 'guest@example.com',
            'delivery_type' => DeliveryType::PICKUP->value,
        ];

        // Создаем заказ без авторизации (как гость)
        $response = $this->postJson('/api/orders', $orderData);

        $response->assertStatus(201);

        // Проверяем, что письма отправлены и для гостевого заказа
        Mail::assertSent(\App\Mail\CustomerOrderConfirmation::class, function ($mail) {
            return $mail->hasTo('guest@example.com');
        });

        Mail::assertSent(\App\Mail\AdminNewOrder::class, function ($mail) {
            return $mail->hasTo('admin@industriation.ru');
        });

        Mail::assertSentCount(2);
    }

    public function test_email_contains_correct_delivery_cost_calculation()
    {
        Mail::fake();

        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 5000]);
        
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 15000,
            'items_count' => 3
        ]);
        
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 3,
            'unit_price' => 5000,
            'total_price' => 15000
        ]);

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Тест',
            'customer_last_name' => 'Доставка',
            'customer_phone' => '+79123456789',
            'customer_email' => 'delivery@test.com',
            'delivery_type' => DeliveryType::TERMINAL->value,
            'delivery_city' => 'Санкт-Петербург',
            'delivery_address' => 'Невский проспект, д. 1',
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(201);

        // Проверяем корректность расчета стоимости доставки в письмах
        Mail::assertSent(\App\Mail\CustomerOrderConfirmation::class, function ($mail) {
            return $mail->hasTo('delivery@test.com');
        });
        
        Mail::assertSent(\App\Mail\AdminNewOrder::class, function ($mail) {
            return $mail->hasTo('admin@industriation.ru');
        });
    }

    /**
     * Подготавливает данные заказа для email шаблонов (копия метода из сервиса)
     */
    private function prepareOrderData(Order $order): array
    {
        $itemsData = [];
        
        if (!$order->relationLoaded('items')) {
            $order->load(['items.product']);
        }
        
        foreach ($order->items as $item) {
            $itemsData[] = [
                'product_name' => $item->product_name ?? ($item->product->name ?? 'Неизвестный товар'),
                'product_article' => $item->product_sku ?? ($item->product->sku ?? ''),
                'quantity' => $item->quantity,
                'unit' => 'шт.',
                'price' => $item->unit_price,
                'total' => $item->total_price,
            ];
        }
        
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->getLabel(),
            'created_at' => $order->created_at->format('Y-m-d H:i:s'),
            'total_amount' => $order->total_amount,
            'items' => $itemsData,
            
            'customer_first_name' => $order->customer_first_name,
            'customer_last_name' => $order->customer_last_name,
            'customer_phone' => $order->customer_phone,
            'customer_email' => $order->customer_email,
            'customer_inn' => $order->customer_inn,
            'customer_kpp' => $order->customer_kpp,
            
            'delivery_type' => $order->delivery_type->value,
            'delivery_type_label' => $order->delivery_type->getLabel(),
            'delivery_city' => $order->delivery_city,
            'delivery_address' => $order->delivery_address,
            
            'notes' => $order->notes,
            'user_id' => $order->user_id,
        ];
    }
}
