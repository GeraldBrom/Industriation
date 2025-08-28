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

class OrderEmailWorkingTest extends TestCase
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

    public function test_email_service_basic_functionality()
    {
        Mail::fake();

        // Создаем заказ
        $order = Order::factory()->create([
            'customer_first_name' => 'Тест',
            'customer_last_name' => 'Пользователь',
            'customer_email' => 'test@example.com',
            'order_number' => 'IND-TEST-001',
            'total_amount' => 5000
        ]);

        // Отправляем уведомления
        $emailService = new OrderEmailNotificationService();
        $result = $emailService->sendOrderNotifications($order);

        // Проверяем результат
        $this->assertTrue($result);

        // Проверяем отправку писем по классам
        Mail::assertSent(CustomerOrderConfirmation::class);
        Mail::assertSent(AdminNewOrder::class);
        Mail::assertSentCount(2);
    }

    public function test_customer_email_mailable_works()
    {
        $orderData = [
            'order_number' => 'IND-TEST-002',
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Тестов',
            'total_amount' => 10000,
            'items' => []
        ];

        $mailable = new CustomerOrderConfirmation($orderData);
        
        // Проверяем envelope
        $envelope = $mailable->envelope();
        $this->assertStringContainsString('IND-TEST-002', $envelope->subject);
        $this->assertStringContainsString('Подтверждение заказа', $envelope->subject);
        
        // Проверяем content
        $content = $mailable->content();
        $this->assertEquals('emails.orders.customer-order-confirmation', $content->view);
    }

    public function test_admin_email_mailable_works()
    {
        $orderData = [
            'order_number' => 'IND-TEST-003',
            'total_amount' => 15000,
            'items' => []
        ];

        $mailable = new AdminNewOrder($orderData);
        
        // Проверяем envelope
        $envelope = $mailable->envelope();
        $this->assertStringContainsString('IND-TEST-003', $envelope->subject);
        $this->assertStringContainsString('🚨 НОВЫЙ ЗАКАЗ', $envelope->subject);
        
        // Проверяем приоритет
        $this->assertEquals(1, $mailable->priority);
        
        // Проверяем content
        $content = $mailable->content();
        $this->assertEquals('emails.orders.admin-new-order', $content->view);
    }

    public function test_email_service_handles_invalid_email()
    {
        Mail::fake();
        
        // Создаем заказ с некорректным email
        $order = Order::factory()->create([
            'customer_email' => 'invalid-email', // Невалидный email
            'order_number' => 'IND-TEST-FAIL'
        ]);

        $emailService = new OrderEmailNotificationService();
        $result = $emailService->sendOrderNotifications($order);

        // Должно вернуть true, так как админское письмо отправится, даже если клиентское нет
        $this->assertTrue($result);
        
        // Проверяем, что админское письмо отправилось, а клиентское - нет
        Mail::assertSent(AdminNewOrder::class);
        Mail::assertNotSent(CustomerOrderConfirmation::class);
    }

    public function test_email_service_handles_empty_email()
    {
        Mail::fake();
        
        // Создаем заказ с пустым email
        $order = Order::factory()->create([
            'customer_email' => '', // Пустой email
            'order_number' => 'IND-TEST-EMPTY'
        ]);

        $emailService = new OrderEmailNotificationService();
        $result = $emailService->sendOrderNotifications($order);

        // Должно вернуть true, так как админское письмо отправится
        $this->assertTrue($result);
        
        // Проверяем, что админское письмо отправилось, а клиентское - нет
        Mail::assertSent(AdminNewOrder::class);
        Mail::assertNotSent(CustomerOrderConfirmation::class);
    }
}
