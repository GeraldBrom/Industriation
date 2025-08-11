<?php

declare(strict_types=1);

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
        'show_in_menu' => 'boolean',
        'has_filters' => 'boolean',
        'sort_order' => 'integer',
        'level' => 'integer',
        'products_count' => 'integer',
    ];

    protected $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    // Отношения
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    public function allChildren(): HasMany
    {
        return $this->children()->with('allChildren');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function activeProducts(): HasMany
    {
        return $this->products()->where('is_active', true);
    }

    public function attributeGroups(): HasMany
    {
        return $this->hasMany(AttributeGroup::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeWithLevel($query, int $level)
    {
        return $query->where('level', $level);
    }

    public function scopeInMenu($query)
    {
        return $query->where('show_in_menu', true);
    }

    // Методы
    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    public function hasParent(): bool
    {
        return $this->parent_id !== null;
    }

    public function hasChildren(): bool
    {
        return $this->children()->count() > 0;
    }

    public function getAncestors(): array
    {
        $ancestors = [];
        $current = $this->parent;

        while ($current) {
            array_unshift($ancestors, $current);
            $current = $current->parent;
        }

        return $ancestors;
    }

    public function getDescendants(): array
    {
        $descendants = [];
        
        foreach ($this->children as $child) {
            $descendants[] = $child;
            $descendants = array_merge($descendants, $child->getDescendants());
        }

        return $descendants;
    }

    public function updatePath(): void
    {
        $path = '';
        $ancestors = $this->getAncestors();
        
        foreach ($ancestors as $ancestor) {
            $path .= $ancestor->id . '/';
        }
        $path .= $this->id;
        
        // Используем saveQuietly чтобы избежать срабатывания событий
        $this->path = $path;
        $this->saveQuietly();
    }

    public function updateLevel(): void
    {
        $level = count($this->getAncestors());
        
        // Используем saveQuietly чтобы избежать срабатывания событий
        $this->level = $level;
        $this->saveQuietly();
    }

    // События модели (временно отключены для тестирования)
    // protected static function boot()
    // {
    //     parent::boot();

    //     static::created(function ($category) {
    //         $category->updatePath();
    //         $category->updateLevel();
    //     });

    //     static::updated(function ($category) {
    //         if ($category->isDirty('parent_id')) {
    //             $category->updatePath();
    //             $category->updateLevel();
                
    //             // Обновляем пути для всех потомков
    //             foreach ($category->getDescendants() as $descendant) {
    //                 $descendant->updatePath();
    //                 $descendant->updateLevel();
    //             }
    //         }
    //     });
    // }
}
