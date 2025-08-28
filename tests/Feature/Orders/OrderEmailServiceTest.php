<?php

namespace Tests\Feature\Orders;

use App\Domain\Orders\Domain\Entities\Order;
use App\Domain\Orders\Domain\Enums\DeliveryType;
use App\Domain\Orders\Domain\Enums\OrderStatus;
use App\Domain\Orders\Infrastructure\Services\OrderEmailNotificationService;
use App\Mail\AdminNewOrder;
use App\Mail\CustomerOrderConfirmation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderEmailServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Настраиваем конфигурацию для тестов
        config([
            'mail.from.address' => 'test@industriation.ru',
            'mail.from.name' => 'Тестовый магазин',
            'contact.admin_email' => 'admin@industriation.ru'
        ]);
    }

    public function test_mailable_classes_work_correctly()
    {
        // Тестируем Mailable классы напрямую
        $orderData = [
            'order_number' => 'IND-TEST-001',
            'customer_first_name' => 'Тест',
            'customer_last_name' => 'Пользователь',
            'customer_email' => 'test@example.com',
            'total_amount' => 5000,
            'items' => [],
            'created_at' => now()->format('Y-m-d H:i:s'),
            'status' => 'pending',
            'status_label' => 'Новый'
        ];

        // Тестируем CustomerOrderConfirmation
        $customerMail = new CustomerOrderConfirmation($orderData);
        $envelope = $customerMail->envelope();
        
        $this->assertStringContainsString('IND-TEST-001', $envelope->subject);
        $this->assertStringContainsString('Подтверждение заказа', $envelope->subject);
        $this->assertNotNull($envelope->from);
        $this->assertEquals('test@industriation.ru', $envelope->from->address);

        // Тестируем AdminNewOrder
        $adminMail = new AdminNewOrder($orderData);
        $adminEnvelope = $adminMail->envelope();
        
        $this->assertStringContainsString('IND-TEST-001', $adminEnvelope->subject);
        $this->assertStringContainsString('🚨 НОВЫЙ ЗАКАЗ', $adminEnvelope->subject);
        $this->assertEquals(1, $adminMail->priority);
        $this->assertNotNull($adminEnvelope->from);
    }

    public function test_email_service_with_valid_order()
    {
        Mail::fake();

        // Создаем заказ с валидными данными
        $order = Order::factory()->create([
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Тестов',
            'customer_email' => 'ivan@test.com',
            'customer_phone' => '+79123456789',
            'order_number' => 'IND-TEST-002',
            'total_amount' => 10000,
            'delivery_type' => DeliveryType::PICKUP,
            'status' => OrderStatus::PENDING
        ]);

        // Отправляем уведомления
        $emailService = new OrderEmailNotificationService();
        $result = $emailService->sendOrderNotifications($order);

        // Проверяем результат
        $this->assertTrue($result, 'Email service should return true for valid order');

        // Проверяем отправку писем
        Mail::assertSent(CustomerOrderConfirmation::class, 1);
        Mail::assertSent(AdminNewOrder::class, 1);
        Mail::assertSentCount(2);
    }

    public function test_email_service_with_invalid_customer_email()
    {
        Mail::fake();

        // Создаем заказ с невалидным email клиента
        $order = Order::factory()->create([
            'customer_first_name' => 'Тест',
            'customer_last_name' => 'Невалидный',
            'customer_email' => 'invalid-email-format',
            'order_number' => 'IND-TEST-003',
            'total_amount' => 7500
        ]);

        $emailService = new OrderEmailNotificationService();
        $result = $emailService->sendOrderNotifications($order);

        // Должно вернуть true, так как админское письмо отправится
        $this->assertTrue($result, 'Should return true when admin email is sent');

        // Проверяем, что только админское письмо отправилось
        Mail::assertNotSent(CustomerOrderConfirmation::class);
        Mail::assertSent(AdminNewOrder::class, 1);
        Mail::assertSentCount(1);
    }

    public function test_email_service_with_empty_customer_email()
    {
        Mail::fake();

        // Создаем заказ с пустым email клиента
        $order = Order::factory()->create([
            'customer_first_name' => 'Тест',
            'customer_last_name' => 'Пустой',
            'customer_email' => '',
            'order_number' => 'IND-TEST-004',
            'total_amount' => 3000
        ]);

        $emailService = new OrderEmailNotificationService();
        $result = $emailService->sendOrderNotifications($order);

        // Должно вернуть true, так как админское письмо отправится
        $this->assertTrue($result, 'Should return true when admin email is sent');

        // Проверяем, что только админское письмо отправилось
        Mail::assertNotSent(CustomerOrderConfirmation::class);
        Mail::assertSent(AdminNewOrder::class, 1);
        Mail::assertSentCount(1);
    }

    public function test_email_content_rendering()
    {
        $orderData = [
            'id' => 1,
            'order_number' => 'IND-TEST-005',
            'status' => 'pending',
            'status_label' => 'Новый',
            'created_at' => now()->format('Y-m-d H:i:s'),
            'total_amount' => 25000,
            'items' => [
                [
                    'product_name' => 'Промышленный контроллер',
                    'product_article' => 'PLC-001',
                    'quantity' => 1,
                    'unit' => 'шт.',
                    'price' => 25000,
                    'total' => 25000,
                ]
            ],
            'customer_first_name' => 'Алексей',
            'customer_last_name' => 'Инженеров',
            'customer_phone' => '+79876543210',
            'customer_email' => 'alex@engineer.ru',
            'delivery_type' => 'pickup',
            'delivery_type_label' => 'Самовывоз',
            'user_id' => null,
        ];

        // Проверяем, что шаблоны рендерятся без ошибок
        $customerMail = new CustomerOrderConfirmation($orderData);
        $customerContent = $customerMail->content();
        
        $this->assertEquals('emails.orders.customer-order-confirmation', $customerContent->view);
        $this->assertArrayHasKey('order', $customerContent->with);
        $this->assertEquals($orderData, $customerContent->with['order']);

        $adminMail = new AdminNewOrder($orderData);
        $adminContent = $adminMail->content();
        
        $this->assertEquals('emails.orders.admin-new-order', $adminContent->view);
        $this->assertArrayHasKey('order', $adminContent->with);
        $this->assertEquals($orderData, $adminContent->with['order']);
    }
}
