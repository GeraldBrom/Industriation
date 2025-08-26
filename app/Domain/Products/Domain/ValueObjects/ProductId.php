<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\ValueObjects;

class ProductId
{
    public function __construct(
        private readonly int $value
    ) {
        // Разрешаем 0 как временный ID для несохраненной сущности
        if ($value < 0) {
            throw new \InvalidArgumentException('ID продукта должен быть неотрицательным числом');
        }
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function value(): int
    {
        return $this->value;
    }

    public static function fromInt(int $value): self
    {
        return new self($value);
    }

    public function equals(ProductId $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
