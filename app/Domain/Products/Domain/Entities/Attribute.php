<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Entities;

class Attribute
{
    public const TYPE_STRING = 'string';
    public const TYPE_INTEGER = 'integer';
    public const TYPE_FLOAT = 'float';
    public const TYPE_BOOLEAN = 'boolean';
    public const TYPE_SELECT = 'select';
    public const TYPE_MULTISELECT = 'multiselect';
    
    public function __construct(
        private int $id,
        private int $attributeGroupId,
        private string $name,
        private string $code,
        private string $type,
        private bool $isRequired,
        private bool $isFilterable,
        private bool $isSearchable,
        private ?string $defaultValue,
        private ?array $options,
        private string $description = '',
        private bool $isActive = true,
        private int $sortOrder = 0,
        private ?\DateTimeImmutable $createdAt = null,
        private ?\DateTimeImmutable $updatedAt = null
    ) {
        if (empty($name)) {
            throw new \InvalidArgumentException('Название атрибута не может быть пустым');
        }
        
        if (empty($code)) {
            throw new \InvalidArgumentException('Код атрибута не может быть пустым');
        }
        
        if (!preg_match('/^[a-z_]+$/', $code)) {
            throw new \InvalidArgumentException('Код атрибута может содержать только строчные буквы и подчеркивания');
        }
        
        if (!in_array($type, [self::TYPE_STRING, self::TYPE_INTEGER, self::TYPE_FLOAT, self::TYPE_BOOLEAN, self::TYPE_SELECT, self::TYPE_MULTISELECT])) {
            throw new \InvalidArgumentException('Недопустимый тип атрибута');
        }
        
        if (in_array($type, [self::TYPE_SELECT, self::TYPE_MULTISELECT]) && empty($options)) {
            throw new \InvalidArgumentException('Для типов select и multiselect необходимо указать опции');
        }
        
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->updatedAt = $updatedAt ?? new \DateTimeImmutable();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getAttributeGroupId(): int
    {
        return $this->attributeGroupId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function isRequired(): bool
    {
        return $this->isRequired;
    }

    public function isFilterable(): bool
    {
        return $this->isFilterable;
    }

    public function isSearchable(): bool
    {
        return $this->isSearchable;
    }

    public function getDefaultValue(): ?string
    {
        return $this->defaultValue;
    }

    public function getOptions(): ?array
    {
        return $this->options;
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

    public function updateInfo(
        string $name,
        string $description,
        ?string $defaultValue = null
    ): void {
        if (empty($name)) {
            throw new \InvalidArgumentException('Название атрибута не может быть пустым');
        }
        
        $this->name = $name;
        $this->description = $description;
        $this->defaultValue = $defaultValue;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function updateOptions(array $options): void
    {
        if (in_array($this->type, [self::TYPE_SELECT, self::TYPE_MULTISELECT]) && empty($options)) {
            throw new \InvalidArgumentException('Для типов select и multiselect необходимо указать опции');
        }
        
        $this->options = $options;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function setRequired(bool $isRequired): void
    {
        $this->isRequired = $isRequired;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function setFilterable(bool $isFilterable): void
    {
        $this->isFilterable = $isFilterable;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function setSearchable(bool $isSearchable): void
    {
        $this->isSearchable = $isSearchable;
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

    public function validateValue(mixed $value): bool
    {
        switch ($this->type) {
            case self::TYPE_STRING:
                return is_string($value);
            case self::TYPE_INTEGER:
                return is_int($value) || (is_string($value) && is_numeric($value));
            case self::TYPE_FLOAT:
                return is_float($value) || is_numeric($value);
            case self::TYPE_BOOLEAN:
                return is_bool($value) || in_array($value, [0, 1, '0', '1', 'true', 'false']);
            case self::TYPE_SELECT:
                return is_string($value) && in_array($value, array_column($this->options, 'value'));
            case self::TYPE_MULTISELECT:
                if (!is_array($value)) {
                    return false;
                }
                $validValues = array_column($this->options, 'value');
                foreach ($value as $v) {
                    if (!in_array($v, $validValues)) {
                        return false;
                    }
                }
                return true;
            default:
                return false;
        }
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'attribute_group_id' => $this->attributeGroupId,
            'name' => $this->name,
            'code' => $this->code,
            'type' => $this->type,
            'is_required' => $this->isRequired,
            'is_filterable' => $this->isFilterable,
            'is_searchable' => $this->isSearchable,
            'default_value' => $this->defaultValue,
            'options' => $this->options,
            'description' => $this->description,
            'is_active' => $this->isActive,
            'sort_order' => $this->sortOrder,
            'created_at' => $this->createdAt->format('Y-m-d H:i:s'),
            'updated_at' => $this->updatedAt->format('Y-m-d H:i:s'),
        ];
    }
} 