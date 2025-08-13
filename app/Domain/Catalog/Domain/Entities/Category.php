<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Domain\Entities;

use App\Domain\Catalog\Domain\ValueObjects\CategoryId;
use App\Domain\Catalog\Domain\ValueObjects\CategorySlug;
use Illuminate\Support\Collection;

class Category
{
    public function __construct(
        private CategoryId $id,
        private string $name,
        private CategorySlug $slug,
        private string $description,
        private ?int $parentId,
        private bool $isActive,
        private int $sortOrder = 0,
        private ?string $metaTitle = null,
        private ?string $metaDescription = null,
        private ?string $image = null,
        private ?\DateTimeImmutable $createdAt = null,
        private ?\DateTimeImmutable $updatedAt = null
    ) {
        if (empty($name)) {
            throw new \InvalidArgumentException('Название категории не может быть пустым');
        }
        
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? new \DateTimeImmutable();
    }

    public function getId(): CategoryId
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSlug(): CategorySlug
    {
        return $this->slug;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getParentId(): ?int
    {
        return $this->parentId;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function getMetaTitle(): ?string
    {
        return $this->metaTitle;
    }

    public function getMetaDescription(): ?string
    {
        return $this->metaDescription;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function updateInfo(
        string $name,
        string $description,
        ?string $metaTitle = null,
        ?string $metaDescription = null
    ): void {
        if (empty($name)) {
            throw new \InvalidArgumentException('Название категории не может быть пустым');
        }
        
        $this->name = $name;
        $this->description = $description;
        $this->metaTitle = $metaTitle;
        $this->metaDescription = $metaDescription;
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

    public function updateSortOrder(int $sortOrder): void
    {
        $this->sortOrder = $sortOrder;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function setParent(?int $parentId): void
    {
        if ($parentId !== null && $parentId === $this->id->getValue()) {
            throw new \InvalidArgumentException('Категория не может быть родителем для самой себя');
        }
        
        $this->parentId = $parentId;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function setImage(?string $image): void
    {
        $this->image = $image;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function updateProductsCount(int $count): void
    {
        if ($count < 0) {
            throw new \InvalidArgumentException('Количество продуктов не может быть отрицательным');
        }
        
        // This method is no longer needed as productsCount is removed from constructor
        // $this->productsCount = $count;
        // $this->updatedAt = new \DateTimeImmutable();
    }

    public function incrementProductsCount(): void
    {
        // This method is no longer needed as productsCount is removed from constructor
        // $this->productsCount++;
        // $this->updatedAt = new \DateTimeImmutable();
    }

    public function decrementProductsCount(): void
    {
        // This method is no longer needed as productsCount is removed from constructor
        // if ($this->productsCount > 0) {
        //     $this->productsCount--;
        //     $this->updatedAt = new \DateTimeImmutable();
        // }
    }

    public function isRootCategory(): bool
    {
        return $this->parentId === null;
    }

    public function hasParent(): bool
    {
        return $this->parentId !== null;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id->getValue(),
            'name' => $this->name,
            'slug' => $this->slug->getValue(),
            'description' => $this->description,
            'parent_id' => $this->parentId,
            'is_active' => $this->isActive,
            'sort_order' => $this->sortOrder,
            'meta_title' => $this->metaTitle,
            'meta_description' => $this->metaDescription,
            'image' => $this->image,
            // 'products_count' => $this->productsCount, // Removed as per edit hint
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
} 