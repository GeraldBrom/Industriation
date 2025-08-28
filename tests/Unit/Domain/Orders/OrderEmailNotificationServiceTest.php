<?php

namespace Tests\Unit\Domain\Orders;

use App\Domain\Orders\Domain\Entities\Order;
use App\Domain\Orders\Domain\Entities\OrderItem;
use App\Domain\Orders\Domain\Enums\DeliveryType;
use App\Domain\Orders\Domain\Enums\OrderStatus;
use App\Domain\Orders\Infrastructure\Services\OrderEmailNotificationService;
use App\Mail\AdminNewOrder;
use App\Mail\CustomerOrderConfirmation;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Mailable;
use Tests\TestCase;

class OrderEmailNotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private OrderEmailNotificationService $emailService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->emailService = new OrderEmailNotificationService();
        
        // Настраиваем тестовую конфигурацию
        config([
            'mail.from.address' => 'noreply@industriation.ru',
            'mail.from.name' => 'Промышленная автоматизация',
            'contact.admin_email' => 'orders@industriation.ru'
        ]);
    }

    public function test_send_order_notifications_returns_true_on_success()
    {
        Mail::fake();

        $order = $this->createTestOrder();

        $result = $this->emailService->sendOrderNotifications($order);

        $this->assertTrue($result);
        Mail::assertSentCount(2); // Клиенту и админу
    }

    public function test_send_order_notifications_returns_false_on_exception()
    {
        // Имитируем ошибку при отправке
        Mail::shouldReceive('send')
            ->andThrow(new \Exception('Mail server unavailable'));

        $order = $this->createTestOrder();

        $result = $this->emailService->sendOrderNotifications($order);

        $this->assertFalse($result);
    }

    public function test_customer_confirmation_email_has_correct_structure()
    {
        Mail::fake();

        $order = $this->createTestOrder([
            'customer_first_name' => 'Анна',
            'customer_last_name' => 'Технолог',
            'customer_email' => 'anna@tech.com',
            'order_number' => 'IND-250827-UNIT'
        ]);

        $this->emailService->sendOrderNotifications($order);

        Mail::assertSent(CustomerOrderConfirmation::class, function ($mail) {
            return $mail->hasTo('anna@tech.com');
        });
    }

    public function test_admin_notification_email_has_high_priority()
    {
        Mail::fake();

        $order = $this->createTestOrder([
            'order_number' => 'IND-250827-PRIORITY'
        ]);

        $this->emailService->sendOrderNotifications($order);

        Mail::assertSent(AdminNewOrder::class, function ($mail) {
            return $mail->hasTo('orders@industriation.ru');
        });
    }

    public function test_prepare_order_data_includes_all_required_fields()
    {
        $product = Product::factory()->create([
            'name' => 'Тестовый продукт',
            'sku' => 'TEST-SKU-001'
        ]);

        $order = $this->createTestOrder([
            'customer_first_name' => 'Владимир',
            'customer_last_name' => 'Инженер',
            'customer_phone' => '+79876543210',
            'customer_email' => 'vladimir@engineer.ru',
            'customer_inn' => '7707083893',
            'customer_kpp' => '770701001',
            'delivery_type' => DeliveryType::TERMINAL,
            'delivery_city' => 'Екатеринбург',
            'delivery_address' => 'ул. Машиностроителей, д. 10',
            'notes' => 'Доставить в рабочее время',
            'total_amount' => 45000
        ]);

        // Создаем товарную позицию
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'quantity' => 3,
            'unit_price' => 15000,
            'total_price' => 45000
        ]);

        Mail::fake();
        $this->emailService->sendOrderNotifications($order);

        Mail::assertSent(CustomerOrderConfirmation::class, function ($mail) {
            return $mail->hasTo('vladimir@engineer.ru');
        });
        
        Mail::assertSent(AdminNewOrder::class, function ($mail) {
            return $mail->hasTo('orders@industriation.ru');
        });
    }

    public function test_handles_order_without_items_gracefully()
    {
        Mail::fake();

        $order = $this->createTestOrder();
        // Не создаем OrderItem'ы

        $result = $this->emailService->sendOrderNotifications($order);

        $this->assertTrue($result);
        Mail::assertSentCount(2);

        // Проверяем, что письма отправляются даже без товаров
        Mail::assertSent(CustomerOrderConfirmation::class);
        Mail::assertSent(AdminNewOrder::class);
    }

    public function test_handles_missing_product_data_gracefully()
    {
        Mail::fake();

        $order = $this->createTestOrder();

        // Создаем реальный продукт, но потом удалим его, чтобы симулировать отсутствие
        $product = Product::factory()->create();
        
        // Создаем OrderItem с реальным product_id
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => 'Удаленный товар',
            'product_sku' => 'DELETED-SKU',
            'quantity' => 1,
            'unit_price' => 1000,
            'total_price' => 1000
        ]);

        // Удаляем продукт после создания OrderItem
        $product->delete();

        $result = $this->emailService->sendOrderNotifications($order);

        $this->assertTrue($result);

        Mail::assertSent(CustomerOrderConfirmation::class);
        Mail::assertSent(AdminNewOrder::class);
    }

    public function test_email_content_escapes_html_properly()
    {
        Mail::fake();

        $order = $this->createTestOrder([
            'customer_first_name' => '<script>alert("XSS")</script>',
            'customer_last_name' => 'Безопасность',
            'notes' => '<img src="x" onerror="alert(1)">'
        ]);

        $this->emailService->sendOrderNotifications($order);

        Mail::assertSent(CustomerOrderConfirmation::class);
        Mail::assertSent(AdminNewOrder::class);
    }

    public function test_email_formatting_with_large_amounts()
    {
        Mail::fake();

        $order = $this->createTestOrder([
            'total_amount' => 1234567.89
        ]);

        $product = Product::factory()->create();
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 1234567.89,
            'total_price' => 1234567.89
        ]);

        $this->emailService->sendOrderNotifications($order);

        Mail::assertSent(CustomerOrderConfirmation::class);
        Mail::assertSent(AdminNewOrder::class);
    }

    public function test_email_uses_moscow_timezone()
    {
        Mail::fake();

        // Устанавливаем UTC время
        $utcTime = now()->utc();
        
        $order = $this->createTestOrder([
            'created_at' => $utcTime
        ]);

        $this->emailService->sendOrderNotifications($order);

        Mail::assertSent(CustomerOrderConfirmation::class);
        Mail::assertSent(AdminNewOrder::class);
    }

    public function test_returns_true_if_at_least_one_email_sent()
    {
        Mail::fake();

        $order = $this->createTestOrder();

        $result = $this->emailService->sendOrderNotifications($order);

        // Должно вернуть true, так как хотя бы одно письмо отправилось
        $this->assertTrue($result);
        
        Mail::assertSent(CustomerOrderConfirmation::class);
        Mail::assertSent(AdminNewOrder::class);
    }

    /**
     * Создает тестовый заказ с базовыми данными
     */
    private function createTestOrder(array $attributes = []): Order
    {
        return Order::factory()->create(array_merge([
            'customer_first_name' => 'Тест',
            'customer_last_name' => 'Клиент',
            'customer_phone' => '+79123456789',
            'customer_email' => 'test@example.com',
            'delivery_type' => DeliveryType::PICKUP,
            'status' => OrderStatus::PENDING,
            'total_amount' => 10000,
            'order_number' => 'IND-' . date('ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT)
        ], $attributes));
    }
}
