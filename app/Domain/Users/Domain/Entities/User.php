<?php

declare(strict_types=1);

namespace App\Domain\Users\Domain\Entities;

use App\Domain\Users\Domain\ValueObjects\UserRole;

class User
{
    public function __construct(
        private int $id,
        private string $name,
        private string $email,
        private UserRole $role,
        private ?\DateTime $emailVerifiedAt = null,
        private ?\DateTime $createdAt = null,
        private ?\DateTime $updatedAt = null
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getRole(): UserRole
    {
        return $this->role;
    }

    public function getEmailVerifiedAt(): ?\DateTime
    {
        return $this->emailVerifiedAt;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTime
    {
        return $this->updatedAt;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    public function isManager(): bool
    {
        return $this->role === UserRole::MANAGER;
    }

    public function isCustomer(): bool
    {
        return $this->role === UserRole::CUSTOMER;
    }

    public function isStaff(): bool
    {
        return in_array($this->role, [UserRole::ADMIN, UserRole::MANAGER]);
    }

    public function changeName(string $name): void
    {
        $this->name = $name;
        $this->updatedAt = new \DateTime();
    }

    public function changeEmail(string $email): void
    {
        $this->email = $email;
        $this->emailVerifiedAt = null; // Сброс верификации при смене email
        $this->updatedAt = new \DateTime();
    }

    public function changeRole(UserRole $role): void
    {
        $this->role = $role;
        $this->updatedAt = new \DateTime();
    }

    public function markEmailAsVerified(): void
    {
        $this->emailVerifiedAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }
}
