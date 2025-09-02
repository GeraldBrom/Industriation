<?php

declare(strict_types=1);

namespace App\Domain\Wishlist\Domain\Entities;

class WishlistItem
{
    public function __construct(
        private int $id,
        private int $userId,
        private int $productId,
        private ?\DateTime $createdAt = null
    ) {
        $this->createdAt = $this->createdAt ?? new \DateTime();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->createdAt;
    }
}
