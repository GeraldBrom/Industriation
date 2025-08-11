<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'meta_keywords' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'sort_order' => 'integer',
        'level' => 'integer',
        'products_count' => 'integer',
        'show_in_menu' => 'boolean',
        'has_filters' => 'boolean',
    ];

    /**
     * Родительская категория
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * Дочерние категории
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    /**
     * Продукты категории
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Группы атрибутов категории
     */
    public function attributeGroups(): HasMany
    {
        return $this->hasMany(AttributeGroup::class);
    }

    /**
     * Scope для активных категорий
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope для рекомендуемых категорий
     */
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope для показа в меню
     */
    public function scopeInMenu($query)
    {
        return $query->where('show_in_menu', true);
    }

    /**
     * Scope для корневых категорий
     */
    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Scope для сортировки
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Получить все дочерние категории рекурсивно
     */
    public function getAllChildren()
    {
        return $this->children()->with('children');
    }

    /**
     * Проверить, является ли категория родительской для указанной
     */
    public function isParentOf(Category $category): bool
    {
        return $category->path && str_contains($category->path, $this->id);
    }

    /**
     * Построить путь категории
     */
    public function buildPath(): string
    {
        $path = [];
        $current = $this;
        $visited = [];

        while ($current && !in_array($current->id, $visited)) {
            $visited[] = $current->id;
            $path[] = $current->id;
            $current = $current->parent;
        }

        return implode('/', array_reverse($path));
    }
}
