<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Application\Services;

use App\Domain\Wishlist\Domain\Services\WishlistDomainService;

class WishlistApplicationService
{
    public function __construct(
        private WishlistDomainService $wishlistDomainService
    ) {}

    /**
     * Добавить товар в избранное
     */
    public function addToWishlist(int $userId, int $productId): array
    {
        try {
            $this->wishlistDomainService->addProductToWishlist($userId, $productId);

            return [
                'success' => true,
                'message' => 'Товар добавлен в избранное',
                'in_wishlist' => true,
                'wishlist_count' => $this->wishlistDomainService->getWishlistItemsCount($userId)
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'in_wishlist' => false
            ];
        }
    }

    /**
     * Удалить товар из избранного
     */
    public function removeFromWishlist(int $userId, int $productId): array
    {
        try {
            $this->wishlistDomainService->removeProductFromWishlist($userId, $productId);

            return [
                'success' => true,
                'message' => 'Товар удален из избранного',
                'in_wishlist' => false,
                'wishlist_count' => $this->wishlistDomainService->getWishlistItemsCount($userId)
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'in_wishlist' => true
            ];
        }
    }

    /**
     * Получить избранное пользователя
     */
    public function getUserWishlist(int $userId): array
    {
        $products = $this->wishlistDomainService->getUserWishlistProducts($userId);
        $count = $this->wishlistDomainService->getWishlistItemsCount($userId);

        return [
            'success' => true,
            'products' => $products,
            'count' => $count
        ];
    }

    /**
     * Объединить гостевое избранное с пользовательским при авторизации
     */
    public function mergeGuestWishlist(int $userId, array $guestProductIds): array
    {
        try {
            $result = $this->wishlistDomainService->mergeGuestWishlist($userId, $guestProductIds);

            $message = sprintf(
                'Объединено избранное: добавлено %d товаров, пропущено %d товаров',
                count($result['added']),
                count($result['skipped'])
            );

            return [
                'success' => true,
                'message' => $message,
                'added_products' => $result['added'],
                'skipped_products' => $result['skipped'],
                'total_count' => $result['total_count']
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Ошибка при объединении избранного: ' . $e->getMessage(),
                'added_products' => [],
                'skipped_products' => [],
                'total_count' => $this->wishlistDomainService->getWishlistItemsCount($userId)
            ];
        }
    }

    /**
     * Получить товары по ID для гостевого избранного
     */
    public function getProductsByIds(array $productIds): array
    {
        try {
            $products = $this->wishlistDomainService->getProductsByIds($productIds);

            return [
                'success' => true,
                'products' => $products,
                'count' => count($products)
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Ошибка при получении товаров: ' . $e->getMessage(),
                'products' => [],
                'count' => 0
            ];
        }
    }
}
