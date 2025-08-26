<?php

namespace App\Domain\Cart\Domain\Repositories;

use App\Domain\Cart\Domain\Entities\Cart;
use App\Domain\Cart\Domain\ValueObjects\CartId;
use App\Domain\Cart\Domain\ValueObjects\SessionId;

interface CartRepositoryInterface
{
    public function find(CartId $id): ?Cart;

    public function findByUserId(int $userId): ?Cart;

    public function findBySessionId(SessionId $sessionId): ?Cart;

    public function save(Cart $cart): Cart;

    public function delete(CartId $id): void;

    public function deleteExpiredCarts(): int;

    public function mergeCartToUser(int $userId, SessionId $sessionId): ?Cart;
}
