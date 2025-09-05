<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductAttributeFilter extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'attribute_id',
        'attribute_group_id',
        'category_id',
        'name',
        'slug',
        'type',
        'options',
        'is_active',
        'priority',
        'unit',
    ];

    protected $casts = [
        'options' => 'array',
        'is_active' => 'boolean',
        'priority' => 'integer',
    ];

    /**
     * Атрибут продукта
     */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(ProductAttribute::class, 'attribute_id');
    }

    /**
     * Категория
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Группа атрибутов
     */
    public function attributeGroup(): BelongsTo
    {
        return $this->belongsTo(ProductAttributeGroup::class, 'attribute_group_id');
    }

    /**
     * Scope для активных фильтров
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope для сортировки по приоритету
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('priority', 'desc')->orderBy('name');
    }
}
