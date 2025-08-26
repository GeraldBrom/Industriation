<?php

namespace App\Domain\Cart\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class CartId
{
    public function __construct(
        private int $value
    ) {
        if ($value <= 0) {
            throw new InvalidArgumentException('Cart ID must be positive integer');
        }
    }

    public function value(): int
    {
        return $this->value;
    }

    public function equals(CartId $other): bool
    {
        return $this->value === $other->value;
    }

    public static function fromInt(int $value): self
    {
        return new self($value);
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}