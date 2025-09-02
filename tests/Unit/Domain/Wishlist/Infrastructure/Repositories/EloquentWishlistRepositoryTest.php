<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Wishlist\Infrastructure\Repositories;

use App\Domain\Wishlist\Infrastructure\Repositories\EloquentWishlistRepository;
use App\Models\User;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EloquentWishlistRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private EloquentWishlistRepository $repository;
    private User $user;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new EloquentWishlistRepository();
        
        // Создаем тестовых пользователей и товары
        $this->user = User::factory()->create();
        $this->product = Product::factory()->create(['status' => true]);
    }

    public function test_has_product_returns_true_when_exists(): void
    {
        // Arrange
        DB::table('wishlist')->insert([
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Act
        $result = $this->repository->hasProduct($this->user->id, $this->product->id);

        // Assert
        $this->assertTrue($result);
    }

    public function test_has_product_returns_false_when_not_exists(): void
    {
        // Act
        $result = $this->repository->hasProduct($this->user->id, $this->product->id);

        // Assert
        $this->assertFalse($result);
    }

    public function test_add_product_creates_record(): void
    {
        // Act
        $this->repository->addProduct($this->user->id, $this->product->id);

        // Assert
        $this->assertDatabaseHas('wishlist', [
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
        ]);
    }

    public function test_remove_product_deletes_record(): void
    {
        // Arrange
        DB::table('wishlist')->insert([
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Act
        $this->repository->removeProduct($this->user->id, $this->product->id);

        // Assert
        $this->assertDatabaseMissing('wishlist', [
            'user_id' => $this->user->id,
            'product_id' => $this->product->id,
        ]);
    }

    public function test_get_items_count_returns_correct_count(): void
    {
        // Arrange
        $otherUser = User::factory()->create();
        $products = Product::factory()->count(4)->create(['status' => true]);

        // Добавляем товары для основного пользователя
        DB::table('wishlist')->insert([
            ['user_id' => $this->user->id, 'product_id' => $products[0]->id, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $this->user->id, 'product_id' => $products[1]->id, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $this->user->id, 'product_id' => $products[2]->id, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Добавляем товар для другого пользователя (не должен учитываться)
        DB::table('wishlist')->insert([
            'user_id' => $otherUser->id,
            'product_id' => $products[3]->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Act
        $result = $this->repository->getItemsCount($this->user->id);

        // Assert
        $this->assertEquals(3, $result);
    }

    public function test_get_user_wishlist_products_returns_products_with_details(): void
    {
        // Arrange
        $product1 = Product::factory()->create([
            'name' => 'Test Product 1',
            'sku' => 'TEST001',
            'price' => 1000,
            'status' => true,
        ]);

        $product2 = Product::factory()->create([
            'name' => 'Test Product 2',
            'sku' => 'TEST002',
            'price' => 2000,
            'status' => true,
        ]);

        // Добавляем в избранное
        $wishlistCreatedAt1 = now()->subHour();
        $wishlistCreatedAt2 = now();

        DB::table('wishlist')->insert([
            [
                'user_id' => $this->user->id,
                'product_id' => $product1->id,
                'created_at' => $wishlistCreatedAt1,
                'updated_at' => $wishlistCreatedAt1,
            ],
            [
                'user_id' => $this->user->id,
                'product_id' => $product2->id,
                'created_at' => $wishlistCreatedAt2,
                'updated_at' => $wishlistCreatedAt2,
            ],
        ]);

        // Act
        $result = $this->repository->getUserWishlistProducts($this->user->id);

        // Assert
        $this->assertCount(2, $result);
        
        // Проверяем, что товары отсортированы по дате добавления (новые сначала)
        $this->assertEquals($product2->id, $result[0]->id);
        $this->assertEquals('Test Product 2', $result[0]->name);
        $this->assertEquals($product1->id, $result[1]->id);
        $this->assertEquals('Test Product 1', $result[1]->name);

        // Проверяем наличие всех необходимых полей
        $firstProduct = $result[0];
        $this->assertObjectHasProperty('id', $firstProduct);
        $this->assertObjectHasProperty('name', $firstProduct);
        $this->assertObjectHasProperty('sku', $firstProduct);
        $this->assertObjectHasProperty('price', $firstProduct);
        $this->assertObjectHasProperty('main_image', $firstProduct);
        $this->assertObjectHasProperty('quantity', $firstProduct);
        $this->assertObjectHasProperty('is_featured', $firstProduct);
        $this->assertObjectHasProperty('added_to_wishlist_at', $firstProduct);
    }

    public function test_get_user_wishlist_products_returns_empty_array_when_no_products(): void
    {
        // Act
        $result = $this->repository->getUserWishlistProducts($this->user->id);

        // Assert
        $this->assertEmpty($result);
    }

    public function test_get_user_wishlist_products_filters_by_user_id(): void
    {
        // Arrange
        $otherUser = User::factory()->create();

        $product1 = Product::factory()->create([
            'name' => 'User 1 Product',
            'sku' => 'USER1001',
            'status' => true,
        ]);

        $product2 = Product::factory()->create([
            'name' => 'User 2 Product',
            'sku' => 'USER2001',
            'status' => true,
        ]);

        // Добавляем в избранное разным пользователям
        DB::table('wishlist')->insert([
            [
                'user_id' => $this->user->id,
                'product_id' => $product1->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $otherUser->id,
                'product_id' => $product2->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Act
        $result = $this->repository->getUserWishlistProducts($this->user->id);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals($product1->id, $result[0]->id);
        $this->assertEquals('User 1 Product', $result[0]->name);
    }
}
