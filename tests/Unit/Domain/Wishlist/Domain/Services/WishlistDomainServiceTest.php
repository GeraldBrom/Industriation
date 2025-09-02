<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Wishlist\Domain\Services;

use App\Domain\Wishlist\Domain\Services\WishlistDomainService;
use App\Domain\Wishlist\Domain\Repositories\WishlistRepositoryInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class WishlistDomainServiceTest extends TestCase
{
    private WishlistDomainService $service;
    private WishlistRepositoryInterface|MockObject $repository;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->repository = $this->createMock(WishlistRepositoryInterface::class);
        $this->service = new WishlistDomainService($this->repository);
    }

    public function test_add_product_to_wishlist_success(): void
    {
        // Arrange
        $userId = 1;
        $productId = 123;

        $this->repository
            ->expects($this->once())
            ->method('hasProduct')
            ->with($userId, $productId)
            ->willReturn(false);

        $this->repository
            ->expects($this->once())
            ->method('addProduct')
            ->with($userId, $productId);

        // Act & Assert
        $this->service->addProductToWishlist($userId, $productId);
    }

    public function test_add_product_to_wishlist_throws_exception_when_already_exists(): void
    {
        // Arrange
        $userId = 1;
        $productId = 123;

        $this->repository
            ->expects($this->once())
            ->method('hasProduct')
            ->with($userId, $productId)
            ->willReturn(true);

        $this->repository
            ->expects($this->never())
            ->method('addProduct');

        // Act & Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Товар с ID {$productId} уже добавлен в избранное");

        $this->service->addProductToWishlist($userId, $productId);
    }

    public function test_remove_product_from_wishlist_success(): void
    {
        // Arrange
        $userId = 1;
        $productId = 123;

        $this->repository
            ->expects($this->once())
            ->method('hasProduct')
            ->with($userId, $productId)
            ->willReturn(true);

        $this->repository
            ->expects($this->once())
            ->method('removeProduct')
            ->with($userId, $productId);

        // Act & Assert
        $this->service->removeProductFromWishlist($userId, $productId);
    }

    public function test_remove_product_from_wishlist_throws_exception_when_not_found(): void
    {
        // Arrange
        $userId = 1;
        $productId = 123;

        $this->repository
            ->expects($this->once())
            ->method('hasProduct')
            ->with($userId, $productId)
            ->willReturn(false);

        $this->repository
            ->expects($this->never())
            ->method('removeProduct');

        // Act & Assert
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Товар с ID {$productId} не найден в избранном");

        $this->service->removeProductFromWishlist($userId, $productId);
    }

    public function test_get_wishlist_items_count(): void
    {
        // Arrange
        $userId = 1;
        $expectedCount = 5;

        $this->repository
            ->expects($this->once())
            ->method('getItemsCount')
            ->with($userId)
            ->willReturn($expectedCount);

        // Act
        $result = $this->service->getWishlistItemsCount($userId);

        // Assert
        $this->assertEquals($expectedCount, $result);
    }

    public function test_get_user_wishlist_products(): void
    {
        // Arrange
        $userId = 1;
        $expectedProducts = [
            ['id' => 1, 'name' => 'Product 1'],
            ['id' => 2, 'name' => 'Product 2'],
        ];

        $this->repository
            ->expects($this->once())
            ->method('getUserWishlistProducts')
            ->with($userId)
            ->willReturn($expectedProducts);

        // Act
        $result = $this->service->getUserWishlistProducts($userId);

        // Assert
        $this->assertEquals($expectedProducts, $result);
    }

    public function test_merge_guest_wishlist_success(): void
    {
        // Arrange
        $userId = 1;
        $guestProductIds = [1, 2, 3, 4];

        // Товары 1 и 3 уже есть в избранном, 2 и 4 - новые
        $this->repository
            ->method('hasProduct')
            ->willReturnMap([
                [$userId, 1, true],  // уже есть
                [$userId, 2, false], // новый
                [$userId, 3, true],  // уже есть
                [$userId, 4, false], // новый
            ]);

        // Ожидаем добавление только товаров 2 и 4
        $addedProducts = [];
        $this->repository
            ->expects($this->exactly(2))
            ->method('addProduct')
            ->willReturnCallback(function ($userIdParam, $productIdParam) use ($userId, &$addedProducts) {
                $this->assertEquals($userId, $userIdParam);
                $this->assertContains($productIdParam, [2, 4]);
                $addedProducts[] = $productIdParam;
            });

        $this->repository
            ->expects($this->once())
            ->method('getItemsCount')
            ->with($userId)
            ->willReturn(6);

        // Act
        $result = $this->service->mergeGuestWishlist($userId, $guestProductIds);

        // Assert
        $this->assertEquals([2, 4], $result['added']);
        $this->assertEquals([1, 3], $result['skipped']);
        $this->assertEquals(6, $result['total_count']);
    }

    public function test_merge_guest_wishlist_handles_exceptions(): void
    {
        // Arrange
        $userId = 1;
        $guestProductIds = [1, 2, 3];

        $this->repository
            ->method('hasProduct')
            ->willReturnMap([
                [$userId, 1, false],
                [$userId, 2, false],
                [$userId, 3, false],
            ]);

        // Товар 2 вызовет исключение при добавлении
        $this->repository
            ->method('addProduct')
            ->willReturnCallback(function ($userId, $productId) {
                if ($productId === 2) {
                    throw new \Exception('Product not found');
                }
            });

        $this->repository
            ->expects($this->once())
            ->method('getItemsCount')
            ->with($userId)
            ->willReturn(2);

        // Act
        $result = $this->service->mergeGuestWishlist($userId, $guestProductIds);

        // Assert
        $this->assertEquals([1, 3], $result['added']);
        $this->assertEquals([2], $result['skipped']);
        $this->assertEquals(2, $result['total_count']);
    }

    public function test_merge_guest_wishlist_with_empty_array(): void
    {
        // Arrange
        $userId = 1;
        $guestProductIds = [];

        $this->repository
            ->expects($this->never())
            ->method('hasProduct');

        $this->repository
            ->expects($this->never())
            ->method('addProduct');

        $this->repository
            ->expects($this->once())
            ->method('getItemsCount')
            ->with($userId)
            ->willReturn(0);

        // Act
        $result = $this->service->mergeGuestWishlist($userId, $guestProductIds);

        // Assert
        $this->assertEquals([], $result['added']);
        $this->assertEquals([], $result['skipped']);
        $this->assertEquals(0, $result['total_count']);
    }
}
