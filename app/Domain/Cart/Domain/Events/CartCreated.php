<?php

namespace App\Domain\Cart\Domain\Events;

use App\Domain\Cart\Domain\ValueObjects\CartId;

class CartCreated extends AbstractDomainEvent
{
    public function __construct(
        public readonly CartId $cartId,
        public readonly ?int $userId,
        public readonly ?string $sessionId
    ) {
        parent::__construct();
    }
}
