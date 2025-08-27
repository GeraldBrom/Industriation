<?php

namespace App\Domain\Orders\Domain\ValueObjects;

use InvalidArgumentException;

class CustomerInfo
{
    public function __construct(
        private ?string $inn,
        private ?string $kpp,
        private string $firstName,
        private string $lastName,
        private string $phone,
        private string $email
    ) {
        $this->validate();
    }

    public function getInn(): ?string
    {
        return $this->inn;
    }

    public function getKpp(): ?string
    {
        return $this->kpp;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function getFullName(): string
    {
        return $this->firstName . ' ' . $this->lastName;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function isLegalEntity(): bool
    {
        return !empty($this->inn);
    }

    private function validate(): void
    {
        if (empty($this->firstName)) {
            throw new InvalidArgumentException('First name is required');
        }

        if (empty($this->lastName)) {
            throw new InvalidArgumentException('Last name is required');
        }

        if (empty($this->phone)) {
            throw new InvalidArgumentException('Phone is required');
        }

        if (empty($this->email) || !filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Valid email is required');
        }

        if ($this->inn && !$this->isValidInn($this->inn)) {
            throw new InvalidArgumentException('Invalid INN format');
        }

        if ($this->kpp && !$this->isValidKpp($this->kpp)) {
            throw new InvalidArgumentException('Invalid KPP format');
        }
    }

    private function isValidInn(string $inn): bool
    {
        $inn = preg_replace('/\D/', '', $inn);
        return in_array(strlen($inn), [10, 12]) && ctype_digit($inn);
    }

    private function isValidKpp(string $kpp): bool
    {
        $kpp = preg_replace('/\D/', '', $kpp);
        return strlen($kpp) === 9 && ctype_digit($kpp);
    }

    public function toArray(): array
    {
        return [
            'inn' => $this->inn,
            'kpp' => $this->kpp,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'full_name' => $this->getFullName(),
            'phone' => $this->phone,
            'email' => $this->email,
            'is_legal_entity' => $this->isLegalEntity(),
        ];
    }
}