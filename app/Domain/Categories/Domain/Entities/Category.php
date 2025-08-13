<?php

declare(strict_types=1);

namespace App\Domain\Categories\Domain\Entities;

use App\Domain\Categories\Domain\ValueObjects\CategoryId;
use App\Domain\Categories\Domain\ValueObjects\CategorySlug;
use App\Domain\Categories\Domain\ValueObjects\CategoryName;
use Illuminate\Support\Collection;

class Category
{
    public function __construct(
        private CategoryId $id,
        private CategoryName $name,
        private CategorySlug $slug,
        private string $description,
        private ?string $metaTitle,
        private ?string $metaDescription,
        private ?string $metaKeywords,
        private ?string $mainImage,
        private int $sortOrder,
        private bool $isActive,
        private ?CategoryId $parentId,
        private int $level,
        private Collection $children,
        private ?\DateTimeImmutable $createdAt = null,
        private ?\DateTimeImmutable $updatedAt = null
    ) {
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? new \DateTimeImmutable();
        $this->children = $children ?? collect();
    }

    public function getId(): CategoryId
    {
        return $this->id;
    }

    public function getName(): CategoryName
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

    public function getMetaTitle(): ?string
    {
        return $this->metaTitle;
    }

    public function getMetaDescription(): ?string
    {
        return $this->metaDescription;
    }

    public function getMetaKeywords(): ?string
    {
        return $this->metaKeywords;
    }

    public function getMainImage(): ?string
    {
        return $this->mainImage;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getParentId(): ?CategoryId
    {
        return $this->parentId;
    }

    public function getLevel(): int
    {
        return $this->level;
    }

    public function getChildren(): Collection
    {
        return $this->children;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function hasParent(): bool
    {
        return $this->parentId !== null;
    }

    public function hasChildren(): bool
    {
        return $this->children->isNotEmpty();
    }

    public function isRoot(): bool
    {
        return $this->level === 0;
    }

    public function changeName(CategoryName $name): void
    {
        $this->name = $name;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function changeSlug(CategorySlug $slug): void
    {
        $this->slug = $slug;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function changeDescription(string $description): void
    {
        $this->description = $description;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function changeMetaTitle(?string $metaTitle): void
    {
        $this->metaTitle = $metaTitle;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function changeMetaDescription(?string $metaDescription): void
    {
        $this->metaDescription = $metaDescription;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function changeMetaKeywords(?string $metaKeywords): void
    {
        $this->metaKeywords = $metaKeywords;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function changeMainImage(?string $mainImage): void
    {
        $this->mainImage = $mainImage;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function changeSortOrder(int $sortOrder): void
    {
        $this->sortOrder = $sortOrder;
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

    public function setParent(?CategoryId $parentId): void
    {
        $this->parentId = $parentId;
        $this->level = $parentId ? 1 : 0;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function addChild(Category $child): void
    {
        $this->children->push($child);
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function removeChild(CategoryId $childId): void
    {
        $this->children = $this->children->reject(function ($child) use ($childId) {
            return $child->getId()->equals($childId);
        });
        $this->updatedAt = new \DateTimeImmutable();
    }
}

