<?php

declare(strict_types=1);

namespace App\Domain\Auth\Domain\ValueObjects;

class PhoneNumber
{
    private string $value;

    public function __construct(string $phone)
    {
        $this->value = $this->normalize($phone);
        $this->validate();
    }

    private function normalize(string $phone): string
    {
        // Убираем все не цифры
        $phone = preg_replace('/\D/', '', $phone);
        
        // Если номер начинается с 8, заменяем на 7
        if (str_starts_with($phone, '8') && strlen($phone) === 11) {
            $phone = '7' . substr($phone, 1);
        }
        
        // Если номер начинается с +7, убираем +
        if (str_starts_with($phone, '+7')) {
            $phone = substr($phone, 1);
        }
        
        return $phone;
    }

    private function validate(): void
    {
        // Проверяем что номер российский и корректной длины
        if (!preg_match('/^7\d{10}$/', $this->value)) {
            throw new \InvalidArgumentException('Некорректный номер телефона. Введите российский номер в формате +7XXXXXXXXXX');
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getFormatted(): string
    {
        return '+' . $this->value;
    }

    public function getMasked(): string
    {
        return '+' . substr($this->value, 0, 2) . '***' . substr($this->value, -4);
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function equals(PhoneNumber $other): bool
    {
        return $this->value === $other->value;
    }
}
