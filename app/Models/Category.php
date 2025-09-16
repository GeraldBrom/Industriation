<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'attribute_matrix' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'status' => 'boolean',
    ];

    /**
     * Get the parent category.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * Get the child categories.
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * Get the products in this category (многие-ко-многим).
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_categories')
            ->withPivot(['external_category_id', 'is_primary', 'sort_order'])
            ->withTimestamps()
            ->orderBy('product_categories.sort_order');
    }

    /**
     * Связи с товарами через pivot таблицу
     */
    public function productCategories(): HasMany
    {
        return $this->hasMany(ProductCategory::class);
    }

    /**
     * Scope a query to only include active categories.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include featured categories.
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope a query to only include root categories.
     */
    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Scope a query to order categories by sort order and name.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('name', 'asc');
    }

    /**
     * Scope для поиска по external_category_id
     */
    public function scopeByExternalId($query, int $externalId)
    {
        return $query->where('external_category_id', $externalId);
    }

    /**
     * Получить матрицу атрибутов категории
     */
    public function getAttributeMatrix(): array
    {
        return $this->attribute_matrix ?? [];
    }

    /**
     * Получить группы атрибутов для категории
     */
    public function getAttributeGroups(): array
    {
        $matrix = $this->getAttributeMatrix();

        return $matrix['groups'] ?? [];
    }

    /**
     * Получить атрибуты для конкретной группы
     */
    public function getAttributesForGroup(string $groupName): array
    {
        $groups = $this->getAttributeGroups();

        return $groups[$groupName]['attributes'] ?? [];
    }

    /**
     * Проверить, является ли группа фильтруемой (не "Шапка")
     */
    public function isFilterableGroup(string $groupName): bool
    {
        return $groupName !== 'Шапка';
    }

    /**
     * Получить все фильтруемые атрибуты категории
     */
    public function getFilterableAttributes(): array
    {
        $groups = $this->getAttributeGroups();
        $filterableAttributes = [];

        foreach ($groups as $groupName => $group) {
            if ($this->isFilterableGroup($groupName)) {
                foreach ($group['attributes'] as $attrName => $config) {
                    if ($config['filterable'] ?? false) {
                        $filterableAttributes[$attrName] = $config;
                    }
                }
            }
        }

        return $filterableAttributes;
    }

    /**
     * Установить матрицу атрибутов
     */
    public function setAttributeMatrix(array $matrix): void
    {
        $this->attribute_matrix = $matrix;
        $this->save();
    }

    /**
     * Добавить группу атрибутов в матрицу
     */
    public function addAttributeGroup(string $groupName, array $attributes, int $sortOrder = 0): void
    {
        $matrix = $this->getAttributeMatrix();
        $matrix['groups'][$groupName] = [
            'sort_order' => $sortOrder,
            'attributes' => $attributes,
        ];

        $this->setAttributeMatrix($matrix);
    }

    /**
     * Получить slug категории как VO
     */
    public function getSlug(): object
    {
        return new class($this->slug) {
            private string $value;

            public function __construct(string $value)
            {
                $this->value = $value;
            }

            public function getValue(): string
            {
                return $this->value;
            }

            public function __toString(): string
            {
                return $this->value;
            }
        };
    }

    /**
     * Получить название категории как VO
     */
    public function getName(): object
    {
        return new class($this->name) {
            private string $value;

            public function __construct(string $value)
            {
                $this->value = $value;
            }

            public function getValue(): string
            {
                return $this->value;
            }

            public function __toString(): string
            {
                return $this->value;
            }
        };
    }

    /**
     * Получить описание категории как VO
     */
    public function getDescription(): object
    {
        return new class($this->description ?? '') {
            private string $value;

            public function __construct(string $value)
            {
                $this->value = $value;
            }

            public function getValue(): string
            {
                return $this->value;
            }

            public function __toString(): string
            {
                return $this->value;
            }
        };
    }

    /**
     * Получить URL категории
     */
    public function getUrl(): string
    {
        return '/' . $this->slug;
    }

    /**
     * Получить изображение категории
     * Приоритет: main_image -> image
     */
    public function getImage(): ?string
    {
        return $this->main_image ?? $this->image;
    }
}
