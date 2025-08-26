<?php

namespace App\Domain\Cart\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class SessionId
{
    public function __construct(
        private string $value
    ) {
        if (empty($value)) {
            throw new InvalidArgumentException('Session ID cannot be empty');
        }

        if (strlen($value) < 10) {
            throw new InvalidArgumentException('Session ID must be at least 10 characters long');
        }
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(SessionId $other): bool
    {
        return $this->value === $other->value;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}