<?php

declare(strict_types=1);

namespace App\Domain\Users\Domain\Events;

class UserCreated
{
    public function __construct(
        public readonly int $userId,
        public readonly string $name,
        public readonly string $email,
        public readonly string $role,
        public readonly ?\DateTime $createdAt = null
    ) {
    }

    public function getPayload(): array
    {
        return [
            'user_id' => $this->userId,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'created_at' => $this->createdAt?->format('Y-m-d H:i:s'),
            'event_type' => 'user.created',
            'timestamp' => now()->toISOString(),
        ];
    }

    public function getRoutingKey(): string
    {
        return 'users.created';
    }
}
