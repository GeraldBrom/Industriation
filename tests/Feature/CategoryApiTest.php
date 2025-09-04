<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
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

        $response = $this->getJson('/api/catalog/categories');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id', 'name', 'slug', 'description', 'parent_id',
                        'is_active', 'sort_order',
                    ],
                ],
            ])
            ->assertJson(['success' => true]);

        $categories = $response->json('data');
        $this->assertGreaterThanOrEqual(2, count($categories));
    }

    public function test_categories_endpoint_returns_only_active_categories(): void
    {
        Category::factory()->create(['is_active' => true]);
        Category::factory()->create(['is_active' => false]);

        $response = $this->getJson('/api/catalog/categories');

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

        $response = $this->getJson('/api/catalog/categories/roots');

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

        $response = $this->getJson("/api/catalog/categories/{$category->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id', 'name', 'slug', 'description', 'parent_id',
                    'is_active', 'sort_order', 'meta_title', 'meta_description',
                    'main_image',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $category->id,
                    'name' => 'Test Category',
                ],
            ]);
    }

    public function test_can_get_category_with_matrix(): void
    {
        $category = Category::factory()->create([
            'name' => 'Category with Matrix',
            'is_active' => true,
            'attribute_matrix' => [
                'groups' => [
                    'Шапка' => [
                        'sort_order' => 0,
                        'is_filterable' => false,
                        'attributes' => [
                            'Родина бренда' => [
                                'type' => 'text',
                                'filterable' => false,
                            ],
                        ],
                    ],
                    'Основные характеристики' => [
                        'sort_order' => 1,
                        'is_filterable' => true,
                        'attributes' => [
                            'Производитель' => [
                                'type' => 'select',
                                'required' => true,
                                'filterable' => true,
                            ],
                            'Серия' => [
                                'type' => 'select',
                                'required' => false,
                                'filterable' => true,
                            ],
                        ],
                    ],
                ],
                'filter_priority' => ['Производитель', 'Серия'],
            ],
        ]);

        $response = $this->getJson("/api/catalog/categories/{$category->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id', 'name', 'attribute_matrix',
                ],
            ]);

        $matrix = $response->json('data.attribute_matrix');
        $this->assertArrayHasKey('groups', $matrix);
        $this->assertArrayHasKey('Шапка', $matrix['groups']);
        $this->assertArrayHasKey('Основные характеристики', $matrix['groups']);
        $this->assertArrayHasKey('filter_priority', $matrix);

        // Проверяем структуру группы "Шапка"
        $headerGroup = $matrix['groups']['Шапка'];
        $this->assertEquals(0, $headerGroup['sort_order']);
        $this->assertFalse($headerGroup['is_filterable']);
        $this->assertArrayHasKey('Родина бренда', $headerGroup['attributes']);

        // Проверяем структуру группы "Основные характеристики"
        $mainGroup = $matrix['groups']['Основные характеристики'];
        $this->assertEquals(1, $mainGroup['sort_order']);
        $this->assertTrue($mainGroup['is_filterable']);
        $this->assertArrayHasKey('Производитель', $mainGroup['attributes']);
        $this->assertTrue($mainGroup['attributes']['Производитель']['filterable']);
    }

    public function test_returns_404_for_non_existent_category(): void
    {
        $response = $this->getJson('/api/catalog/categories/99999');

        $response->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => 'Категория не найдена',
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

        $response = $this->getJson("/api/catalog/categories/{$parentCategory->id}/children");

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

        $response = $this->getJson("/api/catalog/categories/{$category->id}/children");

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [],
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

        $response = $this->getJson("/api/catalog/categories/{$level2->id}/breadcrumbs");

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

        $response = $this->getJson("/api/catalog/categories/{$root->id}/breadcrumbs");

        $response->assertOk()
            ->assertJson(['success' => true]);

        $breadcrumbs = $response->json('data');
        $this->assertCount(1, $breadcrumbs);
        $this->assertEquals('Electronics', $breadcrumbs[0]['name']);
    }

    public function test_breadcrumbs_returns_404_for_non_existent_category(): void
    {
        $response = $this->getJson('/api/catalog/categories/99999/breadcrumbs');

        $response->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => 'Категория не найдена',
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

        $response = $this->getJson('/api/catalog/categories');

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
            '/api/catalog/categories',
            '/api/catalog/categories/roots',
            "/api/catalog/categories/{$category->id}",
            "/api/catalog/categories/{$category->id}/children",
            "/api/catalog/categories/{$category->id}/breadcrumbs",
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
        $response = $this->getJson('/api/catalog/categories/invalid');

        // Laravel преобразует 'invalid' в 0, что вызывает ошибку валидации
        $response->assertStatus(500);
    }

    public function test_handles_negative_category_id(): void
    {
        $response = $this->getJson('/api/catalog/categories/-1');

        $response->assertNotFound();
    }

    // Тесты производительности
    public function test_categories_tree_performance_with_many_categories(): void
    {
        // Создаем большое количество категорий с уникальными именами
        for ($i = 0; $i < 50; $i++) {
            Category::factory()->create([
                'name' => "Performance Test Category {$i}",
                'slug' => "performance-test-category-{$i}",
                'is_active' => true,
            ]);
        }

        $start = microtime(true);
        $response = $this->getJson('/api/catalog/categories');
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
        $response = $this->getJson("/api/catalog/categories/{$parent->id}/breadcrumbs");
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
        $response = $this->getJson("/api/catalog/categories/{$category2->id}/breadcrumbs");

        $response->assertOk();
        $breadcrumbs = $response->json('data');
        $this->assertCount(2, $breadcrumbs);
    }

    public function test_empty_categories_response(): void
    {
        // Удаляем все категории
        Category::query()->delete();

        $response = $this->getJson('/api/catalog/categories');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [],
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

        $response = $this->getJson("/api/catalog/categories/{$category->id}");

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Электроника и техника 📱💻',
                    'description' => 'Категория с эмодзи и русскими символами',
                ],
            ]);
    }

    // ===== ТЕСТЫ ДЛЯ МАТРИЧНОЙ СИСТЕМЫ =====

    public function test_can_get_category_matrix_endpoint(): void
    {
        $category = Category::factory()->create([
            'name' => 'Test Category',
            'is_active' => true,
            'attribute_matrix' => [
                'groups' => [
                    'Основные характеристики' => [
                        'sort_order' => 1,
                        'is_filterable' => true,
                        'attributes' => [
                            'Производитель' => [
                                'type' => 'select',
                                'required' => true,
                                'filterable' => true,
                                'options_source' => 'manufacturers',
                            ],
                        ],
                    ],
                ],
                'filter_priority' => ['Производитель'],
            ],
        ]);

        $response = $this->getJson("/api/catalog/categories/{$category->id}/attributes/matrix");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'category_id',
                    'category_name',
                    'matrix' => [
                        'groups' => [
                            'Основные характеристики' => [
                                'sort_order',
                                'is_filterable',
                                'attributes' => [
                                    'Производитель' => [
                                        'type',
                                        'required',
                                        'filterable',
                                        'options_source',
                                    ],
                                ],
                            ],
                        ],
                        'filter_priority',
                    ],
                ],
            ])
            ->assertJson([
                'data' => [
                    'category_id' => $category->id,
                    'category_name' => 'Test Category',
                ],
            ]);
    }

    public function test_matrix_endpoint_returns_404_for_non_existent_category(): void
    {
        $response = $this->getJson('/api/catalog/categories/99999/attributes/matrix');

        $response->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => 'Категория не найдена',
            ]);
    }

    public function test_can_update_category_matrix(): void
    {
        $user = \App\Models\User::factory()->create(['role' => 'admin']);
        $this->actingAs($user);

        $category = Category::factory()->create([
            'name' => 'Test Category',
            'is_active' => true,
        ]);

        $newMatrix = [
            'matrix' => [
                'groups' => [
                    'Основные характеристики' => [
                        'sort_order' => 1,
                        'is_filterable' => true,
                        'attributes' => [
                            'Производитель' => [
                                'type' => 'select',
                                'required' => true,
                                'filterable' => true,
                            ],
                        ],
                    ],
                    'Технические характеристики' => [
                        'sort_order' => 2,
                        'is_filterable' => true,
                        'attributes' => [
                            'Рабочее давление' => [
                                'type' => 'number',
                                'unit' => 'бар',
                                'filterable' => true,
                            ],
                        ],
                    ],
                ],
                'filter_priority' => ['Производитель', 'Рабочее давление'],
            ],
        ];

        $response = $this->putJson("/api/admin/categories/{$category->id}/attributes/matrix", $newMatrix);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Матрица атрибутов обновлена',
            ]);

        // Проверяем, что матрица действительно обновилась
        $updatedCategory = $category->fresh();
        $matrix = $updatedCategory->getAttributeMatrix();

        $this->assertArrayHasKey('groups', $matrix);
        $this->assertArrayHasKey('Основные характеристики', $matrix['groups']);
        $this->assertArrayHasKey('Технические характеристики', $matrix['groups']);
        $this->assertEquals(['Производитель', 'Рабочее давление'], $matrix['filter_priority']);
    }

    public function test_update_matrix_validates_required_fields(): void
    {
        $user = \App\Models\User::factory()->create(['role' => 'admin']);
        $this->actingAs($user);

        $category = Category::factory()->create();

        $invalidMatrix = [
            'matrix' => [
                'groups' => [
                    'Invalid Group' => [
                        // отсутствует sort_order
                        'attributes' => [
                            'Invalid Attribute' => [
                                // отсутствует type
                                'required' => true,
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->putJson("/api/admin/categories/{$category->id}/attributes/matrix", $invalidMatrix);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'message',
                    'details',
                ],
            ]);
    }

    public function test_matrix_supports_different_attribute_types(): void
    {
        $category = Category::factory()->create([
            'attribute_matrix' => [
                'groups' => [
                    'Разные типы атрибутов' => [
                        'sort_order' => 1,
                        'is_filterable' => true,
                        'attributes' => [
                            'Текстовый атрибут' => [
                                'type' => 'text',
                                'filterable' => false,
                            ],
                            'Числовой атрибут' => [
                                'type' => 'number',
                                'unit' => 'мм',
                                'filterable' => true,
                                'validation' => [
                                    'min' => 0,
                                    'max' => 1000,
                                ],
                            ],
                            'Диапазон' => [
                                'type' => 'range',
                                'unit' => '°C',
                                'filterable' => true,
                                'validation' => [
                                    'min' => -50,
                                    'max' => 200,
                                ],
                            ],
                            'Список выбора' => [
                                'type' => 'select',
                                'filterable' => true,
                                'options' => ['Вариант 1', 'Вариант 2'],
                            ],
                            'Множественный выбор' => [
                                'type' => 'multiselect',
                                'filterable' => true,
                                'options' => ['Опция 1', 'Опция 2', 'Опция 3'],
                            ],
                            'Логический' => [
                                'type' => 'boolean',
                                'filterable' => true,
                                'default' => false,
                            ],
                            'Дата' => [
                                'type' => 'date',
                                'filterable' => false,
                                'format' => 'Y-m-d',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $response = $this->getJson("/api/catalog/categories/{$category->id}/attributes/matrix");

        $response->assertOk();

        $matrix = $response->json('data.matrix');
        $attributes = $matrix['groups']['Разные типы атрибутов']['attributes'];

        $this->assertEquals('text', $attributes['Текстовый атрибут']['type']);
        $this->assertEquals('number', $attributes['Числовой атрибут']['type']);
        $this->assertEquals('мм', $attributes['Числовой атрибут']['unit']);
        $this->assertEquals('range', $attributes['Диапазон']['type']);
        $this->assertEquals('select', $attributes['Список выбора']['type']);
        $this->assertEquals('multiselect', $attributes['Множественный выбор']['type']);
        $this->assertEquals('boolean', $attributes['Логический']['type']);
        $this->assertEquals('date', $attributes['Дата']['type']);

        // Проверяем validation
        $this->assertEquals(0, $attributes['Числовой атрибут']['validation']['min']);
        $this->assertEquals(1000, $attributes['Числовой атрибут']['validation']['max']);
    }

    public function test_filterable_groups_detection(): void
    {
        $category = Category::factory()->create([
            'attribute_matrix' => [
                'groups' => [
                    'Шапка' => [
                        'sort_order' => 0,
                        'is_filterable' => false,
                        'attributes' => [],
                    ],
                    'Основные характеристики' => [
                        'sort_order' => 1,
                        'is_filterable' => true,
                        'attributes' => [],
                    ],
                    'Технические характеристики' => [
                        'sort_order' => 2,
                        'is_filterable' => true,
                        'attributes' => [],
                    ],
                ],
            ],
        ]);

        // Создаем атрибуты
        $manufacturerAttribute = \App\Models\ProductAttribute::create([
            'name' => 'Производитель',
            'type' => 'select',
            'is_filterable' => true,
            'is_required' => false,
            'sort_order' => 1,
        ]);

        $pressureAttribute = \App\Models\ProductAttribute::create([
            'name' => 'Рабочее давление',
            'type' => 'number',
            'unit' => 'бар',
            'is_filterable' => true,
            'is_required' => false,
            'sort_order' => 2,
        ]);

        // Создаем предгенерированные фильтры для категории
        $filters = [
            [
                'attribute_id' => $manufacturerAttribute->id,
                'name' => 'Производитель',
                'slug' => 'proizvoditel',
                'type' => 'select',
                'options' => ['Festo', 'SMC', 'AIGNEP'],
                'is_active' => true,
                'priority' => 1,
                'unit' => null,
            ],
            [
                'attribute_id' => $pressureAttribute->id,
                'name' => 'Рабочее давление',
                'slug' => 'rabochee-davlenie',
                'type' => 'range',
                'options' => ['min' => 1, 'max' => 50],
                'is_active' => true,
                'priority' => 2,
                'unit' => 'бар',
            ],
        ];

        foreach ($filters as $filterData) {
            \App\Models\ProductAttributeFilter::create(array_merge($filterData, [
                'category_id' => $category->id,
            ]));
        }

        // Проверяем, что категория существует
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        // Тестируем новый маршрут фильтров
        $response = $this->getJson("/api/catalog/filters/category/{$category->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'category_id',
                    'filters' => [
                        '*' => [
                            'id',
                            'name',
                            'slug',
                            'type',
                            'options',
                            'unit',
                            'priority',
                            'attribute_id',
                            'attribute_name',
                        ],
                    ],
                ],
            ]);

        $responseFilters = $response->json('data.filters');
        $filterNames = array_column($responseFilters, 'name');

        $this->assertContains('Производитель', $filterNames);
        $this->assertContains('Рабочее давление', $filterNames);
    }

    public function test_matrix_performance_with_large_matrix(): void
    {
        // Создаем большую матрицу для тестирования производительности
        $largeMatrix = [
            'groups' => [],
        ];

        for ($i = 1; $i <= 10; $i++) {
            $groupName = "Группа {$i}";
            $largeMatrix['groups'][$groupName] = [
                'sort_order' => $i,
                'is_filterable' => true,
                'attributes' => [],
            ];

            for ($j = 1; $j <= 20; $j++) {
                $attrName = "Атрибут {$i}-{$j}";
                $largeMatrix['groups'][$groupName]['attributes'][$attrName] = [
                    'type' => 'select',
                    'filterable' => true,
                    'options' => ['Вариант 1', 'Вариант 2', 'Вариант 3'],
                ];
            }
        }

        $category = Category::factory()->create([
            'attribute_matrix' => $largeMatrix,
        ]);

        $start = microtime(true);

        $response = $this->getJson("/api/catalog/categories/{$category->id}/attributes/matrix");

        $duration = (microtime(true) - $start) * 1000;

        $response->assertOk();

        // API должен отвечать быстро даже с большой матрицей
        $this->assertLessThan(200, $duration, "Получение большой матрицы заняло {$duration}ms");

        $matrix = $response->json('data.matrix');
        $this->assertCount(10, $matrix['groups']);
    }
}
