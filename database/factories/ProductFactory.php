<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Product::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->words(3, true);
        $slug = Str::slug($name);
        
        return [
            'name' => $name,
            'slug' => $slug,
            'description' => $this->faker->paragraphs(2, true),
            'short_description' => $this->faker->sentence(15),
            'full_description' => $this->faker->paragraphs(4, true),
            
            'sku' => strtoupper($this->faker->unique()->bothify('SKU-###-???')),
            'barcode' => $this->faker->ean13(),
            'model' => $this->faker->bothify('MODEL-###'),
            
            // Цены
            'price' => $this->faker->randomFloat(2, 100, 100000),
            'sale_price' => $this->faker->optional(0.3)->randomFloat(2, 50, 80000),
            'cost_price' => $this->faker->randomFloat(2, 50, 50000),
            'compare_price' => $this->faker->optional(0.2)->randomFloat(2, 120, 120000),
            
            // Количество и склад
            'stock_quantity' => $this->faker->numberBetween(0, 1000),
            'min_quantity' => 1,
            'max_quantity' => $this->faker->optional(0.3)->numberBetween(5, 100),
            'track_inventory' => true,
            'allow_backorder' => $this->faker->boolean(20),
            
            // Связи
            'category_id' => Category::factory(),
            'manufacturer_id' => null,
            'series_id' => null,
            
            // Изображения и медиа
            'images' => $this->faker->optional(0.8)->randomElements([
                '/images/products/product-1.jpg',
                '/images/products/product-2.jpg',
                '/images/products/product-3.jpg',
            ], $this->faker->numberBetween(1, 3)),
            'videos' => $this->faker->optional(0.1)->randomElements([
                '/videos/product-demo.mp4',
                '/videos/product-review.mp4',
            ], 1),
            'documents' => $this->faker->optional(0.3)->randomElements([
                '/docs/manual.pdf',
                '/docs/warranty.pdf',
            ], $this->faker->numberBetween(1, 2)),
            
            // Физические характеристики
            'weight' => $this->faker->optional(0.7)->randomFloat(3, 0.1, 50),
            'length' => $this->faker->optional(0.5)->randomFloat(2, 1, 200),
            'width' => $this->faker->optional(0.5)->randomFloat(2, 1, 200),
            'height' => $this->faker->optional(0.5)->randomFloat(2, 1, 100),
            'volume' => $this->faker->optional(0.3)->randomFloat(3, 0.001, 1),
            
            // Статусы
            'is_active' => $this->faker->boolean(85),
            'is_featured' => $this->faker->boolean(15),
            'is_digital' => $this->faker->boolean(5),
            'requires_shipping' => $this->faker->boolean(90),
            'is_taxable' => $this->faker->boolean(95),
            
            // SEO
            'meta_title' => $this->faker->optional(0.6)->sentence(6),
            'meta_description' => $this->faker->optional(0.6)->sentence(20),
            'meta_keywords' => $this->faker->optional(0.4)->words(8, true),
            
            // Рейтинг и отзывы
            'rating' => $this->faker->randomFloat(1, 0, 5),
            'reviews_count' => $this->faker->numberBetween(0, 500),
            'views_count' => $this->faker->numberBetween(0, 10000),
            'sales_count' => $this->faker->numberBetween(0, 1000),
            
            // Спецификации (убираем attributes - его нет в миграции)
            'specifications' => $this->faker->optional(0.6)->randomElements([
                'power' => $this->faker->numberBetween(10, 1000) . 'W',
                'voltage' => $this->faker->randomElement(['220V', '110V', '12V', '24V']),
                'frequency' => $this->faker->numberBetween(50, 60) . 'Hz',
            ]),
            'features' => $this->faker->optional(0.5)->words(5),
            'related_products' => null,
            'accessories' => null,
            
            'sort_order' => $this->faker->numberBetween(0, 1000),
            'admin_notes' => $this->faker->optional(0.2)->sentence(),
        ];
    }

    /**
     * Indicate that the product is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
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
            'is_active' => true,
        ]);
    }

    /**
     * Indicate that the product is out of stock.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock_quantity' => 0,
        ]);
    }

    /**
     * Indicate that the product is in stock.
     */
    public function inStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'stock_quantity' => $this->faker->numberBetween(1, 100),
        ]);
    }

    /**
     * Indicate that the product has a sale price.
     */
    public function onSale(): static
    {
        return $this->state(function (array $attributes) {
            $originalPrice = $attributes['price'] ?? $this->faker->randomFloat(2, 100, 10000);
            return [
                'price' => $originalPrice,
                'sale_price' => $originalPrice * $this->faker->randomFloat(2, 0.5, 0.9),
            ];
        });
    }

    /**
     * Create a product with specific category.
     */
    public function forCategory(int $categoryId): static
    {
        return $this->state(fn (array $attributes) => [
            'category_id' => $categoryId,
        ]);
    }

    /**
     * Create a digital product.
     */
    public function digital(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_digital' => true,
            'requires_shipping' => false,
            'weight' => null,
            'length' => null,
            'width' => null,
            'height' => null,
            'volume' => null,
        ]);
    }
} 