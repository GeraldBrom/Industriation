<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Repositories;

use App\Domain\Products\Domain\Entities\Product;
use App\Domain\Products\Domain\ValueObjects\ProductId;
use App\Domain\Products\Domain\ValueObjects\SKU;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProductRepositoryInterface
{
    public function findById(ProductId $id): ?Product;
    
    public function findBySku(SKU $sku): ?Product;
    
    public function findBySlug(string $slug): ?Product;
    
    public function findAll(
        ?int $categoryId = null,
        ?string $search = null,
        ?float $minPrice = null,
        ?float $maxPrice = null,
        ?bool $inStock = null,
        string $sort = 'name',
        int $page = 1,
        int $perPage = 15
    ): LengthAwarePaginator;
    
    public function findFeatured(int $limit = 10): array;
    
    public function findByCategory(int $categoryId, int $limit = 20): array;
    
    public function findRelated(ProductId $productId, int $limit = 6): array;
    
    public function save(Product $product): void;
    
    public function delete(ProductId $id): void;
    
    public function existsBySku(SKU $sku, ?ProductId $excludeId = null): bool;
    
    public function existsBySlug(string $slug, ?ProductId $excludeId = null): bool;
    
    public function updateStock(ProductId $id, int $quantity): void;
    
    public function getCount(): int;
    
    public function getCountByCategory(int $categoryId): int;
} 