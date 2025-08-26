<?php

namespace App\Domain\Cart\Domain\ValueObjects;

use App\Domain\Cart\Domain\Exceptions\InvalidQuantityException;

final readonly class Quantity
{
    public function __construct(
        private int $value
    ) {
        if ($value < 0) {
            throw new InvalidQuantityException();
        }
    }

    public function value(): int
    {
        return $this->value;
    }

    public function isEmpty(): bool
    {
        return $this->value === 0;
    }

    public function add(Quantity $other): self
    {
        return new self($this->value + $other->value);
    }

    public function subtract(Quantity $other): self
    {
        $result = $this->value - $other->value;
        return new self(max(0, $result));
    }

    public function multiply(int $multiplier): self
    {
        if ($multiplier < 0) {
            throw new InvalidQuantityException('Multiplier cannot be negative');
        }
        
        return new self($this->value * $multiplier);
    }

    public function equals(Quantity $other): bool
    {
        return $this->value === $other->value;
    }

    public function greaterThan(Quantity $other): bool
    {
        return $this->value > $other->value;
    }

    public function lessThan(Quantity $other): bool
    {
        return $this->value < $other->value;
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public static function one(): self
    {
        return new self(1);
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