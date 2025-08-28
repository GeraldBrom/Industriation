<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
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
            'value_from' => $this->faker->words(2, true),
            'value_to' => null,
            'value' => $this->faker->words(2, true),
            'value_from_id' => null,
            'value_to_id' => null,
            'unit' => $this->faker->optional(0.3)->randomElement(['см', 'кг', 'шт', 'л', 'мм', 'бар', '°C']),
        ];
    }

    /**
     * Состояние для текстового значения
     */
    public function text(?string $value = null): static
    {
        return $this->state(fn (array $attributes) => [
            'value' => $value ?? $this->faker->words(2, true),
            'value_from' => $value ?? $this->faker->words(2, true),
            'value_to' => null,
            'unit' => null,
        ]);
    }

    /**
     * Состояние для числового значения
     */
    public function numeric(?float $value = null, ?string $unit = null): static
    {
        $numValue = $value ?? $this->faker->randomFloat(2, 1, 1000);

        return $this->state(fn (array $attributes) => [
            'value' => (string) $numValue,
            'value_from' => (string) $numValue,
            'value_to' => null,
            'unit' => $unit ?? $this->faker->optional()->randomElement(['см', 'кг', 'мм', 'бар']),
        ]);
    }

    /**
     * Состояние для диапазона значений
     */
    public function range(?float $from = null, ?float $to = null, ?string $unit = null): static
    {
        $fromValue = $from ?? $this->faker->randomFloat(2, 1, 100);
        $toValue = $to ?? $fromValue + $this->faker->randomFloat(2, 1, 100);

        return $this->state(fn (array $attributes) => [
            'value' => (string) $fromValue,
            'value_from' => (string) $fromValue,
            'value_to' => (string) $toValue,
            'unit' => $unit ?? $this->faker->optional()->randomElement(['°C', 'бар', 'мм']),
        ]);
    }

    /**
     * Состояние для логического значения
     */
    public function boolean(?bool $value = null): static
    {
        $boolValue = $value ?? $this->faker->boolean();

        return $this->state(fn (array $attributes) => [
            'value' => $boolValue ? 'Да' : 'Нет',
            'value_from' => $boolValue ? 'Да' : 'Нет',
            'value_to' => null,
            'unit' => null,
        ]);
    }

    /**
     * Состояние для значения даты
     */
    public function date(?string $date = null): static
    {
        $dateValue = $date ?? $this->faker->date();

        return $this->state(fn (array $attributes) => [
            'value' => $dateValue,
            'value_from' => $dateValue,
            'value_to' => null,
            'unit' => null,
        ]);
    }

    /**
     * Состояние для производителя
     */
    public function manufacturer(?string $name = null): static
    {
        return $this->text($name ?? $this->faker->randomElement([
            'Festo', 'SMC', 'Parker', 'Bosch', 'Siemens', 'Schneider Electric', 'ABB',
        ]));
    }
}
