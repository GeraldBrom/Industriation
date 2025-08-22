<?php

declare(strict_types=1);

namespace App\Domain\Products\Infrastructure\Repositories;

use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentProductRepository implements ProductRepositoryInterface
{
    public function findById(int $id): ?Product
    {
        return Product::find($id);
    }

    public function findBySlug(string $slug): ?Product
    {
        return Product::where('sku', $slug)->first();
    }

    public function existsBySku(string $sku): bool
    {
        return Product::where('sku', $sku)->exists();
    }

    public function existsBySlug(string $slug): bool
    {
        return Product::where('sku', $slug)->exists();
    }

    public function getProducts(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Product::query();

        // Применяем фильтры
        if (isset($filters['category_id'])) {
            $query->byCategory($filters['category_id']);
        }

        if (isset($filters['manufacturer_id'])) {
            $query->byManufacturer($filters['manufacturer_id']);
        }

        if (isset($filters['search'])) {
            $query->search($filters['search']);
        }

        if (isset($filters['min_price']) && isset($filters['max_price'])) {
            $query->byPriceRange($filters['min_price'], $filters['max_price']);
        }

        if (isset($filters['in_stock']) && $filters['in_stock']) {
            $query->inStock();
        }

        if (isset($filters['sort'])) {
            $query->sortBy($filters['sort']);
        }

        return $query->paginate($perPage);
    }

    public function getFeaturedProducts(int $limit = 10): Collection
    {
        return Product::featured()
            ->active()
            ->orderBy('sort_order')
            ->limit($limit)
            ->get();
    }

    public function searchProducts(string $query, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $queryBuilder = Product::query()->search($query);

        // Применяем дополнительные фильтры
        if (isset($filters['category_id'])) {
            $queryBuilder->byCategory($filters['category_id']);
        }

        if (isset($filters['min_price']) && isset($filters['max_price'])) {
            $queryBuilder->byPriceRange($filters['min_price'], $filters['max_price']);
        }

        return $queryBuilder->paginate($perPage);
    }

    public function save(Product $product): void
    {
        $product->save();
    }

    public function delete(int $id): void
    {
        Product::destroy($id);
    }

    public function getProductsByCategory(int $categoryId, int $perPage = 15): LengthAwarePaginator
    {
        return Product::byCategory($categoryId)
            ->active()
            ->orderBy('sort_order')
            ->paginate($perPage);
    }

    public function getRelatedProducts(int $productId, int $limit = 10): Collection
    {
        $product = Product::find($productId);
        
        if (!$product) {
            return collect();
        }

        // Получаем ID категорий для данного продукта
        $categoryIds = $product->categories()->pluck('categories.id');
        
        if ($categoryIds->isEmpty()) {
            return collect();
        }

        return Product::whereHas('categories', function ($query) use ($categoryIds) {
                $query->whereIn('categories.id', $categoryIds);
            })
            ->where('id', '!=', $productId)
            ->active()
            ->limit($limit)
            ->get();
    }
} 