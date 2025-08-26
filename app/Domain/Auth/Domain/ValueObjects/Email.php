<?php

declare(strict_types=1);

namespace App\Domain\Auth\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class Email
{
    private string $value;

    public function __construct(string $email)
    {
        $trimmedEmail = strtolower(trim($email));
        $this->validate($trimmedEmail);
        $this->value = $trimmedEmail;
    }

    private function validate(string $email): void
    {
        if (empty($email)) {
            throw new InvalidArgumentException('Email не может быть пустым');
        }

        if (strlen($email) > 255) {
            throw new InvalidArgumentException('Email не может быть длиннее 255 символов');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Некорректный формат email: '.$email);
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getDomain(): string
    {
        return substr(strrchr($this->value, '@'), 1);
    }

    public function getLocalPart(): string
    {
        return strstr($this->value, '@', true);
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
