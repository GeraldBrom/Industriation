<?php

declare(strict_types=1);

namespace App\Domain\Users\Domain\ValueObjects;

enum UserRole: string
{
    case ADMIN = 'admin';
    case MANAGER = 'manager';
    case CUSTOMER = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Администратор',
            self::MANAGER => 'Менеджер',
            self::CUSTOMER => 'Покупатель'
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ADMIN => 'Полный доступ к системе',
            self::MANAGER => 'Управление товарами и заказами',
            self::CUSTOMER => 'Покупки в магазине'
        };
    }

    public function permissions(): array
    {
        return match ($this) {
            self::ADMIN => [
                'users.manage',
                'products.manage',
                'orders.manage',
                'payments.manage',
                'categories.manage',
                'reports.view',
                'settings.manage',
            ],
            self::MANAGER => [
                'products.manage',
                'orders.manage',
                'categories.manage',
                'reports.view',
            ],
            self::CUSTOMER => [
                'cart.manage',
                'orders.own',
                'profile.manage',
            ]
        };
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions());
    }

    public function isStaff(): bool
    {
        return in_array($this, [self::ADMIN, self::MANAGER]);
    }
}
