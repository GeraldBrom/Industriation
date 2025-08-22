<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Domain\ValueObjects;

class PhoneNumber
{
    private string $value;

    public function __construct(string $phone)
    {
        $this->validate($phone);
        $this->value = $this->normalize($phone);
    }

    public static function fromString(string $phone): self
    {
        return new self($phone);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    private function validate(string $phone): void
    {
        if (empty($phone)) {
            throw new \InvalidArgumentException('Номер телефона не может быть пустым');
        }

        $cleanPhone = preg_replace('/[^\d+]/', '', $phone);
        
        if (strlen($cleanPhone) < 10) {
            throw new \InvalidArgumentException('Номер телефона слишком короткий');
        }
    }

    private function normalize(string $phone): string
    {
        // Удаляем все символы кроме цифр и плюса
        $cleanPhone = preg_replace('/[^\d+]/', '', $phone);
        
        // Если номер начинается с 8, заменяем на +7
        if (str_starts_with($cleanPhone, '8') && strlen($cleanPhone) === 11) {
            $cleanPhone = '+7' . substr($cleanPhone, 1);
        }
        
        // Если номер начинается с 7, добавляем +
        if (str_starts_with($cleanPhone, '7') && strlen($cleanPhone) === 11) {
            $cleanPhone = '+' . $cleanPhone;
        }
        
        return $cleanPhone;
    }
}

