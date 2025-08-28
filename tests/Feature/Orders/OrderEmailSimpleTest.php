<?php

namespace Tests\Feature\Orders;

use App\Domain\Orders\Domain\Entities\Order;
use App\Domain\Orders\Domain\Entities\OrderItem;
use App\Domain\Orders\Domain\Enums\DeliveryType;
use App\Domain\Orders\Domain\Enums\OrderStatus;
use App\Domain\Orders\Infrastructure\Services\OrderEmailNotificationService;
use App\Mail\AdminNewOrder;
use App\Mail\CustomerOrderConfirmation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderEmailSimpleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Настраиваем тестовую конфигурацию для email
        config([
            'mail.from.address' => 'test@industriation.ru',
            'mail.from.name' => 'Тестовый магазин',
            'contact.admin_email' => 'admin@industriation.ru'
        ]);
    }

    public function test_email_service_sends_customer_and_admin_emails()
    {
        Mail::fake();

        // Создаем простой заказ с товарами
        $order = Order::factory()->create([
            'customer_first_name' => 'Тест',
            'customer_last_name' => 'Пользователь',
            'customer_email' => 'test@example.com',
            'customer_phone' => '+79123456789',
            'order_number' => 'IND-250827-TEST',
            'total_amount' => 10000,
            'delivery_type' => DeliveryType::PICKUP,
            'status' => OrderStatus::PENDING
        ]);

        // Создаем товары для заказа
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_name' => 'Тестовый товар',
            'product_sku' => 'TEST-001',
            'quantity' => 1,
            'unit_price' => 10000,
            'total_price' => 10000
        ]);

        // Отправляем уведомления
        $emailService = new OrderEmailNotificationService();
        $result = $emailService->sendOrderNotifications($order);

        // Проверяем результат
        $this->assertTrue($result);

        // Проверяем отправку писем
        Mail::assertSent(CustomerOrderConfirmation::class, function ($mail) {
            return $mail->hasTo('test@example.com');
        });

        Mail::assertSent(AdminNewOrder::class, function ($mail) {
            return $mail->hasTo('admin@industriation.ru');
        });

        Mail::assertSentCount(2);
    }

    public function test_customer_email_has_correct_subject()
    {
        Mail::fake();

        $order = Order::factory()->create([
            'customer_email' => 'customer@test.com',
            'order_number' => 'IND-250827-SUBJ'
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

        $emailService = new OrderEmailNotificationService();
        $emailService->sendOrderNotifications($order);

        Mail::assertSent(CustomerOrderConfirmation::class, function ($mail) {
            return str_contains($mail->envelope()->subject, 'Подтверждение заказа №IND-250827-SUBJ');
        });
    }

    public function test_admin_email_has_high_priority()
    {
        Mail::fake();

        $order = Order::factory()->create([
            'order_number' => 'IND-250827-PRIO'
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

        $emailService = new OrderEmailNotificationService();
        $emailService->sendOrderNotifications($order);

        Mail::assertSent(AdminNewOrder::class, function ($mail) {
            return $mail->priority === 1 &&
                   str_contains($mail->envelope()->subject, '🚨 НОВЫЙ ЗАКАЗ №IND-250827-PRIO');
        });
    }

    public function test_email_templates_render_correctly()
    {
        $orderData = [
            'id' => 1,
            'order_number' => 'IND-250827-RENDER',
            'status' => 'pending',
            'status_label' => 'Новый',
            'created_at' => now()->format('Y-m-d H:i:s'),
            'total_amount' => 15000,
            'items' => [
                [
                    'product_name' => 'Тестовый товар',
                    'product_article' => 'TEST-001',
                    'quantity' => 2,
                    'unit' => 'шт.',
                    'price' => 7500,
                    'total' => 15000,
                ]
            ],
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Тестов',
            'customer_phone' => '+79123456789',
            'customer_email' => 'ivan@test.com',
            'delivery_type' => 'pickup',
            'delivery_type_label' => 'Самовывоз',
            'user_id' => null,
        ];

        // Тестируем письмо клиенту
        $customerMail = new CustomerOrderConfirmation($orderData);
        $customerContent = $customerMail->content()->view;
        $this->assertEquals('emails.orders.customer-order-confirmation', $customerContent);

        // Тестируем письмо админу
        $adminMail = new AdminNewOrder($orderData);
        $adminContent = $adminMail->content()->view;
        $this->assertEquals('emails.orders.admin-new-order', $adminContent);
    }
}
