<?php

declare(strict_types=1);

namespace App\Domain\Products\Infrastructure\Repositories;

use App\Domain\Products\Domain\Entities\Product;
use App\Domain\Products\Domain\ValueObjects\ProductId;
use App\Domain\Products\Domain\ValueObjects\SKU;
use App\Domain\Products\Domain\ValueObjects\Money;
use App\Domain\Products\Domain\ValueObjects\ProductSlug;
use App\Domain\Products\Domain\Repositories\ProductRepositoryInterface;
use App\Models\Product as EloquentProduct;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentProductRepository implements ProductRepositoryInterface
{
    public function findById(ProductId $id): ?Product
    {
        $product = EloquentProduct::find($id->getValue());
        
        return $product ? $this->toDomainEntity($product) : null;
    }

    public function findBySku(SKU $sku): ?Product
    {
        $product = EloquentProduct::where('sku', $sku->getValue())->first();
        
        return $product ? $this->toDomainEntity($product) : null;
    }

    public function findBySlug(string $slug): ?Product
    {
        $product = EloquentProduct::where('slug', $slug)->first();
        
        return $product ? $this->toDomainEntity($product) : null;
    }

    public function findAll(
        ?int $categoryId = null,
        ?string $search = null,
        ?float $minPrice = null,
        ?float $maxPrice = null,
        ?bool $inStock = null,
        string $sort = 'name',
        int $page = 1,
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = EloquentProduct::query()->active();

        // Фильтр по категории
        if ($categoryId) {
            $query->inCategory($categoryId);
        }

        // Поиск
        if ($search) {
            $query->search($search);
        }

        // Фильтр по цене
        if ($minPrice !== null || $maxPrice !== null) {
            $min = $minPrice ?? 0;
            $max = $maxPrice ?? PHP_FLOAT_MAX;
            $query->priceBetween($min, $max);
        }

        // Фильтр по наличию
        if ($inStock !== null) {
            if ($inStock) {
                $query->inStock();
            }
        }

        // Сортировка
        match ($sort) {
            'price_asc' => $query->orderByPrice('asc'),
            'price_desc' => $query->orderByPrice('desc'),
            'rating' => $query->orderByRating(),
            'popularity' => $query->orderByPopularity(),
            'created_at' => $query->orderBy('created_at', 'desc'),
            default => $query->orderBy('name', 'asc'),
        };

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    public function findFeatured(int $limit = 10): array
    {
        $products = EloquentProduct::active()->featured()->limit($limit)->get();
        
        return $products->map(fn($p) => $this->toDomainEntity($p))->toArray();
    }

    public function findByCategory(int $categoryId, int $limit = 20): array
    {
        $products = EloquentProduct::active()
            ->inCategory($categoryId)
            ->limit($limit)
            ->get();
        
        return $products->map(fn($p) => $this->toDomainEntity($p))->toArray();
    }

    public function findRelated(ProductId $productId, int $limit = 6): array
    {
        $product = EloquentProduct::find($productId->getValue());
        
        if (!$product) {
            return [];
        }

        // Ищем похожие товары в той же категории
        $related = EloquentProduct::active()
            ->inCategory($product->category_id)
            ->where('id', '!=', $productId->getValue())
            ->limit($limit)
            ->get();
        
        return $related->map(fn($p) => $this->toDomainEntity($p))->toArray();
    }

    public function save(Product $product): void
    {
        $data = [
            'name' => $product->getName(),
            'slug' => $product->getSlug()->getValue(),
            'description' => $product->getDescription(),
            'price' => $product->getPrice()->getAmount(),
            'sale_price' => $product->getSalePrice()?->getAmount(),
            'sku' => $product->getSku()->getValue(),
            'stock_quantity' => $product->getStockQuantity(),
            'is_active' => $product->isActive(),
            'is_featured' => $product->isFeatured(),
            'category_id' => $product->getCategoryId(),
            'specifications' => $product->getSpecifications()->toArray(),
            'images' => $product->getImages()->toArray(),
            'rating' => $product->getRating(),
            'reviews_count' => $product->getReviewsCount(),
        ];

        if ($product->getId()->getValue() === 0) {
            // Создание нового продукта
            EloquentProduct::create($data);
        } else {
            // Обновление существующего
            EloquentProduct::where('id', $product->getId()->getValue())->update($data);
        }
    }

    public function delete(ProductId $id): void
    {
        EloquentProduct::where('id', $id->getValue())->delete();
    }

    public function existsBySku(SKU $sku, ?ProductId $excludeId = null): bool
    {
        $query = EloquentProduct::where('sku', $sku->getValue());
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId->getValue());
        }
        
        return $query->exists();
    }

    public function existsBySlug(string $slug, ?ProductId $excludeId = null): bool
    {
        $query = EloquentProduct::where('slug', $slug);
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId->getValue());
        }
        
        return $query->exists();
    }

    public function updateStock(ProductId $id, int $quantity): void
    {
        EloquentProduct::where('id', $id->getValue())
            ->update(['stock_quantity' => $quantity]);
    }

    public function getCount(): int
    {
        return EloquentProduct::count();
    }

    public function getCountByCategory(int $categoryId): int
    {
        return EloquentProduct::inCategory($categoryId)->count();
    }

    private function toDomainEntity(EloquentProduct $product): Product
    {
        return new Product(
            id: new ProductId($product->id),
            name: $product->name,
            slug: new ProductSlug($product->slug),
            description: $product->description ?? '',
            price: new Money($product->price),
            salePrice: $product->sale_price ? new Money($product->sale_price) : null,
            sku: new SKU($product->sku),
            stockQuantity: $product->stock_quantity,
            isActive: $product->is_active,
            isFeatured: $product->is_featured,
            categoryId: $product->category_id,
            attributes: new Collection($product->specifications ?? []),
            specifications: new Collection($product->specifications ?? []),
            images: new Collection($product->images ?? []),
            rating: $product->rating,
            reviewsCount: $product->reviews_count,
            createdAt: $product->created_at ? $product->created_at->toDateTimeImmutable() : null,
            updatedAt: $product->updated_at ? $product->updated_at->toDateTimeImmutable() : null
        );
    }
} 