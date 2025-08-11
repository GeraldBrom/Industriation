<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Entities;

class ProductImage
{
    public function __construct(
        private int $id,
        private int $productId,
        private string $url,
        private string $alt,
        private bool $isPrimary = false,
        private int $sortOrder = 0,
        private ?\DateTimeImmutable $createdAt = null,
        private ?\DateTimeImmutable $updatedAt = null
    ) {
        if (empty($url)) {
            throw new \InvalidArgumentException('URL изображения не может быть пустым');
        }
        
        if (empty($alt)) {
            throw new \InvalidArgumentException('Alt текст не может быть пустым');
        }
        
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? new \DateTimeImmutable();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getAlt(): string
    {
        return $this->alt;
    }

    public function isPrimary(): bool
    {
        return $this->isPrimary;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setPrimary(bool $isPrimary): void
    {
        $this->isPrimary = $isPrimary;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function updateUrl(string $url): void
    {
        if (empty($url)) {
            throw new \InvalidArgumentException('URL изображения не может быть пустым');
        }
        
        $this->url = $url;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function updateAlt(string $alt): void
    {
        if (empty($alt)) {
            throw new \InvalidArgumentException('Alt текст не может быть пустым');
        }
        
        $this->alt = $alt;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function updateSortOrder(int $sortOrder): void
    {
        $this->sortOrder = $sortOrder;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'alt' => $this->alt,
            'is_primary' => $this->isPrimary,
            'sort_order' => $this->sortOrder,
        ];
    }
} 