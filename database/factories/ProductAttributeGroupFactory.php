<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\ProductAttributeGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProductAttributeGroup>
 */
class ProductAttributeGroupFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ProductAttributeGroup::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->words(2, true),
            'description' => $this->faker->optional()->sentence(),
            'category_id' => Category::factory(),
            'order_index' => $this->faker->numberBetween(1, 100),
            'is_active' => true,
        ];
    }

    /**
     * Состояние для активной группы
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }

    /**
     * Состояние для неактивной группы
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Состояние для группы с категорией
     */
    public function withCategory(?Category $category = null): static
    {
        return $this->state(fn (array $attributes) => [
            'category_id' => $category?->id ?? Category::factory()->create()->id,
        ]);
    }

    /**
     * Состояние для группы с высоким приоритетом
     */
    public function highPriority(): static
    {
        return $this->state(fn (array $attributes) => [
            'order_index' => $this->faker->numberBetween(1, 10),
        ]);
    }

    /**
     * Состояние для группы с низким приоритетом
     */
    public function lowPriority(): static
    {
        return $this->state(fn (array $attributes) => [
            'order_index' => $this->faker->numberBetween(90, 100),
        ]);
    }
}
