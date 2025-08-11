<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Entities;

use App\Domain\Products\Domain\ValueObjects\ProductId;
use App\Domain\Products\Domain\ValueObjects\Money;
use App\Domain\Products\Domain\ValueObjects\ProductSlug;
use App\Domain\Products\Domain\ValueObjects\SKU;
use App\Domain\Catalog\Domain\Entities\Category;
use Illuminate\Support\Collection;

class Product
{
    public function __construct(
        private ProductId $id,
        private string $name,
        private ProductSlug $slug,
        private string $description,
        private Money $price,
        private ?Money $salePrice,
        private SKU $sku,
        private int $stockQuantity,
        private bool $isActive,
        private bool $isFeatured,
        private int $categoryId,
        private Collection $attributes,
        private Collection $specifications,
        private Collection $images,
        private float $rating = 0.0,
        private int $reviewsCount = 0,
        private ?\DateTimeImmutable $createdAt = null,
        private ?\DateTimeImmutable $updatedAt = null
    ) {
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? new \DateTimeImmutable();
    }

    public function getId(): ProductId
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSlug(): ProductSlug
    {
        return $this->slug;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getPrice(): Money
    {
        return $this->price;
    }

    public function getSalePrice(): ?Money
    {
        return $this->salePrice;
    }

    public function getSku(): SKU
    {
        return $this->sku;
    }

    public function getStockQuantity(): int
    {
        return $this->stockQuantity;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function isFeatured(): bool
    {
        return $this->isFeatured;
    }

    public function getCategoryId(): int
    {
        return $this->categoryId;
    }

    public function getAttributes(): Collection
    {
        return $this->attributes;
    }

    public function getSpecifications(): Collection
    {
        return $this->specifications;
    }

    public function getImages(): Collection
    {
        return $this->images;
    }

    public function getRating(): float
    {
        return $this->rating;
    }

    public function getReviewsCount(): int
    {
        return $this->reviewsCount;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    // Бизнес-методы
    public function updatePrice(Money $price): void
    {
        $this->price = $price;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function setSalePrice(?Money $salePrice): void
    {
        $this->salePrice = $salePrice;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function updateStock(int $quantity): void
    {
        if ($quantity < 0) {
            throw new \InvalidArgumentException('Количество товара не может быть отрицательным');
        }
        
        $this->stockQuantity = $quantity;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function decreaseStock(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Количество должно быть положительным');
        }
        
        if ($this->stockQuantity < $quantity) {
            throw new \DomainException('Недостаточное количество товара на складе');
        }
        
        $this->stockQuantity -= $quantity;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function increaseStock(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Количество должно быть положительным');
        }
        
        $this->stockQuantity += $quantity;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function activate(): void
    {
        $this->isActive = true;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function deactivate(): void
    {
        $this->isActive = false;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function setFeatured(bool $featured): void
    {
        $this->isFeatured = $featured;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function updateInfo(
        string $name,
        string $description,
        int $categoryId
    ): void {
        $this->name = $name;
        $this->description = $description;
        $this->categoryId = $categoryId;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function isInStock(): bool
    {
        return $this->stockQuantity > 0 && $this->isActive;
    }

    public function getEffectivePrice(): Money
    {
        return $this->salePrice ?? $this->price;
    }

    public function addAttribute(string $key, mixed $value): void
    {
        $this->attributes->put($key, $value);
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function removeAttribute(string $key): void
    {
        $this->attributes->forget($key);
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function addSpecification(string $key, mixed $value): void
    {
        $this->specifications->put($key, $value);
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function removeSpecification(string $key): void
    {
        $this->specifications->forget($key);
        $this->updatedAt = new \DateTimeImmutable();
    }
} 