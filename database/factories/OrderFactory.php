<?php

namespace Database\Factories;

use App\Domain\Orders\Domain\Entities\Order;
use App\Domain\Orders\Domain\Enums\DeliveryType;
use App\Domain\Orders\Domain\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domain\Orders\Domain\Entities\Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = $this->faker->randomFloat(2, 1000, 100000);
        $deliveryType = $this->faker->randomElement([DeliveryType::PICKUP, DeliveryType::TERMINAL]);
        $deliveryCost = $deliveryType === DeliveryType::PICKUP ? 0 : $this->faker->randomFloat(2, 500, 2000);

        return [
            'user_id' => null, // В тестах создавать отдельно при необходимости
            'session_id' => $this->faker->uuid,
            'customer_first_name' => $this->faker->firstName,
            'customer_last_name' => $this->faker->lastName,
            'customer_phone' => '+79' . $this->faker->randomNumber(9, true),
            'customer_email' => $this->faker->email,
            'customer_inn' => $this->faker->optional()->numerify('##########'),
            'customer_kpp' => $this->faker->optional()->numerify('#########'),
            'delivery_type' => $deliveryType,
            'delivery_city' => $deliveryType === DeliveryType::TERMINAL ? $this->faker->city : null,
            'delivery_address' => $deliveryType === DeliveryType::TERMINAL ? $this->faker->address : null,
            'subtotal' => $subtotal,
            'delivery_cost' => $deliveryCost,
            'total_amount' => $subtotal + $deliveryCost,
            'currency' => 'RUB',
            'status' => OrderStatus::PENDING,
            'notes' => $this->faker->optional()->sentence,
            'cart_snapshot' => null,
        ];
    }

    /**
     * Create order for anonymous user (guest)
     */
    public function guest(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
        ]);
    }

    /**
     * Create confirmed order
     */
    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::CONFIRMED,
            'confirmed_at' => $this->faker->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Create shipped order
     */
    public function shipped(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::SHIPPED,
            'confirmed_at' => $this->faker->dateTimeBetween('-2 weeks', '-1 week'),
            'shipped_at' => $this->faker->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Create delivered order
     */
    public function delivered(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::DELIVERED,
            'confirmed_at' => $this->faker->dateTimeBetween('-3 weeks', '-2 weeks'),
            'shipped_at' => $this->faker->dateTimeBetween('-2 weeks', '-1 week'),
            'delivered_at' => $this->faker->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Create cancelled order
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::CANCELLED,
        ]);
    }

    /**
     * Create order with terminal delivery
     */
    public function withTerminalDelivery(): static
    {
        return $this->state(fn (array $attributes) => [
            'delivery_type' => DeliveryType::TERMINAL,
            'delivery_city' => $this->faker->city,
            'delivery_address' => $this->faker->address,
            'delivery_cost' => $this->faker->randomFloat(2, 500, 2000),
            'total_amount' => $attributes['subtotal'] + $this->faker->randomFloat(2, 500, 2000),
        ]);
    }
}
