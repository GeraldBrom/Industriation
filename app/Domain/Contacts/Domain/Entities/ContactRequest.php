<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Domain\Entities;

use App\Domain\Contacts\Domain\ValueObjects\Email;
use App\Domain\Contacts\Domain\ValueObjects\PersonName;
use App\Domain\Contacts\Domain\ValueObjects\PhoneNumber;

class ContactRequest
{
    public function __construct(
        private PersonName $name,
        private PhoneNumber $phone,
        private Email $email,
        private ?string $message = null,
        private ?\DateTimeImmutable $createdAt = null
    ) {
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
    }

    public static function create(
        PersonName $name,
        PhoneNumber $phone,
        Email $email,
        ?string $message = null
    ): self {
        return new self($name, $phone, $email, $message);
    }

    public function getName(): PersonName
    {
        return $this->name;
    }

    public function getPhone(): PhoneNumber
    {
        return $this->phone;
    }

    public function getEmail(): Email
    {
        return $this->email;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name->getValue(),
            'phone' => $this->phone->getValue(),
            'email' => $this->email->getValue(),
            'message' => $this->message,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
        ];
    }
}

