<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Domain\Repositories;

interface WishlistRepositoryInterface
{
    /**
     * Проверить, есть ли товар в избранном пользователя
     */
    public function hasProduct(int $userId, int $productId): bool;

    /**
     * Добавить товар в избранное пользователя
     */
    public function addProduct(int $userId, int $productId): void;

    /**
     * Удалить товар из избранного пользователя
     */
    public function removeProduct(int $userId, int $productId): void;

    /**
     * Получить количество товаров в избранном пользователя
     */
    public function getItemsCount(int $userId): int;

    /**
     * Получить все товары из избранного пользователя
     */
    public function getUserWishlistProducts(int $userId): array;

    /**
     * Получить товары по ID (для гостевого избранного)
     */
    public function getProductsByIds(array $productIds): array;
}
