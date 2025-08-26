<?php

namespace App\Domain\Cart\Domain\Entities;

use App\Domain\Cart\Domain\ValueObjects\CartId;
use App\Domain\Cart\Domain\ValueObjects\Quantity;
use App\Domain\Cart\Domain\ValueObjects\SessionId;
use App\Domain\Products\Domain\ValueObjects\Money;
use App\Domain\Products\Domain\ValueObjects\ProductId;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class Cart
{
    private ?CartId $id;
    private ?int $userId;
    private ?SessionId $sessionId;
    private Collection $items;
    private ?Carbon $createdAt;
    private ?Carbon $updatedAt;
    private ?Carbon $expiresAt;

    public function __construct(
        ?int $userId = null,
        ?SessionId $sessionId = null,
        ?CartId $id = null,
        ?Carbon $createdAt = null,
        ?Carbon $updatedAt = null,
        ?Carbon $expiresAt = null
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->sessionId = $sessionId;
        $this->items = new Collection();
        $this->createdAt = $createdAt ?? Carbon::now();
        $this->updatedAt = $updatedAt;
        $this->expiresAt = $expiresAt ?? Carbon::now()->addDays(30);
    }

    public function getId(): ?CartId
    {
        return $this->id;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getSessionId(): ?SessionId
    {
        return $this->sessionId;
    }

    public function getItems(): Collection
    {
        return $this->items;
    }

    public function getCreatedAt(): ?Carbon
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?Carbon
    {
        return $this->updatedAt;
    }

    public function getExpiresAt(): ?Carbon
    {
        return $this->expiresAt;
    }

    public function addItem(CartItem $item): void
    {
        $existingItem = $this->findItemByProductId($item->getProductId());

        if ($existingItem) {
            $existingItem->increaseQuantity($item->getQuantity());
        } else {
            $this->items->push($item);
        }

        $this->updatedAt = Carbon::now();
    }

    public function updateItemQuantity(ProductId $productId, Quantity $quantity): void
    {
        $item = $this->findItemByProductId($productId);
        
        if (!$item) {
            throw new \InvalidArgumentException('Item not found in cart');
        }

        if ($quantity->isEmpty()) {
            $this->removeItem($productId);
        } else {
            $item->updateQuantity($quantity);
            $this->updatedAt = Carbon::now();
        }
    }

    public function removeItem(ProductId $productId): void
    {
        $this->items = $this->items->reject(
            fn(CartItem $item) => $item->isSameProduct($productId)
        );
        
        $this->updatedAt = Carbon::now();
    }

    public function clearItems(): void
    {
        $this->items = new Collection();
        $this->updatedAt = Carbon::now();
    }

    public function getTotalItemsCount(): int
    {
        return $this->items->sum(fn(CartItem $item) => $item->getQuantity()->value());
    }

    public function getTotalAmount(): Money
    {
        if ($this->items->isEmpty()) {
            return Money::fromAmount(0.0);
        }

        $total = 0.0;
        foreach ($this->items as $item) {
            $total += $item->getTotalPrice()->getAmount();
        }

        return Money::fromAmount($total);
    }

    public function isEmpty(): bool
    {
        return $this->items->isEmpty();
    }

    public function hasItem(ProductId $productId): bool
    {
        return $this->findItemByProductId($productId) !== null;
    }

    public function getItemQuantity(ProductId $productId): ?Quantity
    {
        $item = $this->findItemByProductId($productId);
        return $item ? $item->getQuantity() : null;
    }

    public function isExpired(): bool
    {
        return $this->expiresAt && Carbon::now()->greaterThan($this->expiresAt);
    }

    public function extendExpiration(int $days = 30): void
    {
        $this->expiresAt = Carbon::now()->addDays($days);
        $this->updatedAt = Carbon::now();
    }

    public function assignToUser(int $userId): void
    {
        $this->userId = $userId;
        $this->sessionId = null;
        $this->updatedAt = Carbon::now();
    }

    public function setId(CartId $id): void
    {
        $this->id = $id;
    }

    private function findItemByProductId(ProductId $productId): ?CartItem
    {
        return $this->items->first(
            fn(CartItem $item) => $item->isSameProduct($productId)
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id?->value(),
            'user_id' => $this->userId,
            'session_id' => $this->sessionId?->value(),
            'items_count' => $this->getTotalItemsCount(),
            'total_amount' => $this->getTotalAmount()->getAmount(),
            'currency' => $this->getTotalAmount()->getCurrency(),
            'is_empty' => $this->isEmpty(),
            'items' => $this->items->map(fn(CartItem $item) => $item->toArray())->toArray(),
            'created_at' => $this->createdAt?->toISOString(),
            'updated_at' => $this->updatedAt?->toISOString(),
            'expires_at' => $this->expiresAt?->toISOString(),
        ];
    }
}