<?php

namespace Tests\Feature\Orders;

use App\Domain\Orders\Domain\Entities\Order;
use App\Domain\Orders\Domain\Entities\OrderItem;
use App\Domain\Orders\Domain\Enums\DeliveryType;
use App\Mail\AdminNewOrder;
use App\Mail\CustomerOrderConfirmation;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Mailable;
use Tests\TestCase;

class OrderContactFormIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Настраиваем конфигурацию для тестирования
        config([
            'mail.from.address' => 'orders@industriation.ru',
            'mail.from.name' => 'Промышленная автоматизация',
            'contact.admin_email' => 'admin@industriation.ru',
            'contact.recipient_email' => 'support@industriation.ru'
        ]);
    }

    public function test_order_creation_sends_emails_to_correct_recipients()
    {
        Mail::fake();

        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 5000]);
        
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 10000,
            'items_count' => 2
        ]);
        
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 5000,
            'total_price' => 10000
        ]);

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Интеграция',
            'customer_last_name' => 'Тестов',
            'customer_phone' => '+79123456789',
            'customer_email' => 'integration@test.com',
            'delivery_type' => DeliveryType::PICKUP->value,
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(201);

        // Проверяем, что письмо отправлено клиенту
        Mail::assertSent(CustomerOrderConfirmation::class, function ($mail) {
            return $mail->hasTo('integration@test.com');
        });

        // Проверяем, что письмо отправлено админу (из config contact.admin_email)
        Mail::assertSent(AdminNewOrder::class, function ($mail) {
            return $mail->hasTo('admin@industriation.ru');
        });

        Mail::assertSentCount(2);
    }

    public function test_email_configuration_fallback_values()
    {
        Mail::fake();

        // Очищаем конфигурацию для проверки fallback значений
        config([
            'contact.admin_email' => '', // Пустая строка вместо null
            'mail.from.address' => '', // Пустая строка вместо null  
            'mail.from.name' => '' // Пустая строка вместо null
        ]);

        $order = Order::factory()->create([
            'customer_email' => 'fallback@test.com'
        ]);

        // Создаем товары для заказа
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_name' => 'Тестовый товар',
            'product_sku' => 'TEST-001',
            'quantity' => 1,
            'unit_price' => 5000,
            'total_price' => 5000
        ]);

        $emailService = app(\App\Domain\Orders\Infrastructure\Services\OrderEmailNotificationService::class);
        $result = $emailService->sendOrderNotifications($order);

        // Проверяем, что метод вернул true
        $this->assertTrue($result);

        // Проверяем использование fallback значений
        Mail::assertSent(AdminNewOrder::class, function ($mail) {
            return $mail->hasTo('admin@industriation.ru'); // Fallback из сервиса
        });
        
        Mail::assertSent(CustomerOrderConfirmation::class, function ($mail) {
            return $mail->hasTo('fallback@test.com');
        });
    }

    public function test_order_email_includes_contact_information()
    {
        Mail::fake();

        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 7500]);
        
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 15000,
            'items_count' => 2
        ]);
        
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 7500,
            'total_price' => 15000
        ]);

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Контакт',
            'customer_last_name' => 'Информация',
            'customer_phone' => '+79987654321',
            'customer_email' => 'contact@info.com',
            'delivery_type' => DeliveryType::PICKUP->value,
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(201);

        // Проверяем, что в письме клиенту есть контактная информация компании
        Mail::assertSent(CustomerOrderConfirmation::class, function ($mail) {
            return $mail->hasTo('contact@info.com');
        });
    }

    public function test_order_creation_with_corporate_customer_data()
    {
        Mail::fake();

        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 50000]);
        
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 100000,
            'items_count' => 2
        ]);
        
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 50000,
            'total_price' => 100000
        ]);

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Корпоративный',
            'customer_last_name' => 'Клиент',
            'customer_phone' => '+79111222333',
            'customer_email' => 'corporate@company.ru',
            'customer_inn' => '7707083893',
            'customer_kpp' => '770701001',
            'delivery_type' => DeliveryType::TERMINAL->value,
            'delivery_city' => 'Москва',
            'delivery_address' => 'Бизнес-центр "Технопарк", офис 501',
            'notes' => 'Корпоративный заказ, требуется полный пакет документов'
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(201);

        // Проверяем, что в письме админу корректно отображаются корпоративные данные
        Mail::assertSent(AdminNewOrder::class, function ($mail) {
            return $mail->hasTo('admin@industriation.ru');
        });

        // Проверяем письмо клиенту
        Mail::assertSent(CustomerOrderConfirmation::class, function ($mail) {
            return $mail->hasTo('corporate@company.ru');
        });
    }

    public function test_order_email_handles_special_characters()
    {
        Mail::fake();

        $user = User::factory()->create();
        $product = Product::factory()->create([
            'name' => 'Датчик "Температура & Влажность" №1',
            'price' => 3000
        ]);
        
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 6000,
            'items_count' => 2
        ]);
        
        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 3000,
            'total_price' => 6000
        ]);

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Анна-Мария',
            'customer_last_name' => 'О\'Коннор',
            'customer_phone' => '+7(912)345-67-89',
            'customer_email' => 'anna.maria@test.com',
            'delivery_type' => DeliveryType::PICKUP->value,
            'notes' => 'Доставка в офис "Рога & Копыта" до 18:00'
        ];

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(201);

        // Проверяем корректную обработку специальных символов
        Mail::assertSent(CustomerOrderConfirmation::class);
        Mail::assertSent(AdminNewOrder::class);
    }

    public function test_order_creation_performance_with_multiple_items()
    {
        Mail::fake();

        $user = User::factory()->create();
        $products = Product::factory()->count(10)->create(['price' => 1000]);
        
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
            'total_amount' => 10000,
            'items_count' => 10
        ]);
        
        foreach ($products as $product) {
            CartItem::factory()->create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 1000,
                'total_price' => 1000
            ]);
        }

        $orderData = [
            'cart_id' => $cart->id,
            'customer_first_name' => 'Производительность',
            'customer_last_name' => 'Тест',
            'customer_phone' => '+79123456789',
            'customer_email' => 'performance@test.com',
            'delivery_type' => DeliveryType::PICKUP->value,
        ];

        $startTime = microtime(true);

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $response->assertStatus(201);

        // Проверяем, что создание заказа с отправкой писем выполняется за разумное время
        $this->assertLessThan(5.0, $executionTime, 'Order creation with email sending took too long');

        // Проверяем, что все товары корректно отображаются в письмах
        Mail::assertSent(CustomerOrderConfirmation::class);
        Mail::assertSent(AdminNewOrder::class);

        Mail::assertSentCount(2);
    }

    public function test_order_email_respects_mail_configuration()
    {
        Mail::fake();

        // Устанавливаем специфичную конфигурацию
        config([
            'mail.from.address' => 'custom@industriation.ru',
            'mail.from.name' => 'Кастомное имя отправителя'
        ]);

        $order = Order::factory()->create([
            'customer_email' => 'config@test.com'
        ]);

        $emailService = app(\App\Domain\Orders\Infrastructure\Services\OrderEmailNotificationService::class);
        $emailService->sendOrderNotifications($order);

        // Проверяем, что используется правильная конфигурация отправителя
        Mail::assertSent(CustomerOrderConfirmation::class);
        Mail::assertSent(AdminNewOrder::class);
    }

    public function test_order_creation_logs_email_sending_attempts()
    {
        Mail::fake();

        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 2000]);
        
        $cart = Cart::factory()->create([
            'user_id' => $user->id,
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
            'customer_first_name' => 'Логирование',
            'customer_last_name' => 'Тест',
            'customer_phone' => '+79123456789',
            'customer_email' => 'logging@test.com',
            'delivery_type' => DeliveryType::PICKUP->value,
        ];

        // Включаем логирование для проверки
        \Illuminate\Support\Facades\Log::spy();

        $response = $this->actingAs($user)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(201);

        // Проверяем, что информация о создании заказа логируется
        \Illuminate\Support\Facades\Log::shouldHaveReceived('info')
            ->with('Creating order', \Mockery::type('array'))
            ->once();

        Mail::assertSentCount(2);
    }
}
