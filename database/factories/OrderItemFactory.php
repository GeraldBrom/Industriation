<?php

namespace Database\Factories;

use App\Domain\Orders\Domain\Entities\Order;
use App\Domain\Orders\Domain\Entities\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domain\Orders\Domain\Entities\OrderItem>
 */
class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = $this->faker->numberBetween(1, 10);
        $unitPrice = $this->faker->randomFloat(2, 100, 50000);
        $totalPrice = $quantity * $unitPrice;

        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'product_sku' => $this->faker->unique()->regexify('[A-Z]{3}-[0-9]{3}-[0-9]{3}'),
            'product_name' => $this->faker->words(3, true),
            'product_description' => $this->faker->optional()->sentence,
            'product_image_url' => $this->faker->optional()->imageUrl(400, 400, 'technics'),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_price' => $totalPrice,
            'product_attributes' => $this->faker->optional()->randomElements([
                'color' => $this->faker->colorName,
                'size' => $this->faker->randomElement(['S', 'M', 'L', 'XL']),
                'material' => $this->faker->randomElement(['Steel', 'Aluminum', 'Plastic']),
                'voltage' => $this->faker->randomElement(['12V', '24V', '220V']),
                'power' => $this->faker->numberBetween(10, 1000) . 'W'
            ], $this->faker->numberBetween(0, 3)),
        ];
    }

    /**
     * Create order item with specific product
     */
    public function forProduct(Product $product): static
    {
        return $this->state(fn (array $attributes) => [
            'product_id' => $product->id,
            'product_sku' => $product->sku,
            'product_name' => $product->name,
            'product_description' => $product->description,
            'product_image_url' => $product->getImageUrl(),
            'unit_price' => $product->price,
            'total_price' => $attributes['quantity'] * $product->price,
        ]);
    }

    /**
     * Create order item with specific quantity
     */
    public function withQuantity(int $quantity): static
    {
        return $this->state(fn (array $attributes) => [
            'quantity' => $quantity,
            'total_price' => $quantity * $attributes['unit_price'],
        ]);
    }

    /**
     * Create order item with specific price
     */
    public function withPrice(float $unitPrice): static
    {
        return $this->state(fn (array $attributes) => [
            'unit_price' => $unitPrice,
            'total_price' => $attributes['quantity'] * $unitPrice,
        ]);
    }

    /**
     * Create order item without product (orphaned)
     */
    public function orphaned(): static
    {
        return $this->state(fn (array $attributes) => [
            'product_id' => 99999, // Non-existent product ID
            'product_sku' => 'UNKNOWN-SKU',
            'product_name' => 'Неизвестный товар',
            'product_description' => 'Товар не найден в системе',
            'product_image_url' => null,
        ]);
    }

    /**
     * Create industrial equipment item
     */
    public function industrialEquipment(): static
    {
        $industrialNames = [
            'Промышленный контроллер PLC-500',
            'Датчик температуры TMP-300',
            'Сервопривод SRV-1000',
            'Частотный преобразователь VFD-750',
            'Промышленный робот ARM-2000',
            'Система автоматизации AUTO-PRO',
            'Датчик давления PRS-400',
            'Электродвигатель MTR-1500'
        ];

        return $this->state(fn (array $attributes) => [
            'product_name' => $this->faker->randomElement($industrialNames),
            'product_sku' => $this->faker->regexify('[A-Z]{3}-[0-9]{4}-[A-Z]{2}'),
            'unit_price' => $this->faker->randomFloat(2, 5000, 200000),
            'total_price' => $attributes['quantity'] * $this->faker->randomFloat(2, 5000, 200000),
            'product_attributes' => [
                'voltage' => $this->faker->randomElement(['12V', '24V', '220V', '380V']),
                'power' => $this->faker->numberBetween(100, 5000) . 'W',
                'protection_class' => $this->faker->randomElement(['IP54', 'IP65', 'IP67']),
                'material' => $this->faker->randomElement(['Steel', 'Stainless Steel', 'Aluminum']),
                'certification' => $this->faker->randomElement(['CE', 'GOST', 'ISO'])
            ]
        ]);
    }
}
