<?php

declare(strict_types=1);

namespace Tests\Feature\Domain\Categories\Presentation\Controllers;

use App\Domain\Catalog\Application\Services\CategoryService;
use App\Domain\Catalog\Domain\Entities\Category;
use App\Domain\Catalog\Domain\ValueObjects\CategoryId;
use App\Domain\Catalog\Domain\ValueObjects\CategorySlug;
use App\Models\Category as EloquentCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    private CategoryService $categoryService;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->categoryService = app(CategoryService::class);
        
        // Создаем тестового пользователя
        $this->user = User::factory()->create([
            'role' => 'admin'
        ]);
    }

    public function test_index_returns_categories_list(): void
    {
        $response = $this->getJson('/api/categories');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'slug',
                            'description',
                            'meta_title',
                            'meta_description',
                            'main_image',
                            'sort_order',
                            'is_active',
                            'parent_id',
                            'created_at',
                            'updated_at',
                        ]
                    ]
                ]);
    }

    public function test_show_returns_category_by_id(): void
    {
        // Создаем тестовую категорию
        $category = $this->createTestCategory();

        $response = $this->getJson("/api/categories/{$category->getId()->getValue()}");

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'id',
                        'name',
                        'slug',
                        'description',
                        'meta_title',
                        'meta_description',
                        'main_image',
                        'sort_order',
                        'is_active',
                        'parent_id',
                        'created_at',
                        'updated_at',
                    ]
                ])
                ->assertJson([
                    'success' => true,
                    'data' => [
                        'id' => $category->getId()->getValue(),
                        'name' => $category->getName(),
                        'slug' => $category->getSlug()->getValue(),
                    ]
                ]);
    }

    public function test_show_returns_404_for_nonexistent_category(): void
    {
        $response = $this->getJson('/api/categories/999');

        $response->assertStatus(404)
                ->assertJson([
                    'success' => false,
                    'message' => 'Категория не найдена'
                ]);
    }

    public function test_show_by_slug_returns_category(): void
    {
        $category = $this->createTestCategory();

        $response = $this->getJson("/api/categories/slug/{$category->getSlug()->getValue()}");

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'data' => [
                        'slug' => $category->getSlug()->getValue(),
                    ]
                ]);
    }

    public function test_store_creates_new_category(): void
    {
        $this->actingAs($this->user);

        $categoryData = [
            'name' => 'New Test Category',
            'slug' => 'new-test-category',
            'description' => 'New Test Description',
            'meta_title' => 'New Test Meta Title',
            'meta_description' => 'New Test Meta Description',
            'meta_keywords' => 'new, test, category',
            'main_image' => 'https://example.com/new-image.jpg',
            'sort_order' => 5,
            'is_active' => true,
        ];

        $response = $this->postJson('/api/categories', $categoryData);

        $response->assertStatus(201)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'id',
                        'name',
                        'slug',
                        'description',
                        'meta_title',
                        'meta_description',
                        'main_image',
                        'sort_order',
                        'is_active',
                    ]
                ])
                ->assertJson([
                    'success' => true,
                    'data' => [
                        'name' => 'New Test Category',
                        'description' => 'New Test Description',
                        'sort_order' => 5,
                        'is_active' => true,
                    ]
                ]);

        // Проверяем, что категория создана в базе данных
        $this->assertDatabaseHas('categories', [
            'name' => 'New Test Category',
            'description' => 'New Test Description',
        ]);
    }

    public function test_store_requires_authentication(): void
    {
        $categoryData = [
            'name' => 'New Test Category',
        ];

        $response = $this->postJson('/api/categories', $categoryData);

        $response->assertStatus(401);
    }

    public function test_store_validates_required_fields(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson('/api/categories', []);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name', 'slug']);
    }

    public function test_store_validates_unique_name(): void
    {
        $this->actingAs($this->user);

        // Создаем первую категорию
        $this->postJson('/api/categories', [
            'name' => 'Test Category',
            'slug' => 'test-category'
        ]);

        // Пытаемся создать вторую с тем же именем
        $response = $this->postJson('/api/categories', [
            'name' => 'Test Category',
            'slug' => 'test-category-2'
        ]);

        $response->assertStatus(422)
                ->assertJsonValidationErrors(['name']);
    }

    public function test_update_modifies_existing_category(): void
    {
        $this->actingAs($this->user);

        $category = $this->createTestCategory();

        $updateData = [
            'name' => 'Updated Category Name',
            'description' => 'Updated Description',
            'meta_title' => 'Updated Meta Title',
        ];

        $response = $this->putJson("/api/categories/{$category->getId()->getValue()}", $updateData);

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'data' => [
                        'name' => 'Updated Category Name',
                        'description' => 'Updated Description',
                        'meta_title' => 'Updated Meta Title',
                    ]
                ]);

        // Проверяем, что категория обновлена в базе данных
        $this->assertDatabaseHas('categories', [
            'id' => $category->getId()->getValue(),
            'name' => 'Updated Category Name',
            'description' => 'Updated Description',
        ]);
    }

    public function test_update_requires_authentication(): void
    {
        $category = $this->createTestCategory();

        $response = $this->putJson("/api/categories/{$category->getId()->getValue()}", [
            'name' => 'Updated Name'
        ]);

        $response->assertStatus(401);
    }

    public function test_update_returns_404_for_nonexistent_category(): void
    {
        $this->actingAs($this->user);

        $response = $this->putJson('/api/categories/999', [
            'name' => 'Updated Name'
        ]);

        $response->assertStatus(404)
                ->assertJson([
                    'success' => false,
                    'message' => 'Категория не найдена'
                ]);
    }

    public function test_destroy_deletes_category(): void
    {
        $this->actingAs($this->user);

        $category = $this->createTestCategory();

        $response = $this->deleteJson("/api/categories/{$category->getId()->getValue()}");

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'message' => 'Категория успешно удалена'
                ]);

        // Проверяем, что категория удалена из базы данных
        $this->assertDatabaseMissing('categories', [
            'id' => $category->getId()->getValue(),
        ]);
    }

    public function test_destroy_requires_authentication(): void
    {
        $category = $this->createTestCategory();

        $response = $this->deleteJson("/api/categories/{$category->getId()->getValue()}");

        $response->assertStatus(401);
    }

    public function test_active_returns_only_active_categories(): void
    {
        $response = $this->getJson('/api/categories/active');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'slug',
                            'is_active',
                        ]
                    ]
                ]);
    }

    public function test_root_returns_root_categories(): void
    {
        $response = $this->getJson('/api/categories/root');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'slug',
                            'parent_id',
                        ]
                    ]
                ]);
    }

    public function test_tree_returns_category_tree(): void
    {
        $response = $this->getJson('/api/categories/tree');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'slug',
                        ]
                    ]
                ]);
    }

    public function test_search_returns_categories_by_query(): void
    {
        $response = $this->getJson('/api/categories/search?query=test');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'slug',
                        ]
                    ]
                ]);
    }

    public function test_search_requires_query_parameter(): void
    {
        $response = $this->getJson('/api/categories/search');

        $response->assertStatus(400)
                ->assertJson([
                    'success' => false,
                    'message' => 'Параметр query обязателен'
                ]);
    }

    public function test_by_level_returns_categories_by_level(): void
    {
        $response = $this->getJson('/api/categories/by-level?level=0');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        '*' => [
                            'id',
                            'name',
                            'slug',
                        ]
                    ]
                ]);
    }

    public function test_activate_activates_category(): void
    {
        $this->actingAs($this->user);

        $category = $this->createTestCategory();

        $response = $this->postJson("/api/categories/{$category->getId()->getValue()}/activate");

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'data' => [
                        'is_active' => true,
                    ]
                ]);
    }

    public function test_deactivate_deactivates_category(): void
    {
        $this->actingAs($this->user);

        $category = $this->createTestCategory();

        $response = $this->postJson("/api/categories/{$category->getId()->getValue()}/deactivate");

        $response->assertStatus(200)
                ->assertJson([
                    'success' => true,
                    'data' => [
                        'is_active' => false,
                    ]
                ]);
    }

    public function test_stats_returns_category_statistics(): void
    {
        $response = $this->getJson('/api/categories/stats');

        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'total',
                        'active',
                        'root'
                    ]
                ]);
    }

    private function createTestCategory(): Category
    {
        $model = EloquentCategory::factory()->create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'description' => 'Test Description',
            'meta_title' => 'Test Meta Title',
            'meta_description' => 'Test Meta Description',
            'meta_keywords' => 'test, category, meta',
            'main_image' => 'https://example.com/image.jpg',
            'sort_order' => 1,
            'is_active' => true,
            'parent_id' => null,
        ]);

        return new Category(
            id: new CategoryId($model->id),
            name: $model->name,
            slug: new CategorySlug($model->slug),
            description: $model->description,
            parentId: null,
            isActive: (bool) $model->is_active,
            sortOrder: $model->sort_order,
            metaTitle: $model->meta_title,
            metaDescription: $model->meta_description,
            image: $model->main_image
        );
    }
}
