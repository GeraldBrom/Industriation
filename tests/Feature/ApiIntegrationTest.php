<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Category $category;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->category = Category::factory()->create([
            'name' => 'Electronics',
            'is_active' => true,
        ]);
        
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    /**
     * Тест полного жизненного цикла продукта
     */
    public function test_complete_product_lifecycle(): void
    {
        Sanctum::actingAs($this->admin);

        // 1. Создание продукта
        $createResponse = $this->postJson('/api/products', [
            'price' => 50000,
            'category_id' => $this->category->id,
            'sku' => 'SMARTPHONE-001',
            'sku_org' => 'SMARTPHONE-ORG-001',
            'quantity' => 100,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $createResponse->assertCreated()
            ->assertJson(['success' => true]);

        $productId = $createResponse->json('data.id');

        // 2. Получение созданного продукта
        $getResponse = $this->getJson("/api/products/{$productId}");
        
        $getResponse->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $productId,
                    'sku' => 'SMARTPHONE-001',
                    'quantity' => 100,
                ]
            ]);

        // 3. Обновление продукта
        $updateResponse = $this->putJson("/api/products/{$productId}", [
            'price' => 55000,
            'is_featured' => true,
        ]);

        $updateResponse->assertOk()
            ->assertJson(['success' => true]);

        // 4. Проверка обновления
        $getUpdatedResponse = $this->getJson("/api/products/{$productId}");
        
        $getUpdatedResponse->assertOk()
            ->assertJson([
                'data' => [
                    'price' => 55000,
                    'is_featured' => true,
                ]
            ]);

        // 5. Обновление остатков
        $stockResponse = $this->postJson("/api/products/{$productId}/stock", [
            'quantity' => 150
        ]);

        $stockResponse->assertOk()
            ->assertJson([
                'data' => [
                    'success' => true,
                    'message' => 'Остатки товара обновлены'
                ]
            ]);

        // 6. Проверка обновления остатков
        $getStockResponse = $this->getJson("/api/products/{$productId}");
        
        $getStockResponse->assertOk()
            ->assertJson([
                'data' => ['quantity' => 150]
            ]);

        // 7. Продукт должен появиться в списке рекомендуемых
        $featuredResponse = $this->getJson('/api/products/featured');
        
        $featuredResponse->assertOk();
        $featuredProducts = $featuredResponse->json('data');
        
        $this->assertCount(1, $featuredProducts);
        $this->assertEquals($productId, $featuredProducts[0]['id']);

        // 8. Удаление продукта
        $deleteResponse = $this->deleteJson("/api/products/{$productId}");
        
        $deleteResponse->assertNoContent();

        // 9. Проверка, что продукт удален
        $getDeletedResponse = $this->getJson("/api/products/{$productId}");
        
        $getDeletedResponse->assertNotFound();
    }

    /**
     * Тест полного жизненного цикла категории
     */
    public function test_complete_category_lifecycle(): void
    {
        // 1. Создание корневой категории
        $rootCategory = Category::factory()->create([
            'name' => 'Technology',
            'parent_id' => null,
            'is_active' => true,
        ]);

        // 2. Создание дочерней категории
        $childCategory = Category::factory()->create([
            'name' => 'Smartphones',
            'parent_id' => $rootCategory->id,
            'is_active' => true,
        ]);

        // 3. Получение дерева категорий
        $treeResponse = $this->getJson('/api/categories');
        
        $treeResponse->assertOk()
            ->assertJson(['success' => true]);
        
        $categories = $treeResponse->json('data');
        $this->assertGreaterThanOrEqual(3, count($categories)); // Включая тестовую категорию

        // 4. Получение корневых категорий
        $rootsResponse = $this->getJson('/api/categories/roots');
        
        $rootsResponse->assertOk();
        $roots = $rootsResponse->json('data');
        
        // Проверяем, что есть корневые категории
        $rootIds = array_column($roots, 'id');
        $this->assertContains($rootCategory->id, $rootIds);

        // 5. Получение дочерних категорий
        $childrenResponse = $this->getJson("/api/categories/{$rootCategory->id}/children");
        
        $childrenResponse->assertOk();
        $children = $childrenResponse->json('data');
        
        $this->assertCount(1, $children);
        $this->assertEquals($childCategory->id, $children[0]['id']);

        // 6. Получение хлебных крошек
        $breadcrumbsResponse = $this->getJson("/api/categories/{$childCategory->id}/breadcrumbs");
        
        $breadcrumbsResponse->assertOk();
        $breadcrumbs = $breadcrumbsResponse->json('data');
        
        $this->assertCount(2, $breadcrumbs);
        $this->assertEquals($rootCategory->id, $breadcrumbs[0]['id']);
        $this->assertEquals($childCategory->id, $breadcrumbs[1]['id']);
    }

    /**
     * Тест взаимодействия продуктов и категорий
     */
    public function test_product_category_integration(): void
    {
        Sanctum::actingAs($this->admin);

        // 1. Создаем несколько продуктов в разных категориях
        $category1 = Category::factory()->create(['name' => 'Laptops', 'is_active' => true]);
        $category2 = Category::factory()->create(['name' => 'Phones', 'is_active' => true]);

        $laptop1 = Product::factory()->create([
            'price' => 150000,
            'is_active' => true,
            'sku' => 'MacBook-Pro-15',
            'sku_org' => 'MBP15-2024',
        ]);
        
        ProductCategory::create([
            'product_id' => $laptop1->id,
            'category_id' => $category1->id,
            'is_primary' => true,
        ]);

        $laptop2 = Product::factory()->create([
            'price' => 100000,
            'is_active' => true,
            'sku' => 'Dell-XPS-13',
            'sku_org' => 'DX13-2024',
        ]);
        
        ProductCategory::create([
            'product_id' => $laptop2->id,
            'category_id' => $category1->id,
            'is_primary' => true,
        ]);

        $phone = Product::factory()->create([
            'price' => 80000,
            'is_active' => true,
            'sku' => 'iPhone-15-Pro',
            'sku_org' => 'IP15P-2024',
        ]);
        
        ProductCategory::create([
            'product_id' => $phone->id,
            'category_id' => $category2->id,
            'is_primary' => true,
        ]);

        // 2. Получение продуктов по категории
        $laptopsResponse = $this->getJson("/api/products/category/{$category1->id}");
        
        $laptopsResponse->assertOk();
        
        $laptops = $laptopsResponse->json('data.products');
        
        $this->assertCount(2, $laptops);

        // 3. Фильтрация продуктов по категории через общий список
        $filteredResponse = $this->getJson("/api/products?category_id={$category2->id}");
        
        $filteredResponse->assertOk();
        $filteredProducts = $filteredResponse->json('data.products');
        
        $this->assertCount(1, $filteredProducts);

        // 4. Поиск продуктов
        $searchResponse = $this->getJson('/api/products?search=MacBook');
        
        $searchResponse->assertOk();
        $searchResults = $searchResponse->json('data.products');
        
        $this->assertCount(1, $searchResults);

        // 5. Фильтрация по цене
        $priceFilterResponse = $this->getJson('/api/products?min_price=90000&max_price=120000');
        
        $priceFilterResponse->assertOk();
        $priceFiltered = $priceFilterResponse->json('data.products');
        
        $this->assertCount(1, $priceFiltered);

        // 6. Получение похожих товаров
        $relatedResponse = $this->getJson("/api/products/{$laptop1->id}/related");
        
        $relatedResponse->assertOk();
        $related = $relatedResponse->json('data');
        
        // Должен вернуть Dell XPS (из той же категории)
        $this->assertCount(1, $related);
    }

    /**
     * Тест обработки ошибок и граничных случаев
     */
    public function test_error_handling_and_edge_cases(): void
    {
        Sanctum::actingAs($this->admin);

        // 1. Попытка создать продукт с дублирующимся SKU
        Product::factory()->create(['sku' => 'DUPLICATE-SKU']);

        $duplicateSkuResponse = $this->postJson('/api/products', [
            'price' => 1000,
            'category_id' => $this->category->id,
            'sku' => 'DUPLICATE-SKU',
            'sku_org' => 'TEST-ORG-SKU'
        ]);

        $duplicateSkuResponse->assertUnprocessableEntity()
            ->assertJsonValidationErrors(['sku']);

        // 2. Попытка создать продукт с несуществующей категорией
        $invalidCategoryResponse = $this->postJson('/api/products', [
            'price' => 1000,
            'category_id' => 99999,
            'sku' => 'TEST-SKU',
            'sku_org' => 'TEST-ORG-SKU'
        ]);

        $invalidCategoryResponse->assertUnprocessableEntity()
            ->assertJsonValidationErrors(['category_id']);

        // 3. Попытка обновить несуществующий продукт
        $updateNonExistentResponse = $this->putJson('/api/products/99999', [
            'name' => 'Updated Name'
        ]);

        $updateNonExistentResponse->assertNotFound();

        // 4. Попытка получить несуществующий продукт
        $getNonExistentResponse = $this->getJson('/api/products/99999');
        
        $getNonExistentResponse->assertNotFound();

        // 5. Попытка получить несуществующую категорию
        $getNonExistentCategoryResponse = $this->getJson('/api/categories/99999');
        
        $getNonExistentCategoryResponse->assertNotFound();

        // 6. Валидация отрицательных значений
        $negativeValuesResponse = $this->postJson('/api/products', [
            'price' => -100,
            'category_id' => $this->category->id,
            'sku' => 'TEST-SKU-NEG',
            'sku_org' => 'TEST-ORG-SKU-NEG',
            'quantity' => -10
        ]);

        $negativeValuesResponse->assertUnprocessableEntity()
            ->assertJsonValidationErrors(['price', 'quantity']);
    }

    /**
     * Тест производительности API
     */
    public function test_api_performance(): void
    {
        // Создаем большое количество данных
        $categories = Category::factory(10)->create(['is_active' => true]);
        $products = Product::factory(50)->create();
        
        // Связываем продукты с категориями
        foreach ($products as $product) {
            ProductCategory::create([
                'product_id' => $product->id,
                'category_id' => $categories->random()->id,
                'is_primary' => true,
            ]);
        }

        // Тестируем производительность списка продуктов
        $start = microtime(true);
        $response = $this->getJson('/api/products');
        $time = microtime(true) - $start;

        $response->assertOk();
        $this->assertLessThan(1.0, $time, 'Список продуктов должен загружаться быстро');

        // Тестируем производительность дерева категорий
        $start = microtime(true);
        $response = $this->getJson('/api/categories');
        $time = microtime(true) - $start;

        $response->assertOk();
        $this->assertLessThan(0.5, $time, 'Дерево категорий должно загружаться быстро');
    }

    /**
     * Тест безопасности API
     */
    public function test_api_security(): void
    {
        // 1. Неаутентифицированный пользователь не может создавать продукты
        $unauthorizedResponse = $this->postJson('/api/products', [
            'price' => 1000,
            'category_id' => $this->category->id,
            'sku' => 'TEST-001',
            'sku_org' => 'TEST-ORG-001'
        ]);

        $unauthorizedResponse->assertUnauthorized();

        // 2. Покупатель не может создавать продукты
        $customer = User::factory()->create(['role' => 'customer']);
        Sanctum::actingAs($customer);

        $forbiddenResponse = $this->postJson('/api/products', [
            'price' => 1000,
            'category_id' => $this->category->id,
            'sku' => 'TEST-001-CUSTOMER',
            'sku_org' => 'TEST-ORG-001-CUSTOMER'
        ]);

        $forbiddenResponse->assertForbidden();

        // 3. Публичные эндпоинты доступны без аутентификации
        // Убираем текущую аутентификацию

        $publicEndpoints = [
            '/api/products',
            '/api/products/featured',
            '/api/categories',
            '/api/categories/roots',
        ];

        foreach ($publicEndpoints as $endpoint) {
            $response = $this->getJson($endpoint);
            $this->assertNotEquals(401, $response->getStatusCode(), 
                "Endpoint {$endpoint} should be public");
        }
    }
} 