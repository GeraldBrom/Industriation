<?php

namespace App\Domain\Orders\Application\Services;

use App\Models\Cart;
use App\Domain\Orders\Domain\Entities\Order;
use App\Domain\Orders\Domain\Entities\OrderItem;
use App\Domain\Orders\Domain\Enums\DeliveryType;
use App\Domain\Orders\Domain\Enums\OrderStatus;
use App\Domain\Orders\Domain\Repositories\OrderRepositoryInterface;
use App\Domain\Orders\Domain\ValueObjects\CustomerInfo;
use App\Domain\Orders\Domain\ValueObjects\OrderNumber;
use App\Domain\Orders\Infrastructure\Services\OrderEmailNotificationService;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private OrderEmailNotificationService $emailNotificationService
    ) {}

    public function createOrderFromCart(
        Cart $cart,
        CustomerInfo $customerInfo,
        DeliveryType $deliveryType,
        ?string $deliveryCity = null,
        ?string $deliveryAddress = null,
        ?User $user = null,
        ?string $sessionId = null,
        ?string $notes = null
    ): Order {
        $this->validateDeliveryData($deliveryType, $deliveryCity, $deliveryAddress);

        return DB::transaction(function () use (
            $cart, $customerInfo, $deliveryType, $deliveryCity, 
            $deliveryAddress, $user, $sessionId, $notes
        ) {

            $order = $this->createOrder(
                $customerInfo,
                $deliveryType,
                $deliveryCity,
                $deliveryAddress,
                $user,
                $sessionId,
                $notes
            );
            $order->save();
            
            $subtotal = $this->createOrderItems($order, $cart);
            $deliveryCost = $this->calculateDeliveryCost($deliveryType, $subtotal);
            

            $order->subtotal = $subtotal;
            $order->delivery_cost = $deliveryCost;
            $order->total_amount = $subtotal + $deliveryCost;
            $order->cart_snapshot = $this->createCartSnapshot($cart);
            
            $order->save();
            
            try {
                $order->load(['items.product']);
                $this->emailNotificationService->sendOrderNotifications($order);
            } catch (\Exception $e) {
                // Не прерываем создание заказа из-за ошибки email
            }

            return $order;
        });
    }

    private function createOrder(
        CustomerInfo $customerInfo,
        DeliveryType $deliveryType,
        ?string $deliveryCity,
        ?string $deliveryAddress,
        ?User $user,
        ?string $sessionId,
        ?string $notes
    ): Order {
        return new Order([
            'user_id' => $user?->id,
            'session_id' => $sessionId,
            'customer_inn' => $customerInfo->getInn(),
            'customer_kpp' => $customerInfo->getKpp(),
            'customer_first_name' => $customerInfo->getFirstName(),
            'customer_last_name' => $customerInfo->getLastName(),
            'customer_phone' => $customerInfo->getPhone(),
            'customer_email' => $customerInfo->getEmail(),
            'delivery_type' => $deliveryType,
            'delivery_city' => $deliveryCity,
            'delivery_address' => $deliveryAddress,
            'subtotal' => 0,
            'delivery_cost' => 0,
            'total_amount' => 0,
            'currency' => 'RUB',
            'status' => OrderStatus::PENDING,
            'notes' => $notes,
        ]);
    }

    private function createOrderItems(Order $order, Cart $cart): float
    {
        $subtotal = 0;

        foreach ($cart->items as $cartItem) {
            $product = Product::find($cartItem->product_id);
            
            if (!$product) {
                throw new InvalidArgumentException("Product with ID {$cartItem->product_id} not found");
            }

            $orderItem = OrderItem::createFromCartItem($cartItem, $product);
            $orderItem->order_id = $order->id;
            $orderItem->save();

            $subtotal += $orderItem->total_price;
        }

        return $subtotal;
    }

    private function calculateDeliveryCost(DeliveryType $deliveryType, float $subtotal): float
    {
        return $deliveryType->getBaseCost();
    }

    private function createCartSnapshot(Cart $cart): array
    {
        return [
            'cart_id' => $cart->id,
            'items_count' => $cart->items_count,
            'total_amount' => $cart->total_amount,
            'created_at' => $cart->created_at->toISOString(),
            'items' => $cart->items->map(function ($item) {
                return [
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'total_price' => $item->total_price,
                ];
            })->toArray(),
        ];
    }

    private function validateDeliveryData(
        DeliveryType $deliveryType,
        ?string $deliveryCity,
        ?string $deliveryAddress
    ): void {
        if ($deliveryType->requiresCity() && empty($deliveryCity)) {
            throw new InvalidArgumentException('City is required for this delivery type');
        }

        if ($deliveryType->requiresAddress() && empty($deliveryAddress)) {
            throw new InvalidArgumentException('Address is required for this delivery type');
        }
    }

    public function confirmOrder(Order $order): bool
    {
        return $order->confirm();
    }

    public function shipOrder(Order $order): bool
    {
        return $order->ship();
    }

    public function deliverOrder(Order $order): bool
    {
        return $order->deliver();
    }

    public function cancelOrder(Order $order): bool
    {
        return $order->cancel();
    }

    public function refundOrder(Order $order): bool
    {
        return $order->refund();
    }

    public function getOrderByNumber(string $orderNumber): ?Order
    {
        return $this->orderRepository->findByOrderNumber($orderNumber);
    }

    public function getOrdersForUser(User $user, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        return $this->orderRepository->findByUser($user, $filters);
    }

    public function getOrdersForSession(string $sessionId, array $filters = []): \Illuminate\Pagination\LengthAwarePaginator
    {
        return $this->orderRepository->findBySession($sessionId, $filters);
    }
}