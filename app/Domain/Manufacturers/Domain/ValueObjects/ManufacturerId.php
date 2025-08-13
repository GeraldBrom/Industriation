<?php

declare(strict_types=1);

namespace App\Domain\Manufacturers\Domain\ValueObjects;

final class ManufacturerId
{
    public function __construct(private int $value)
    {
        if ($value < 0) {
            throw new \InvalidArgumentException('ID производителя должен быть неотрицательным');
        }
    }

    public function getValue(): int
    {
        return $this->value;
    }
}



