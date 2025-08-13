<?php

declare(strict_types=1);

namespace App\Domain\Categories\Domain\ValueObjects;

use InvalidArgumentException;

class CategorySlug
{
    private string $value;

    public function __construct(string $value)
    {
        $trimmedValue = trim($value);
        
        if (empty($trimmedValue)) {
            throw new InvalidArgumentException('Slug категории не может быть пустым');
        }

        if (strlen($trimmedValue) > 255) {
            throw new InvalidArgumentException('Slug категории не может быть длиннее 255 символов');
        }

        // Проверяем, что slug содержит только допустимые символы
        if (!preg_match('/^[a-z0-9-]+$/', $trimmedValue)) {
            throw new InvalidArgumentException('Slug категории может содержать только латинские буквы в нижнем регистре, цифры и дефисы');
        }

        $this->value = $trimmedValue;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(CategorySlug $other): bool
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

    public static function generateFromName(string $name): self
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
        $slug = preg_replace('/[\s-]+/', '-', $slug);
        $slug = trim($slug, '-');
        
        return new self($slug);
    }
}

