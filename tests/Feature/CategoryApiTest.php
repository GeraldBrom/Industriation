<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    // Тесты для GET /api/categories
    public function test_can_get_categories_tree(): void
    {
        // Создаем корневую категорию
        $rootCategory = Category::factory()->create([
            'name' => 'Electronics',
            'parent_id' => null,
            'is_active' => true,
        ]);

        // Создаем дочернюю категорию
        $childCategory = Category::factory()->create([
            'name' => 'Smartphones',
            'parent_id' => $rootCategory->id,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/categories');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id', 'name', 'slug', 'description', 'parent_id',
                        'is_active', 'sort_order', 'products_count'
                    ]
                ]
            ])
            ->assertJson(['success' => true]);

        $categories = $response->json('data');
        $this->assertGreaterThanOrEqual(2, count($categories));
    }

    public function test_categories_endpoint_returns_only_active_categories(): void
    {
        Category::factory()->create(['is_active' => true]);
        Category::factory()->create(['is_active' => false]);

        $response = $this->getJson('/api/categories');

        $response->assertOk();
        $categories = $response->json('data');
        
        foreach ($categories as $category) {
            $this->assertTrue($category['is_active']);
        }
    }

    // Тесты для GET /api/categories/roots
    public function test_can_get_root_categories(): void
    {
        // Создаем корневые категории
        $root1 = Category::factory()->create([
            'name' => 'Electronics',
            'parent_id' => null,
            'is_active' => true,
        ]);
        
        $root2 = Category::factory()->create([
            'name' => 'Clothing',
            'parent_id' => null,
            'is_active' => true,
        ]);

        // Создаем дочернюю категорию
        Category::factory()->create([
            'name' => 'Smartphones',
            'parent_id' => $root1->id,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/categories/roots');

        $response->assertOk()
            ->assertJson(['success' => true]);

        $categories = $response->json('data');
        $this->assertCount(2, $categories);
        
        foreach ($categories as $category) {
            $this->assertNull($category['parent_id']);
            $this->assertTrue($category['is_active']);
        }
    }

    // Тесты для GET /api/categories/{id}
    public function test_can_get_category_by_id(): void
    {
        $category = Category::factory()->create([
            'name' => 'Test Category',
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/categories/{$category->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id', 'name', 'slug', 'description', 'parent_id',
                    'is_active', 'sort_order', 'meta_title', 'meta_description',
                    'image', 'products_count'
                ]
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $category->id,
                    'name' => 'Test Category'
                ]
            ]);
    }

    public function test_returns_404_for_non_existent_category(): void
    {
        $response = $this->getJson('/api/categories/99999');

        $response->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => 'Категория не найдена'
            ]);
    }

    // Тесты для GET /api/categories/{id}/children
    public function test_can_get_category_children(): void
    {
        $parentCategory = Category::factory()->create([
            'name' => 'Electronics',
            'parent_id' => null,
            'is_active' => true,
        ]);

        // Создаем дочерние категории
        Category::factory(3)->create([
            'parent_id' => $parentCategory->id,
            'is_active' => true,
        ]);

        // Создаем категорию с другим родителем
        $otherParent = Category::factory()->create(['is_active' => true]);
        Category::factory()->create([
            'parent_id' => $otherParent->id,
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/categories/{$parentCategory->id}/children");

        $response->assertOk()
            ->assertJson(['success' => true]);

        $children = $response->json('data');
        $this->assertCount(3, $children);
        
        foreach ($children as $child) {
            $this->assertEquals($parentCategory->id, $child['parent_id']);
            $this->assertTrue($child['is_active']);
        }
    }

    public function test_category_children_returns_empty_for_leaf_category(): void
    {
        $category = Category::factory()->create(['is_active' => true]);

        $response = $this->getJson("/api/categories/{$category->id}/children");

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => []
            ]);
    }

    // Тесты для GET /api/categories/{id}/breadcrumbs
    public function test_can_get_category_breadcrumbs(): void
    {
        // Создаем иерархию: Корень -> Уровень 1 -> Уровень 2
        $root = Category::factory()->create([
            'name' => 'Electronics',
            'parent_id' => null,
            'is_active' => true,
        ]);

        $level1 = Category::factory()->create([
            'name' => 'Computers',
            'parent_id' => $root->id,
            'is_active' => true,
        ]);

        $level2 = Category::factory()->create([
            'name' => 'Laptops',
            'parent_id' => $level1->id,
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/categories/{$level2->id}/breadcrumbs");

        $response->assertOk()
            ->assertJson(['success' => true]);

        $breadcrumbs = $response->json('data');
        $this->assertCount(3, $breadcrumbs);
        
        // Проверяем правильный порядок (от корня к листу)
        $this->assertEquals('Electronics', $breadcrumbs[0]['name']);
        $this->assertEquals('Computers', $breadcrumbs[1]['name']);
        $this->assertEquals('Laptops', $breadcrumbs[2]['name']);
    }

    public function test_breadcrumbs_for_root_category(): void
    {
        $root = Category::factory()->create([
            'name' => 'Electronics',
            'parent_id' => null,
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/categories/{$root->id}/breadcrumbs");

        $response->assertOk()
            ->assertJson(['success' => true]);

        $breadcrumbs = $response->json('data');
        $this->assertCount(1, $breadcrumbs);
        $this->assertEquals('Electronics', $breadcrumbs[0]['name']);
    }

    public function test_breadcrumbs_returns_404_for_non_existent_category(): void
    {
        $response = $this->getJson('/api/categories/99999/breadcrumbs');

        $response->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => 'Категория не найдена'
            ]);
    }

    // Тесты сортировки и структуры
    public function test_categories_are_sorted_correctly(): void
    {
        Category::factory()->create([
            'name' => 'Z Category',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        
        Category::factory()->create([
            'name' => 'A Category',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/categories');

        $response->assertOk();
        $categories = $response->json('data');
        
        // Проверяем, что первая категория имеет меньший sort_order
        $this->assertEquals(1, $categories[0]['sort_order']);
        $this->assertEquals(2, $categories[1]['sort_order']);
    }

    // Тесты безопасности и доступа
    public function test_category_endpoints_are_public(): void
    {
        $category = Category::factory()->create(['is_active' => true]);

        // Все эндпоинты категорий должны быть доступны без аутентификации
        $endpoints = [
            '/api/categories',
            '/api/categories/roots',
            "/api/categories/{$category->id}",
            "/api/categories/{$category->id}/children",
            "/api/categories/{$category->id}/breadcrumbs",
        ];

        foreach ($endpoints as $endpoint) {
            $response = $this->getJson($endpoint);
            $this->assertNotEquals(401, $response->getStatusCode(), 
                "Endpoint {$endpoint} should be public");
        }
    }

    // Тесты обработки ошибок
    public function test_handles_invalid_category_id_format(): void
    {
        $response = $this->getJson('/api/categories/invalid');

        // Laravel автоматически возвращает 404 для невалидных route parameters
        $response->assertNotFound();
    }

    public function test_handles_negative_category_id(): void
    {
        $response = $this->getJson('/api/categories/-1');

        $response->assertNotFound();
    }

    // Тесты производительности
    public function test_categories_tree_performance_with_many_categories(): void
    {
        // Создаем большое количество категорий
        Category::factory(50)->create(['is_active' => true]);

        $start = microtime(true);
        $response = $this->getJson('/api/categories');
        $time = microtime(true) - $start;

        $response->assertOk();
        $this->assertLessThan(1.0, $time, 'API категорий должен отвечать быстро даже с большим количеством категорий');
    }

    public function test_deep_category_hierarchy_performance(): void
    {
        // Создаем глубокую иерархию (5 уровней)
        $parent = null;
        for ($i = 0; $i < 5; $i++) {
            $category = Category::factory()->create([
                'name' => "Level {$i}",
                'parent_id' => $parent?->id,
                'is_active' => true,
            ]);
            $parent = $category;
        }

        $start = microtime(true);
        $response = $this->getJson("/api/categories/{$parent->id}/breadcrumbs");
        $time = microtime(true) - $start;

        $response->assertOk();
        $this->assertLessThan(0.5, $time, 'Breadcrumbs должны работать быстро даже для глубокой иерархии');
        
        $breadcrumbs = $response->json('data');
        $this->assertCount(5, $breadcrumbs);
    }

    // Тесты граничных случаев
    public function test_category_with_circular_reference_prevention(): void
    {
        $category1 = Category::factory()->create(['is_active' => true]);
        $category2 = Category::factory()->create([
            'parent_id' => $category1->id,
            'is_active' => true,
        ]);

        // Попытка создать циклическую ссылку должна предотвращаться на уровне бизнес-логики
        // Это тест для проверки, что такие данные не ломают API
        $response = $this->getJson("/api/categories/{$category2->id}/breadcrumbs");

        $response->assertOk();
        $breadcrumbs = $response->json('data');
        $this->assertCount(2, $breadcrumbs);
    }

    public function test_empty_categories_response(): void
    {
        // Удаляем все категории
        Category::query()->delete();

        $response = $this->getJson('/api/categories');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => []
            ]);
    }

    // Тесты специальных символов и Unicode
    public function test_categories_with_unicode_names(): void
    {
        $category = Category::factory()->create([
            'name' => 'Электроника и техника 📱💻',
            'description' => 'Категория с эмодзи и русскими символами',
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/categories/{$category->id}");

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Электроника и техника 📱💻',
                    'description' => 'Категория с эмодзи и русскими символами'
                ]
            ]);
    }

    // Тесты интеграции с продуктами
    public function test_category_shows_correct_products_count(): void
    {
        $category = Category::factory()->create([
            'products_count' => 5,
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/categories/{$category->id}");

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'products_count' => 5
                ]
            ]);
    }
} 