<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Repositories;

use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ProductRepositoryInterface
{
    public function findById(int $id): ?Product;

    public function findByIdWithRelations(int $id): ?Product;

    public function findBySlug(string $slug): ?Product;

    public function findBySlugWithRelations(string $slug): ?Product;

    public function existsBySku(string $sku): bool;

    public function existsBySlug(string $slug): bool;

    public function getProducts(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getFeaturedProducts(int $limit = 10): Collection;

    public function searchProducts(string $query, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getProductsByCategory(int $categoryId, int $perPage = 15): LengthAwarePaginator;

    public function getRelatedProducts(int $productId, int $limit = 10): Collection;

    public function getProductAccessories(int $productId, int $perPage = 9, int $page = 1, ?int $groupId = null): array;

    public function save(Product $product): void;

    public function delete(int $id): void;
}
