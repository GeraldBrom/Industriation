<?php

namespace App\Domain\Manufacturers\Domain\ValueObjects;

use Illuminate\Support\Str;

class ManufacturerSlug
{
    private string $value;

    public function __construct(string $value)
    {
        $this->value = $this->sanitize($value);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    private function sanitize(string $value): string
    {
        if (empty(trim($value))) {
            throw new \InvalidArgumentException('Slug не может быть пустым');
        }

        return Str::slug($value);
    }
}
