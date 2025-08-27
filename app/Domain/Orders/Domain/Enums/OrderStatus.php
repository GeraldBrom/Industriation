<?php

namespace App\Domain\Orders\Domain\Enums;

enum OrderStatus: string
{
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case PROCESSING = 'processing';
    case SHIPPED = 'shipped';
    case DELIVERED = 'delivered';
    case CANCELLED = 'cancelled';
    case REFUNDED = 'refunded';

    public function getLabel(): string
    {
        return match($this) {
            self::PENDING => 'Ожидает подтверждения',
            self::CONFIRMED => 'Подтвержден',
            self::PROCESSING => 'В обработке',
            self::SHIPPED => 'Отгружен',
            self::DELIVERED => 'Доставлен',
            self::CANCELLED => 'Отменен',
            self::REFUNDED => 'Возвращен',
        };
    }

    public function getColor(): string
    {
        return match($this) {
            self::PENDING => 'warning',
            self::CONFIRMED => 'info',
            self::PROCESSING => 'primary',
            self::SHIPPED => 'secondary',
            self::DELIVERED => 'success',
            self::CANCELLED => 'danger',
            self::REFUNDED => 'dark',
        };
    }

    public function canTransitionTo(OrderStatus $status): bool
    {
        return match($this) {
            self::PENDING => in_array($status, [self::CONFIRMED, self::CANCELLED]),
            self::CONFIRMED => in_array($status, [self::PROCESSING, self::CANCELLED]),
            self::PROCESSING => in_array($status, [self::SHIPPED, self::CANCELLED]),
            self::SHIPPED => in_array($status, [self::DELIVERED, self::REFUNDED]),
            self::DELIVERED => in_array($status, [self::REFUNDED]),
            self::CANCELLED => false,
            self::REFUNDED => false,
        };
    }

    public function isCompleted(): bool
    {
        return in_array($this, [self::DELIVERED, self::CANCELLED, self::REFUNDED]);
    }

    public function isActive(): bool
    {
        return in_array($this, [self::PENDING, self::CONFIRMED, self::PROCESSING, self::SHIPPED]);
    }
}