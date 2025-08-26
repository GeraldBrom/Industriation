<?php

namespace App\Domain\Cart\Domain\ValueObjects;

use App\Domain\Cart\Domain\Exceptions\InvalidSessionIdException;

final readonly class SessionId
{
    public function __construct(
        private string $value
    ) {
        if (empty($value) || strlen($value) < 10) {
            throw new InvalidSessionIdException();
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