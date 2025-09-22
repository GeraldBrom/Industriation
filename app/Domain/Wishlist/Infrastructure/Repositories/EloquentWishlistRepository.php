<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Infrastructure\Repositories;

use App\Domain\Wishlist\Domain\Repositories\WishlistRepositoryInterface;
use Illuminate\Support\Facades\DB;

class EloquentWishlistRepository implements WishlistRepositoryInterface
{
    public function hasProduct(int $userId, int $productId): bool
    {
        return DB::table('wishlist')
            ->where('user_id', $userId)
            ->where('product_id', $productId)
            ->exists();
    }

    public function addProduct(int $userId, int $productId): void
    {
        // Проверяем существование товара перед добавлением
        $productExists = DB::table('products')
            ->where('id', $productId)
            ->exists();
            
        if (!$productExists) {
            throw new \Exception("Product with ID {$productId} does not exist");
        }

        DB::table('wishlist')->insert([
            'user_id' => $userId,
            'product_id' => $productId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function removeProduct(int $userId, int $productId): void
    {
        DB::table('wishlist')
            ->where('user_id', $userId)
            ->where('product_id', $productId)
            ->delete();
    }

    public function getItemsCount(int $userId): int
    {
        return DB::table('wishlist')
            ->where('user_id', $userId)
            ->count();
    }

    public function getUserWishlistProducts(int $userId): array
    {
        return DB::table('wishlist')
            ->join('products', 'wishlist.product_id', '=', 'products.id')
            ->where('wishlist.user_id', $userId)
            ->select([
                'products.*',
                'wishlist.created_at as added_to_wishlist_at'
            ])
            ->orderBy('wishlist.created_at', 'desc')
            ->get()
            ->toArray();
    }

    public function getProductsByIds(array $productIds): array
    {
        if (empty($productIds)) {
            return [];
        }

        return DB::table('products')
            ->whereIn('id', $productIds)
            ->where('is_active', true)
            ->select([
                'id',
                'name',
                'sku',
                'price',
                'main_image',
                'quantity',
                'is_featured',
                'created_at'
            ])
            ->get()
            ->toArray();
    }
}
