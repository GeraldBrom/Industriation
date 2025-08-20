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
        $length = config('services.ssms_su.code_length', 6);
        
        if ($length <= 0) {
            throw new \InvalidArgumentException('Длина SMS кода должна быть больше 0');
        }
        
        if ($length === 1) {
            // Для длины 1 генерируем цифру от 1 до 9
            return (string) random_int(1, 9);
        }
        
        $min = (int) str_repeat('1', $length - 1);
        $max = (int) str_repeat('9', $length);
        
        // Генерируем код указанной длины из цифр
        return str_pad((string) random_int($min, $max), $length, '0', STR_PAD_LEFT);
    }

    private function validate(): void
    {
        $length = config('services.ssms_su.code_length', 6);
        $pattern = '/^\d{' . $length . '}$/';
        
        if (!preg_match($pattern, $this->value)) {
            throw new \InvalidArgumentException("SMS код должен состоять из {$length} цифр");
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
