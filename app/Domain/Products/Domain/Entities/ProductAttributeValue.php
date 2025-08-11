<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Entities;

class ProductAttributeValue
{
    public function __construct(
        private int $id,
        private int $productId,
        private int $attributeId,
        private mixed $value,
        private ?\DateTimeImmutable $createdAt = null,
        private ?\DateTimeImmutable $updatedAt = null
    ) {
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? new \DateTimeImmutable();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function getAttributeId(): int
    {
        return $this->attributeId;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function updateValue(mixed $value, Attribute $attribute): void
    {
        if (!$attribute->validateValue($value)) {
            throw new \InvalidArgumentException('Недопустимое значение для данного атрибута');
        }
        
        $this->value = $value;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getValueAsString(): string
    {
        if (is_array($this->value)) {
            return implode(', ', $this->value);
        }
        
        if (is_bool($this->value)) {
            return $this->value ? 'Да' : 'Нет';
        }
        
        return (string) $this->value;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->productId,
            'attribute_id' => $this->attributeId,
            'value' => $this->value,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
} 