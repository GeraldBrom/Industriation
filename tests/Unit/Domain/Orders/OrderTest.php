<?php

namespace Tests\Unit\Domain\Orders;

use App\Domain\Orders\Domain\Entities\Order;
use App\Domain\Orders\Domain\Enums\DeliveryType;
use App\Domain\Orders\Domain\Enums\OrderStatus;
use App\Domain\Orders\Domain\ValueObjects\CustomerInfo;
use App\Domain\Orders\Domain\ValueObjects\OrderNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;
    public function test_creates_order_with_generated_number()
    {
        $order = Order::create([
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Иванов',
            'customer_phone' => '+79123456789',
            'customer_email' => 'ivan@example.com',
            'delivery_type' => DeliveryType::PICKUP,
            'subtotal' => 1000,
            'delivery_cost' => 0,
            'total_amount' => 1000,
            'status' => OrderStatus::PENDING,
        ]);

        $this->assertNotNull($order->order_number);
        $this->assertStringStartsWith('IND-', $order->order_number);
    }

    public function test_can_get_customer_info()
    {
        $order = new Order([
            'customer_inn' => '1234567890',
            'customer_kpp' => '123456789',
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Иванов',
            'customer_phone' => '+79123456789',
            'customer_email' => 'ivan@example.com',
        ]);

        $customerInfo = $order->getCustomerInfo();

        $this->assertInstanceOf(CustomerInfo::class, $customerInfo);
        $this->assertEquals('1234567890', $customerInfo->getInn());
        $this->assertEquals('123456789', $customerInfo->getKpp());
        $this->assertEquals('Иван', $customerInfo->getFirstName());
        $this->assertEquals('Иванов', $customerInfo->getLastName());
        $this->assertEquals('Иван Иванов', $customerInfo->getFullName());
        $this->assertTrue($customerInfo->isLegalEntity());
    }

    public function test_can_transition_status()
    {
        $order = Order::create([
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Иванов',
            'customer_phone' => '+79123456789',
            'customer_email' => 'ivan@example.com',
            'delivery_type' => DeliveryType::PICKUP,
            'subtotal' => 1000,
            'delivery_cost' => 0,
            'total_amount' => 1000,
            'status' => OrderStatus::PENDING,
        ]);

        $this->assertTrue($order->updateStatus(OrderStatus::CONFIRMED));
        $this->assertEquals(OrderStatus::CONFIRMED, $order->status);
        $this->assertNotNull($order->confirmed_at);
    }

    public function test_cannot_invalid_status_transition()
    {
        $order = new Order([
            'status' => OrderStatus::DELIVERED,
        ]);

        $this->assertFalse($order->updateStatus(OrderStatus::PENDING));
        $this->assertEquals(OrderStatus::DELIVERED, $order->status);
    }

    public function test_calculates_total_correctly()
    {
        $order = new Order([
            'subtotal' => 1000,
            'delivery_cost' => 300,
        ]);

        $order->calculateTotal();

        $this->assertEquals(1300, $order->total_amount);
    }

    public function test_confirms_order()
    {
        $order = Order::create([
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Иванов',
            'customer_phone' => '+79123456789',
            'customer_email' => 'ivan@example.com',
            'delivery_type' => DeliveryType::PICKUP,
            'subtotal' => 1000,
            'delivery_cost' => 0,
            'total_amount' => 1000,
            'status' => OrderStatus::PENDING,
        ]);

        $this->assertTrue($order->confirm());
        $this->assertEquals(OrderStatus::CONFIRMED, $order->status);
        $this->assertNotNull($order->confirmed_at);
    }

    public function test_ships_order()
    {
        $order = Order::create([
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Иванов',
            'customer_phone' => '+79123456789',
            'customer_email' => 'ivan@example.com',
            'delivery_type' => DeliveryType::PICKUP,
            'subtotal' => 1000,
            'delivery_cost' => 0,
            'total_amount' => 1000,
            'status' => OrderStatus::PROCESSING,
        ]);

        $this->assertTrue($order->ship());
        $this->assertEquals(OrderStatus::SHIPPED, $order->status);
        $this->assertNotNull($order->shipped_at);
    }

    public function test_delivers_order()
    {
        $order = Order::create([
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Иванов',
            'customer_phone' => '+79123456789',
            'customer_email' => 'ivan@example.com',
            'delivery_type' => DeliveryType::PICKUP,
            'subtotal' => 1000,
            'delivery_cost' => 0,
            'total_amount' => 1000,
            'status' => OrderStatus::SHIPPED,
        ]);

        $this->assertTrue($order->deliver());
        $this->assertEquals(OrderStatus::DELIVERED, $order->status);
        $this->assertNotNull($order->delivered_at);
    }

    public function test_cancels_order()
    {
        $order = Order::create([
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Иванов',
            'customer_phone' => '+79123456789',
            'customer_email' => 'ivan@example.com',
            'delivery_type' => DeliveryType::PICKUP,
            'subtotal' => 1000,
            'delivery_cost' => 0,
            'total_amount' => 1000,
            'status' => OrderStatus::PENDING,
        ]);

        $this->assertTrue($order->cancel());
        $this->assertEquals(OrderStatus::CANCELLED, $order->status);
    }

    public function test_gets_full_customer_name()
    {
        $order = new Order([
            'customer_first_name' => 'Иван',
            'customer_last_name' => 'Иванов',
        ]);

        $this->assertEquals('Иван Иванов', $order->getFullCustomerName());
    }

    public function test_checks_if_order_is_completed()
    {
        $pendingOrder = new Order(['status' => OrderStatus::PENDING]);
        $deliveredOrder = new Order(['status' => OrderStatus::DELIVERED]);
        $cancelledOrder = new Order(['status' => OrderStatus::CANCELLED]);

        $this->assertFalse($pendingOrder->isCompleted());
        $this->assertTrue($deliveredOrder->isCompleted());
        $this->assertTrue($cancelledOrder->isCompleted());
    }

    public function test_checks_if_order_is_active()
    {
        $pendingOrder = new Order(['status' => OrderStatus::PENDING]);
        $shippedOrder = new Order(['status' => OrderStatus::SHIPPED]);
        $deliveredOrder = new Order(['status' => OrderStatus::DELIVERED]);

        $this->assertTrue($pendingOrder->isActive());
        $this->assertTrue($shippedOrder->isActive());
        $this->assertFalse($deliveredOrder->isActive());
    }
}