<?php

namespace App\Domain\Orders\Domain\Enums;

enum DeliveryType: string
{
    case PICKUP = 'pickup';
    case TERMINAL = 'terminal';

    public function getLabel(): string
    {
        return match($this) {
            self::PICKUP => 'Самовывоз',
            self::TERMINAL => 'До терминала',
        };
    }

    public function requiresCity(): bool
    {
        return $this === self::TERMINAL;
    }

    public function requiresAddress(): bool
    {
        return $this === self::TERMINAL;
    }

    public function getBaseCost(): float
    {
        return match($this) {
            self::PICKUP => 0.0,
            self::TERMINAL => 1000.0,
        };
    }

    public function getDescription(): string
    {
        return match($this) {
            self::PICKUP => 'Самостоятельный вывоз со склада',
            self::TERMINAL => 'Доставка до ближайшего терминала в вашем городе',
        };
    }
}