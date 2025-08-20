<?php

declare(strict_types=1);

namespace App\Domain\Auth\Domain\ValueObjects;

class SessionId
{
    private string $value;

    public function __construct(string $sessionId = null)
    {
        $this->value = $sessionId ?? $this->generate();
        $this->validate();
    }

    private function generate(): string
    {
        return bin2hex(random_bytes(32));
    }

    private function validate(): void
    {
        // Проверяем длину и допустимые символы согласно валидации в SendSmsRequest
        if (strlen($this->value) < 10 || strlen($this->value) > 64) {
            throw new \InvalidArgumentException('Некорректный идентификатор сессии');
        }
        
        // Разрешаем буквы, цифры, дефисы и подчеркивания
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $this->value)) {
            throw new \InvalidArgumentException('Некорректный идентификатор сессии');
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function equals(SessionId $other): bool
    {
        return $this->value === $other->value;
    }
}
