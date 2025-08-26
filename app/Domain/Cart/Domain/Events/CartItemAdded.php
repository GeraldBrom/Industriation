<?php

namespace App\Domain\Cart\Domain\Events;

use App\Domain\Cart\Domain\ValueObjects\CartId;
use App\Domain\Products\Domain\ValueObjects\ProductId;

class CartItemAdded extends AbstractDomainEvent
{
    public function __construct(
        public readonly CartId $cartId,
        public readonly ProductId $productId,
        public readonly int $quantity,
        public readonly float $unitPrice
    ) {
        parent::__construct();
    }
}
