<?php

declare(strict_types=1);

namespace App\Domain\Auth\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class UserRole
{
    public const ADMIN = 'admin';

    public const MANAGER = 'manager';

    public const CUSTOMER = 'customer';

    private const VALID_ROLES = [
        self::ADMIN,
        self::MANAGER,
        self::CUSTOMER,
    ];

    private string $value;

    public function __construct(string $role)
    {
        $this->validate($role);
        $this->value = $role;
    }

    private function validate(string $role): void
    {
        if (! in_array($role, self::VALID_ROLES, true)) {
            throw new InvalidArgumentException(
                sprintf(
                    'Недопустимая роль: %s. Разрешенные роли: %s',
                    $role,
                    implode(', ', self::VALID_ROLES)
                )
            );
        }
    }

    public static function admin(): self
    {
        return new self(self::ADMIN);
    }

    public static function manager(): self
    {
        return new self(self::MANAGER);
    }

    public static function customer(): self
    {
        return new self(self::CUSTOMER);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function isAdmin(): bool
    {
        return $this->value === self::ADMIN;
    }

    public function isManager(): bool
    {
        return $this->value === self::MANAGER;
    }

    public function isCustomer(): bool
    {
        return $this->value === self::CUSTOMER;
    }

    public function hasPermission(string $permission): bool
    {
        return match ($this->value) {
            self::ADMIN => true,
            self::MANAGER => in_array($permission, ['read', 'write', 'manage_products']),
            self::CUSTOMER => in_array($permission, ['read', 'profile']),
            default => false,
        };
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
