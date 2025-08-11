<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\ValueObjects;

class SKU
{
    public function __construct(
        private readonly string $value
    ) {
        if (empty($value)) {
            throw new \InvalidArgumentException('SKU не может быть пустым');
        }
        
        if (strlen($value) > 100) {
            throw new \InvalidArgumentException('SKU не может быть длиннее 100 символов');
        }
        
        if (!preg_match('/^[A-Z0-9\-_]+$/', $value)) {
            throw new \InvalidArgumentException('SKU может содержать только заглавные буквы, цифры, дефисы и подчеркивания');
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(SKU $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
} 