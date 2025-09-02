<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Wishlist\Application\Services;

use App\Domain\Wishlist\Application\Services\WishlistApplicationService;
use App\Domain\Wishlist\Domain\Services\WishlistDomainService;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class WishlistApplicationServiceTest extends TestCase
{
    private WishlistApplicationService $service;
    private WishlistDomainService|MockObject $domainService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->domainService = $this->createMock(WishlistDomainService::class);
        $this->service = new WishlistApplicationService($this->domainService);
    }

    public function test_add_to_wishlist_success(): void
    {
        // Arrange
        $userId = 1;
        $productId = 123;

        $this->domainService
            ->expects($this->once())
            ->method('addProductToWishlist')
            ->with($userId, $productId);

        $this->domainService
            ->expects($this->once())
            ->method('getWishlistItemsCount')
            ->with($userId)
            ->willReturn(5);

        // Act
        $result = $this->service->addToWishlist($userId, $productId);

        // Assert
        $this->assertTrue($result['success']);
        $this->assertEquals('Товар добавлен в избранное', $result['message']);
        $this->assertTrue($result['in_wishlist']);
        $this->assertEquals(5, $result['wishlist_count']);
    }

    public function test_add_to_wishlist_failure(): void
    {
        // Arrange
        $userId = 1;
        $productId = 123;
        $errorMessage = 'Товар уже в избранном';

        $this->domainService
            ->expects($this->once())
            ->method('addProductToWishlist')
            ->with($userId, $productId)
            ->willThrowException(new \Exception($errorMessage));

        // Act
        $result = $this->service->addToWishlist($userId, $productId);

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals($errorMessage, $result['message']);
        $this->assertFalse($result['in_wishlist']);
    }

    public function test_remove_from_wishlist_success(): void
    {
        // Arrange
        $userId = 1;
        $productId = 123;

        $this->domainService
            ->expects($this->once())
            ->method('removeProductFromWishlist')
            ->with($userId, $productId);

        $this->domainService
            ->expects($this->once())
            ->method('getWishlistItemsCount')
            ->with($userId)
            ->willReturn(4);

        // Act
        $result = $this->service->removeFromWishlist($userId, $productId);

        // Assert
        $this->assertTrue($result['success']);
        $this->assertEquals('Товар удален из избранного', $result['message']);
        $this->assertFalse($result['in_wishlist']);
        $this->assertEquals(4, $result['wishlist_count']);
    }

    public function test_remove_from_wishlist_failure(): void
    {
        // Arrange
        $userId = 1;
        $productId = 123;
        $errorMessage = 'Товар не найден в избранном';

        $this->domainService
            ->expects($this->once())
            ->method('removeProductFromWishlist')
            ->with($userId, $productId)
            ->willThrowException(new \Exception($errorMessage));

        // Act
        $result = $this->service->removeFromWishlist($userId, $productId);

        // Assert
        $this->assertFalse($result['success']);
        $this->assertEquals($errorMessage, $result['message']);
        $this->assertTrue($result['in_wishlist']);
    }

    public function test_get_user_wishlist(): void
    {
        // Arrange
        $userId = 1;
        $expectedProducts = [
            ['id' => 1, 'name' => 'Product 1'],
            ['id' => 2, 'name' => 'Product 2'],
        ];
        $expectedCount = 2;

        $this->domainService
            ->expects($this->once())
            ->method('getUserWishlistProducts')
            ->with($userId)
            ->willReturn($expectedProducts);

        $this->domainService
            ->expects($this->once())
            ->method('getWishlistItemsCount')
            ->with($userId)
            ->willReturn($expectedCount);

        // Act
        $result = $this->service->getUserWishlist($userId);

        // Assert
        $this->assertTrue($result['success']);
        $this->assertEquals($expectedProducts, $result['products']);
        $this->assertEquals($expectedCount, $result['count']);
    }

    public function test_merge_guest_wishlist_success(): void
    {
        // Arrange
        $userId = 1;
        $guestProductIds = [1, 2, 3];
        $mergeResult = [
            'added' => [1, 3],
            'skipped' => [2],
            'total_count' => 5
        ];

        $this->domainService
            ->expects($this->once())
            ->method('mergeGuestWishlist')
            ->with($userId, $guestProductIds)
            ->willReturn($mergeResult);

        // Act
        $result = $this->service->mergeGuestWishlist($userId, $guestProductIds);

        // Assert
        $this->assertTrue($result['success']);
        $this->assertEquals('Объединено избранное: добавлено 2 товаров, пропущено 1 товаров', $result['message']);
        $this->assertEquals([1, 3], $result['added_products']);
        $this->assertEquals([2], $result['skipped_products']);
        $this->assertEquals(5, $result['total_count']);
    }

    public function test_merge_guest_wishlist_failure(): void
    {
        // Arrange
        $userId = 1;
        $guestProductIds = [1, 2, 3];
        $errorMessage = 'Database error';

        $this->domainService
            ->expects($this->once())
            ->method('mergeGuestWishlist')
            ->with($userId, $guestProductIds)
            ->willThrowException(new \Exception($errorMessage));

        $this->domainService
            ->expects($this->once())
            ->method('getWishlistItemsCount')
            ->with($userId)
            ->willReturn(2);

        // Act
        $result = $this->service->mergeGuestWishlist($userId, $guestProductIds);

        // Assert
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Ошибка при объединении избранного', $result['message']);
        $this->assertEquals([], $result['added_products']);
        $this->assertEquals([], $result['skipped_products']);
        $this->assertEquals(2, $result['total_count']);
    }

    public function test_merge_guest_wishlist_with_empty_array(): void
    {
        // Arrange
        $userId = 1;
        $guestProductIds = [];
        $mergeResult = [
            'added' => [],
            'skipped' => [],
            'total_count' => 0
        ];

        $this->domainService
            ->expects($this->once())
            ->method('mergeGuestWishlist')
            ->with($userId, $guestProductIds)
            ->willReturn($mergeResult);

        // Act
        $result = $this->service->mergeGuestWishlist($userId, $guestProductIds);

        // Assert
        $this->assertTrue($result['success']);
        $this->assertEquals('Объединено избранное: добавлено 0 товаров, пропущено 0 товаров', $result['message']);
        $this->assertEquals([], $result['added_products']);
        $this->assertEquals([], $result['skipped_products']);
        $this->assertEquals(0, $result['total_count']);
    }
}
