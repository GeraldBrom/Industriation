<?php

declare(strict_types=1);

namespace App\Domain\Users\Domain\Events;

class UserUpdated
{
    public function __construct(
        public readonly int $userId,
        public readonly string $name,
        public readonly string $email,
        public readonly string $role,
        public readonly ?array $previousValues = null,
        public readonly ?\DateTime $updatedAt = null
    ) {
    }

    public function getPayload(): array
    {
        return [
            'user_id' => $this->userId,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'previous_values' => $this->previousValues,
            'updated_at' => $this->updatedAt?->format('Y-m-d H:i:s'),
            'event_type' => 'user.updated',
            'timestamp' => now()->toISOString(),
        ];
    }

    public function getRoutingKey(): string
    {
        return 'users.updated';
    }
}
