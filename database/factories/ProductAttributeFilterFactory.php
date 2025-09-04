<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeFilter;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductAttributeFilter>
 */
class ProductAttributeFilterFactory extends Factory
{
    protected $model = ProductAttributeFilter::class;

    public function definition(): array
    {
        $name = $this->faker->words(2, true);
        
        return [
            'category_id' => Category::factory(),
            'attribute_id' => ProductAttribute::factory(),
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
            'type' => $this->faker->randomElement(['select', 'range', 'color', 'group']),
            'options' => [
                'values' => [
                    [
                        'id' => 1,
                        'name' => $this->faker->word,
                        'count' => $this->faker->numberBetween(1, 100)
                    ],
                    [
                        'id' => 2,
                        'name' => $this->faker->word,
                        'count' => $this->faker->numberBetween(1, 100)
                    ]
                ]
            ],
            'is_active' => true,
            'priority' => $this->faker->numberBetween(1, 1000),
            'unit' => $this->faker->optional()->randomElement(['м', 'см', 'мм', 'кг', 'г', 'В', 'А', 'Вт']),
            'created_at' => now(),
            'updated_at' => now()
        ];
    }

    public function range(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'range',
            'options' => [
                'min' => $this->faker->numberBetween(1, 100),
                'max' => $this->faker->numberBetween(101, 1000),
                'step' => $this->faker->randomElement([1, 5, 10])
            ]
        ]);
    }

    public function select(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'select',
            'options' => [
                'values' => array_map(fn($i) => [
                    'id' => $i + 1,
                    'name' => $this->faker->word,
                    'count' => $this->faker->numberBetween(1, 100)
                ], range(0, $this->faker->numberBetween(2, 10)))
            ]
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false
        ]);
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true
        ]);
    }

    public function group(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'group',
            'options' => [
                'values' => array_map(fn($i) => [
                    'id' => $i + 1,
                    'name' => $this->faker->randomElement(['Электрические', 'Гидравлические', 'Пневматические', 'Механические', 'Электронные']),
                    'count' => $this->faker->numberBetween(1, 100)
                ], range(0, $this->faker->numberBetween(2, 8)))
            ]
        ]);
    }
}
