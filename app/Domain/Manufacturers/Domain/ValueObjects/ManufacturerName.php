<?php

declare(strict_types=1);

namespace App\Domain\Manufacturers\Domain\ValueObjects;

final class ManufacturerName
{
    public function __construct(private string $value)
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Название производителя не может быть пустым');
        }
        if (mb_strlen($trimmed) > 255) {
            throw new \InvalidArgumentException('Название производителя слишком длинное');
        }
        $this->value = $trimmed;
    }

    public function getValue(): string
    {
        return $this->value;
    }
}



