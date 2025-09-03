<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Domain\Services;

use App\Domain\Wishlist\Domain\Repositories\WishlistRepositoryInterface;

class WishlistDomainService
{
    public function __construct(
        private WishlistRepositoryInterface $wishlistRepository
    ) {}

    /**
     * Добавить товар в избранное
     */
    public function addProductToWishlist(int $userId, int $productId): void
    {
        if ($this->wishlistRepository->hasProduct($userId, $productId)) {
            throw new \Exception("Товар с ID {$productId} уже добавлен в избранное");
        }

        $this->wishlistRepository->addProduct($userId, $productId);
    }

    /**
     * Удалить товар из избранного
     */
    public function removeProductFromWishlist(int $userId, int $productId): void
    {
        if (!$this->wishlistRepository->hasProduct($userId, $productId)) {
            throw new \Exception("Товар с ID {$productId} не найден в избранном");
        }

        $this->wishlistRepository->removeProduct($userId, $productId);
    }

    /**
     * Получить количество товаров в избранном пользователя
     */
    public function getWishlistItemsCount(int $userId): int
    {
        return $this->wishlistRepository->getItemsCount($userId);
    }

    /**
     * Получить все товары из избранного пользователя
     */
    public function getUserWishlistProducts(int $userId): array
    {
        return $this->wishlistRepository->getUserWishlistProducts($userId);
    }

    /**
     * Объединить гостевое избранное с пользовательским
     */
    public function mergeGuestWishlist(int $userId, array $guestProductIds): array
    {
        $addedProducts = [];
        $skippedProducts = [];

        foreach ($guestProductIds as $productId) {
            try {
                // Проверяем, есть ли уже товар в избранном
                if (!$this->wishlistRepository->hasProduct($userId, $productId)) {
                    $this->wishlistRepository->addProduct($userId, $productId);
                    $addedProducts[] = $productId;
                } else {
                    $skippedProducts[] = $productId;
                }
            } catch (\Exception $e) {
                // Если товар не существует или другая ошибка - пропускаем
                $skippedProducts[] = $productId;
            }
        }

        return [
            'added' => $addedProducts,
            'skipped' => $skippedProducts,
            'total_count' => $this->getWishlistItemsCount($userId)
        ];
    }

    /**
     * Получить товары по ID (для гостевого избранного)
     */
    public function getProductsByIds(array $productIds): array
    {
        return $this->wishlistRepository->getProductsByIds($productIds);
    }
}
