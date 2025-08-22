<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Domain\ValueObjects;

class PersonName
{
    private string $value;

    public function __construct(string $name)
    {
        $this->validate($name);
        $this->value = trim($name);
    }

    public static function fromString(string $name): self
    {
        return new self($name);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    private function validate(string $name): void
    {
        $trimmedName = trim($name);
        
        if (empty($trimmedName)) {
            throw new \InvalidArgumentException('Имя не может быть пустым');
        }

        if (strlen($trimmedName) < 2) {
            throw new \InvalidArgumentException('Имя должно содержать минимум 2 символа');
        }

        if (strlen($trimmedName) > 100) {
            throw new \InvalidArgumentException('Имя не может быть длиннее 100 символов');
        }
    }
}

