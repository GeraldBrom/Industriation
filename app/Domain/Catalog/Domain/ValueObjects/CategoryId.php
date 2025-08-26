<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Domain\ValueObjects;

class CategoryId
{
    public function __construct(
        private readonly int $value
    ) {
        if ($value <= 0) {
            throw new \InvalidArgumentException('ID категории должен быть положительным числом');
        }
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function equals(CategoryId $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
