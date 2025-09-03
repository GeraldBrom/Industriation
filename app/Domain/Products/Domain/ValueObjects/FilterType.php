<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\ValueObjects;

enum FilterType: string
{
    case SELECT = 'select';
    case RANGE = 'range';
    case CHECKBOX = 'checkbox';
    case COLOR = 'color';

    public function isRange(): bool
    {
        return $this === self::RANGE;
    }

    public function isSelect(): bool
    {
        return $this === self::SELECT;
    }

    public static function fromString(string $type): self
    {
        return match($type) {
            'select' => self::SELECT,
            'range' => self::RANGE,
            'checkbox' => self::CHECKBOX,
            'color' => self::COLOR,
            default => throw new \InvalidArgumentException("Неизвестный тип фильтра: {$type}")
        };
    }

    public function toString(): string
    {
        return $this->value;
    }
}
