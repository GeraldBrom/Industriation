<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Entities;

use Illuminate\Support\Collection;

class AttributeGroup
{
    public function __construct(
        private int $id,
        private string $name,
        private string $code,
        private string $description,
        private bool $isActive,
        private int $sortOrder = 0,
        private ?\DateTimeImmutable $createdAt = null,
        private ?\DateTimeImmutable $updatedAt = null
    ) {
        if (empty($name)) {
            throw new \InvalidArgumentException('Название группы атрибутов не может быть пустым');
        }
        
        if (empty($code)) {
            throw new \InvalidArgumentException('Код группы атрибутов не может быть пустым');
        }
        
        if (!preg_match('/^[a-z_]+$/', $code)) {
            throw new \InvalidArgumentException('Код группы может содержать только строчные буквы и подчеркивания');
        }
        
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? new \DateTimeImmutable();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function updateInfo(string $name, string $description): void
    {
        if (empty($name)) {
            throw new \InvalidArgumentException('Название группы атрибутов не может быть пустым');
        }
        
        $this->name = $name;
        $this->description = $description;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function activate(): void
    {
        $this->isActive = true;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function deactivate(): void
    {
        $this->isActive = false;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function updateSortOrder(int $sortOrder): void
    {
        $this->sortOrder = $sortOrder;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'is_active' => $this->isActive,
            'sort_order' => $this->sortOrder,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
} 