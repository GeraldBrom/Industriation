<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\ValueObjects;

class ProductSlug
{
    public function __construct(
        private readonly string $value
    ) {
        if (empty($value)) {
            throw new \InvalidArgumentException('Slug не может быть пустым');
        }
        
        if (!preg_match('/^[a-z0-9\-]+$/', $value)) {
            throw new \InvalidArgumentException('Slug может содержать только строчные буквы, цифры и дефисы');
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(ProductSlug $other): bool
    {
        return $this->value === $other->value;
    }

    public static function fromString(string $name): ProductSlug
    {
        // Преобразуем название в slug
        $slug = mb_strtolower($name);
        $slug = preg_replace('/[^\w\s\-]/', '', $slug);
        $slug = preg_replace('/[\s\-]+/', '-', $slug);
        $slug = trim($slug, '-');
        
        return new ProductSlug($slug);
    }

    public function __toString(): string
    {
        return $this->value;
    }
} 