<?php

declare(strict_types=1);

namespace App\Domain\Auth\Domain\ValueObjects;

use InvalidArgumentException;
use Illuminate\Support\Facades\Hash;

final readonly class Password
{
    private string $value;
    private bool $isHashed;

    public function __construct(string $password, bool $isHashed = false)
    {
        if (!$isHashed) {
            $this->validatePlainPassword($password);
            $this->value = $password;
        } else {
            $this->value = $password;
        }
        
        $this->isHashed = $isHashed;
    }

    private function validatePlainPassword(string $password): void
    {
        if (empty(trim($password))) {
            throw new InvalidArgumentException('Пароль не может быть пустым');
        }

        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Пароль должен содержать минимум 8 символов');
        }

        if (strlen($password) > 255) {
            throw new InvalidArgumentException('Пароль не может быть длиннее 255 символов');
        }
    }

    public static function fromPlain(string $plainPassword): self
    {
        return new self($plainPassword, false);
    }

    public static function fromHash(string $hashedPassword): self
    {
        return new self($hashedPassword, true);
    }

    public function getHashedValue(): string
    {
        if ($this->isHashed) {
            return $this->value;
        }

        return Hash::make($this->value);
    }

    public function verify(string $plainPassword): bool
    {
        if (!$this->isHashed) {
            return $this->value === $plainPassword;
        }

        return Hash::check($plainPassword, $this->value);
    }

    public function isHashed(): bool
    {
        return $this->isHashed;
    }

    /**
     * Проверка сложности пароля
     */
    public function isStrong(): bool
    {
        if ($this->isHashed) {
            return true; // Не можем проверить хешированный пароль
        }

        $hasUpper = preg_match('/[A-Z]/', $this->value);
        $hasLower = preg_match('/[a-z]/', $this->value);
        $hasNumber = preg_match('/[0-9]/', $this->value);
        $hasSpecial = preg_match('/[^A-Za-z0-9]/', $this->value);

        return $hasUpper && $hasLower && $hasNumber && $hasSpecial;
    }
}