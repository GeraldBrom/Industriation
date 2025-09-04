<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\ValueObjects;

enum FilterType: string
{
    case SELECT = 'select';
    case RANGE = 'range';
    case COLOR = 'color';
    case GROUP = 'group';
    case MANUFACTURER = 'manufacturer';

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
            'color' => self::COLOR,
            'group' => self::GROUP,
            'manufacturer' => self::MANUFACTURER,
            default => throw new \InvalidArgumentException("Неизвестный тип фильтра: {$type}")
        };
    }

    public function toString(): string
    {
        return $this->value;
    }
}
