<?php

declare(strict_types=1);

namespace App\Domain\Auth\Domain\ValueObjects;

class SmsCode
{
    private string $value;

    public function __construct(string $code = null)
    {
        $this->value = $code ?? $this->generate();
        $this->validate();
    }

    private function generate(): string
    {
        // Генерируем 6-значный код из цифр
        return str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function validate(): void
    {
        if (!preg_match('/^\d{6}$/', $this->value)) {
            throw new \InvalidArgumentException('SMS код должен состоять из 6 цифр');
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function verify(string $inputCode): bool
    {
        return $this->value === $inputCode;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function equals(SmsCode $other): bool
    {
        return $this->value === $other->value;
    }
}
