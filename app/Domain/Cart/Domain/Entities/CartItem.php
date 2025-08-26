<?php

namespace App\Domain\Cart\Domain\Entities;

use App\Domain\Cart\Domain\ValueObjects\CartItemId;
use App\Domain\Cart\Domain\ValueObjects\Quantity;
use App\Domain\Products\Domain\ValueObjects\Money;
use App\Domain\Products\Domain\ValueObjects\ProductId;
use Carbon\Carbon;

class CartItem
{
    private ?CartItemId $id;
    private ProductId $productId;
    private Quantity $quantity;
    private Money $unitPrice;
    private ?Carbon $addedAt;
    private ?Carbon $updatedAt;

    public function __construct(
        ProductId $productId,
        Quantity $quantity,
        Money $unitPrice,
        ?CartItemId $id = null,
        ?Carbon $addedAt = null,
        ?Carbon $updatedAt = null
    ) {
        $this->id = $id;
        $this->productId = $productId;
        $this->quantity = $quantity;
        $this->unitPrice = $unitPrice;
        $this->addedAt = $addedAt ?? Carbon::now();
        $this->updatedAt = $updatedAt;
    }

    public function getId(): ?CartItemId
    {
        return $this->id;
    }

    public function getProductId(): ProductId
    {
        return $this->productId;
    }

    public function getQuantity(): Quantity
    {
        return $this->quantity;
    }

    public function getUnitPrice(): Money
    {
        return $this->unitPrice;
    }

    public function getTotalPrice(): Money
    {
        return $this->unitPrice->multiply($this->quantity->value());
    }

    public function getAddedAt(): ?Carbon
    {
        return $this->addedAt;
    }

    public function getUpdatedAt(): ?Carbon
    {
        return $this->updatedAt;
    }

    public function updateQuantity(Quantity $newQuantity): void
    {
        if ($newQuantity->isEmpty()) {
            throw new \App\Domain\Cart\Domain\Exceptions\InvalidQuantityException('Cannot set quantity to zero. Remove item instead.');
        }

        $this->quantity = $newQuantity;
        $this->updatedAt = Carbon::now();
    }

    public function increaseQuantity(Quantity $additionalQuantity): void
    {
        $this->quantity = $this->quantity->add($additionalQuantity);
        $this->updatedAt = Carbon::now();
    }

    public function decreaseQuantity(Quantity $decreaseBy): void
    {
        $newQuantity = $this->quantity->subtract($decreaseBy);
        
        if ($newQuantity->isEmpty()) {
            throw new \App\Domain\Cart\Domain\Exceptions\InvalidQuantityException('Cannot decrease quantity to zero. Remove item instead.');
        }
        
        $this->quantity = $newQuantity;
        $this->updatedAt = Carbon::now();
    }

    public function updateUnitPrice(Money $newPrice): void
    {
        $this->unitPrice = $newPrice;
        $this->updatedAt = Carbon::now();
    }

    public function isSameProduct(ProductId $productId): bool
    {
        return $this->productId->equals($productId);
    }

    public function setId(CartItemId $id): void
    {
        $this->id = $id;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id?->value(),
            'product_id' => $this->productId->value(),
            'quantity' => $this->quantity->value(),
            'unit_price' => $this->unitPrice->getAmount(),
            'total_price' => $this->getTotalPrice()->getAmount(),
            'added_at' => $this->addedAt?->toISOString(),
            'updated_at' => $this->updatedAt?->toISOString(),
        ];
    }
}