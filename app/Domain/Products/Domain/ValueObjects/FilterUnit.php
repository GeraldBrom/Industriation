<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\ValueObjects;

final class FilterUnit
{
    public function __construct(
        private readonly ?string $value
    ) {}

    public static function fromString(?string $unit): self
    {
        return new self($unit ? trim($unit) : null);
    }

    public static function empty(): self
    {
        return new self(null);
    }

    public function getValue(): ?string
    {
        return $this->value;
    }

    public function toString(): string
    {
        return $this->value ?? '';
    }

    public function isEmpty(): bool
    {
        return $this->value === null || $this->value === '';
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->toString();
    }
}
