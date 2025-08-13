<?php

declare(strict_types=1);

namespace App\Domain\Categories\Domain\ValueObjects;

use InvalidArgumentException;

class CategoryName
{
    private string $value;

    public function __construct(string $value)
    {
        $trimmedValue = trim($value);
        
        if (empty($trimmedValue)) {
            throw new InvalidArgumentException('Название категории не может быть пустым');
        }

        if (strlen($trimmedValue) > 255) {
            throw new InvalidArgumentException('Название категории не может быть длиннее 255 символов');
        }

        $this->value = $trimmedValue;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(CategoryName $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }
}

