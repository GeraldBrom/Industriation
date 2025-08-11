<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Category::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->words(2, true);
        $slug = Str::slug($name);
        
        return [
            'name' => $name,
            'slug' => $slug,
            'description' => $this->faker->optional(0.7)->paragraphs(2, true),
            'image' => $this->faker->optional(0.5)->imageUrl(400, 300, 'business'),
            
            // SEO
            'meta_title' => $this->faker->optional(0.6)->sentence(6),
            'meta_description' => $this->faker->optional(0.6)->sentence(20),
            'meta_keywords' => $this->faker->optional(0.4)->words(6, true),
            
            // Структура
            'parent_id' => null,
            'level' => 0,
            'path' => '',
            
            // Статусы
            'is_active' => $this->faker->boolean(85),
            'is_featured' => $this->faker->boolean(20),
            'show_in_menu' => $this->faker->boolean(80),
            'has_filters' => $this->faker->boolean(60),
            
            // Счетчики и сортировка
            'products_count' => $this->faker->numberBetween(0, 500),
            'sort_order' => $this->faker->numberBetween(0, 100),
        ];
    }

    /**
     * Indicate that the category is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }

    /**
     * Indicate that the category is featured.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
            'is_active' => true,
        ]);
    }

    /**
     * Indicate that the category is a root category.
     */
    public function root(): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => null,
            'level' => 0,
            'path' => '',
        ]);
    }

    /**
     * Create a child category with specific parent.
     */
    public function childOf(int $parentId): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => $parentId,
            'level' => 1, // Будет пересчитано в модели
            'path' => (string) $parentId, // Будет пересчитано в модели
        ]);
    }

    /**
     * Indicate that the category should be shown in menu.
     */
    public function inMenu(): static
    {
        return $this->state(fn (array $attributes) => [
            'show_in_menu' => true,
            'is_active' => true,
        ]);
    }

    /**
     * Indicate that the category has filters.
     */
    public function withFilters(): static
    {
        return $this->state(fn (array $attributes) => [
            'has_filters' => true,
        ]);
    }
} 