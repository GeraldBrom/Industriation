<?php

namespace Database\Factories;

use App\Models\Manufacturer;
use Illuminate\Database\Eloquent\Factories\Factory;

class ManufacturerFactory extends Factory
{
    protected $model = Manufacturer::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->company(),
            'description' => $this->faker->optional()->paragraph(),
            'image' => $this->faker->optional()->imageUrl(),
            'status' => true, // Исправлено с is_active на status
            'is_featured' => false,
            'sort_order' => $this->faker->numberBetween(0, 20),
            'country_id' => null,
        ];
    }
}



