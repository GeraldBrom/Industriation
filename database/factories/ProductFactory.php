<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\Manufacturer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ind_product_id' => $this->faker->optional(0.7)->uuid(),
            'name' => $this->faker->optional(0.8)->words(3, true), // Добавляем поле name
            'sku' => strtoupper($this->faker->unique()->bothify('SKU-###-???')),
            'sku_org' => strtoupper($this->faker->unique()->bothify('SKUORG-###-???')),
            'upc' => $this->faker->optional(0.5)->ean13(),
            'vat_rate' => $this->faker->randomFloat(4, 0.0, 0.30),
            'price' => $this->faker->randomFloat(4, 10.0, 10000.0),
            'main_image' => $this->faker->optional(0.7)->imageUrl(640, 480, 'products'),
            'quantity' => $this->faker->numberBetween(0, 1000),
            'quantity_remote' => $this->faker->numberBetween(1, 100),
            'quantity_days' => $this->faker->optional(0.6)->numberBetween(1, 30),
            'status' => $this->faker->boolean(80),
            'is_active' => $this->faker->boolean(80),
            'is_featured' => $this->faker->boolean(20),
            'views_count' => $this->faker->numberBetween(0, 10000),
            'sales_count' => $this->faker->numberBetween(0, 1000),
            'sort_order' => $this->faker->numberBetween(0, 100),
            'manufacturer_id' => $this->faker->optional(0.7)->randomElement([Manufacturer::factory(), null]),
            'series_id' => null,
        ];
    }

    /**
     * Indicate that the product is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => true,
            'is_active' => true,
        ]);
    }

    /**
     * Indicate that the product is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }

    /**
     * Indicate that the product is in stock.
     */
    public function inStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'quantity' => $this->faker->numberBetween(1, 1000),
        ]);
    }

    /**
     * Indicate that the product is out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'quantity' => 0,
        ]);
    }

    /**
     * Indicate that the product has a specific price range.
     */
    public function priceRange(float $min, float $max): static
    {
        return $this->state(fn (array $attributes) => [
            'price' => $this->faker->randomFloat(4, $min, $max),
        ]);
    }
} 