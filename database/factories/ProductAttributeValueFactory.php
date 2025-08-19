<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\Category;
use App\Models\ProductAttributeValue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProductAttributeValue>
 */
class ProductAttributeValueFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ProductAttributeValue::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'attribute_id' => ProductAttribute::factory(),
            'category_id' => Category::factory(),
            'meta_value' => $this->faker->words(2, true),
            'meta_value_num' => $this->faker->optional(0.3)->randomFloat(2, 0, 1000),
            'meta_value_date' => $this->faker->optional(0.1)->date(),
            'range_from' => null,
            'range_to' => null,
            'unit' => $this->faker->optional(0.3)->randomElement(['см', 'кг', 'шт', 'л', 'мм', 'бар', '°C']),
            'sort_order' => $this->faker->numberBetween(1, 100),
        ];
    }

    /**
     * Состояние для текстового значения
     */
    public function text(string $value = null): static
    {
        return $this->state(fn (array $attributes) => [
            'meta_value' => $value ?? $this->faker->words(2, true),
            'meta_value_num' => null,
            'meta_value_date' => null,
        ]);
    }

    /**
     * Состояние для числового значения
     */
    public function numeric(float $value = null, string $unit = null): static
    {
        $numValue = $value ?? $this->faker->randomFloat(2, 1, 1000);
        
        return $this->state(fn (array $attributes) => [
            'meta_value' => (string) $numValue,
            'meta_value_num' => $numValue,
            'meta_value_date' => null,
            'unit' => $unit ?? $this->faker->optional()->randomElement(['см', 'кг', 'мм', 'бар']),
        ]);
    }

    /**
     * Состояние для диапазона значений
     */
    public function range(float $from = null, float $to = null, string $unit = null): static
    {
        $fromValue = $from ?? $this->faker->randomFloat(2, 1, 100);
        $toValue = $to ?? $fromValue + $this->faker->randomFloat(2, 1, 100);
        
        return $this->state(fn (array $attributes) => [
            'meta_value' => $fromValue . ' - ' . $toValue,
            'meta_value_num' => ($fromValue + $toValue) / 2,
            'meta_value_date' => null,
            'range_from' => $fromValue,
            'range_to' => $toValue,
            'unit' => $unit ?? $this->faker->optional()->randomElement(['°C', 'бар', 'мм']),
        ]);
    }

    /**
     * Состояние для логического значения
     */
    public function boolean(bool $value = null): static
    {
        $boolValue = $value ?? $this->faker->boolean();
        
        return $this->state(fn (array $attributes) => [
            'meta_value' => $boolValue ? 'Да' : 'Нет',
            'meta_value_num' => $boolValue ? 1 : 0,
            'meta_value_date' => null,
            'unit' => null,
        ]);
    }

    /**
     * Состояние для значения даты
     */
    public function date(string $date = null): static
    {
        $dateValue = $date ?? $this->faker->date();
        
        return $this->state(fn (array $attributes) => [
            'meta_value' => $dateValue,
            'meta_value_num' => null,
            'meta_value_date' => $dateValue,
            'unit' => null,
        ]);
    }

    /**
     * Состояние для производителя
     */
    public function manufacturer(string $name = null): static
    {
        return $this->text($name ?? $this->faker->randomElement([
            'Festo', 'SMC', 'Parker', 'Bosch', 'Siemens', 'Schneider Electric', 'ABB'
        ]));
    }
}
