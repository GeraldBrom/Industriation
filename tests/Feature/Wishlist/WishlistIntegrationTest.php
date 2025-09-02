<?php

declare(strict_types=1);

namespace Tests\Feature\Wishlist;

use App\Models\User;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WishlistIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private array $products;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        
        // Создаем несколько товаров для тестирования
        $this->products = Product::factory()->count(5)->create([
            'status' => true
        ])->toArray();
    }

    public function test_complete_wishlist_workflow(): void
    {
        // 1. Гость добавляет товары в localStorage (эмулируем через публичный API)
        $guestProducts = [$this->products[0]['id'], $this->products[1]['id'], $this->products[2]['id']];
        
        // Проверяем, что можем получить информацию о товарах для гостя
        $response = $this->postJson('/api/wishlist/products', [
            'product_ids' => $guestProducts
        ]);
        
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count' => 3
            ]);

        // 2. Пользователь авторизуется
        Sanctum::actingAs($this->user);

        // 3. Проверяем, что у пользователя пустое избранное
        $response = $this->getJson('/api/wishlist');
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'count' => 0
                ]
            ]);

        // 4. Добавляем один товар через авторизованный API
        $response = $this->postJson('/api/wishlist/add', [
            'product_id' => $this->products[3]['id']
        ]);
        
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'wishlist_count' => 1
            ]);

        // 5. Сливаем гостевое избранное с пользовательским
        $response = $this->postJson('/api/wishlist/merge', [
            'guest_products' => $guestProducts
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'added_products' => $guestProducts, // все товары должны быть добавлены
                'skipped_products' => [],
                'total_count' => 4 // 3 гостевых + 1 пользовательский
            ]);

        // 6. Проверяем финальное состояние избранного
        $response = $this->getJson('/api/wishlist');
        $response->assertStatus(200);
        
        $wishlistData = $response->json('data');
        $this->assertEquals(4, $wishlistData['count']);
        $this->assertCount(4, $wishlistData['products']);

        // 7. Удаляем один товар
        $response = $this->deleteJson('/api/wishlist/remove', [
            'product_id' => $this->products[0]['id']
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'wishlist_count' => 3
            ]);

        // 8. Проверяем финальное состояние
        $response = $this->getJson('/api/wishlist');
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'count' => 3
                ]
            ]);

        // Проверяем, что в БД правильные данные
        $this->assertDatabaseMissing('wishlist', [
            'user_id' => $this->user->id,
            'product_id' => $this->products[0]['id'],
        ]);

        $this->assertDatabaseHas('wishlist', [
            'user_id' => $this->user->id,
            'product_id' => $this->products[1]['id'],
        ]);
    }

    public function test_merge_with_duplicate_products(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Добавляем товары в пользовательское избранное
        $userProducts = [$this->products[0]['id'], $this->products[1]['id']];
        foreach ($userProducts as $productId) {
            $this->postJson('/api/wishlist/add', ['product_id' => $productId]);
        }

        // Гостевое избранное содержит пересекающиеся товары
        $guestProducts = [
            $this->products[0]['id'], // дубликат
            $this->products[1]['id'], // дубликат
            $this->products[2]['id'], // новый
            $this->products[3]['id'], // новый
        ];

        // Act
        $response = $this->postJson('/api/wishlist/merge', [
            'guest_products' => $guestProducts
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'added_products' => [$this->products[2]['id'], $this->products[3]['id']],
                'skipped_products' => [$this->products[0]['id'], $this->products[1]['id']],
                'total_count' => 4
            ]);
    }

    public function test_merge_with_nonexistent_products(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Гостевое избранное содержит несуществующие товары
        $guestProducts = [
            $this->products[0]['id'], // существует
            99999,                    // не существует
            $this->products[1]['id'], // существует
            99998,                    // не существует
        ];

        // Act
        $response = $this->postJson('/api/wishlist/merge', [
            'guest_products' => $guestProducts
        ]);

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'added_products' => [$this->products[0]['id'], $this->products[1]['id']],
                'skipped_products' => [99999, 99998],
                'total_count' => 2
            ]);
    }

    public function test_wishlist_performance_with_many_products(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Создаем много товаров
        $manyProducts = Product::factory()->count(50)->create(['status' => true]);
        $productIds = $manyProducts->pluck('id')->toArray();

        // Act - добавляем все товары через merge
        $startTime = microtime(true);
        
        $response = $this->postJson('/api/wishlist/merge', [
            'guest_products' => $productIds
        ]);
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        // Assert
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'total_count' => 50
            ]);

        // Проверяем, что операция выполнилась достаточно быстро (менее 2 секунд)
        $this->assertLessThan(2.0, $executionTime, 'Merge operation took too long');

        // Проверяем получение избранного
        $startTime = microtime(true);
        
        $response = $this->getJson('/api/wishlist');
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'count' => 50
                ]
            ]);

        // Проверяем, что получение также быстрое
        $this->assertLessThan(1.0, $executionTime, 'Get wishlist operation took too long');
    }

    public function test_concurrent_wishlist_operations(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Добавляем товар
        $this->postJson('/api/wishlist/add', [
            'product_id' => $this->products[0]['id']
        ]);

        // Эмулируем конкурентные операции
        $responses = [];
        
        // Пытаемся добавить тот же товар несколько раз одновременно
        for ($i = 0; $i < 3; $i++) {
            $responses[] = $this->postJson('/api/wishlist/add', [
                'product_id' => $this->products[0]['id']
            ]);
        }

        // Assert - все запросы должны вернуть ошибку (товар уже добавлен)
        foreach ($responses as $response) {
            $response->assertStatus(400)
                ->assertJson(['success' => false]);
        }

        // Проверяем, что товар добавлен только один раз
        $count = DB::table('wishlist')
            ->where('user_id', $this->user->id)
            ->where('product_id', $this->products[0]['id'])
            ->count();

        $this->assertEquals(1, $count);
    }

    public function test_wishlist_data_consistency(): void
    {
        // Arrange
        Sanctum::actingAs($this->user);

        // Добавляем товары
        $productIds = [$this->products[0]['id'], $this->products[1]['id'], $this->products[2]['id']];
        
        foreach ($productIds as $productId) {
            $this->postJson('/api/wishlist/add', ['product_id' => $productId]);
        }

        // Act - получаем избранное через API
        $apiResponse = $this->getJson('/api/wishlist');
        
        // Получаем данные напрямую из БД
        $dbCount = DB::table('wishlist')
            ->where('user_id', $this->user->id)
            ->count();

        $dbProducts = DB::table('wishlist')
            ->join('products', 'wishlist.product_id', '=', 'products.id')
            ->where('wishlist.user_id', $this->user->id)
            ->select('products.id')
            ->get()
            ->pluck('id')
            ->toArray();

        // Assert - данные API и БД должны совпадать
        $apiData = $apiResponse->json('data');
        $this->assertEquals($dbCount, $apiData['count']);
        $this->assertCount($dbCount, $apiData['products']);

        $apiProductIds = array_column($apiData['products'], 'id');
        sort($apiProductIds);
        sort($dbProducts);
        
        $this->assertEquals($dbProducts, $apiProductIds);
    }
}
