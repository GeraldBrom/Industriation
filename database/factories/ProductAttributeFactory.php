<?php

namespace Database\Factories;

use App\Models\ProductAttribute;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProductAttribute>
 */
class ProductAttributeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ProductAttribute::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->words(2, true),
            'display_name' => $this->faker->words(3, true),
            'alias' => $this->faker->slug(2),
            'type' => $this->faker->randomElement([
                \App\Models\ProductAttribute::TYPE_STRING,
                \App\Models\ProductAttribute::TYPE_NUMBER, 
                \App\Models\ProductAttribute::TYPE_SELECT,
                \App\Models\ProductAttribute::TYPE_BOOLEAN
            ]),
            'unit' => $this->faker->optional()->randomElement(['см', 'кг', 'шт', 'л']),
            'options' => null,
            'is_required' => $this->faker->boolean(20),
            'is_filterable' => $this->faker->boolean(50),
            'order_index' => $this->faker->numberBetween(1, 100),
            'priority' => $this->faker->numberBetween(1, 10),
            'annotations' => null,
            'is_active' => true,
            'description' => $this->faker->optional()->sentence(),
            'is_range' => $this->faker->boolean(10),
        ];
    }

    /**
     * Состояние для фильтруемого атрибута
     */
    public function filterable(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_filterable' => true,
        ]);
    }

    /**
     * Состояние для обязательного атрибута
     */
    public function required(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_required' => true,
        ]);
    }

    /**
     * Состояние для атрибута типа select
     */
    public function select(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => \App\Models\ProductAttribute::TYPE_SELECT,
            'options' => ['Вариант 1', 'Вариант 2', 'Вариант 3'],
        ]);
    }

    /**
     * Состояние для числового атрибута
     */
    public function number(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => \App\Models\ProductAttribute::TYPE_NUMBER,
            'unit' => $this->faker->randomElement(['см', 'кг', 'мм']),
        ]);
    }
}
