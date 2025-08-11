<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'compare_price' => 'decimal:2',
        'stock_quantity' => 'integer',
        'min_quantity' => 'integer',
        'max_quantity' => 'integer',
        'track_inventory' => 'boolean',
        'allow_backorder' => 'boolean',
        'images' => 'array',
        'videos' => 'array',
        'documents' => 'array',
        'weight' => 'decimal:3',
        'length' => 'decimal:2',
        'width' => 'decimal:2',
        'height' => 'decimal:2',
        'volume' => 'decimal:3',
        'meta_keywords' => 'array',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_digital' => 'boolean',
        'requires_shipping' => 'boolean',
        'is_taxable' => 'boolean',
        'rating' => 'decimal:2',
        'reviews_count' => 'integer',
        'views_count' => 'integer',
        'sales_count' => 'integer',
        'available_from' => 'datetime',
        'available_until' => 'datetime',
        'specifications' => 'array',
        'features' => 'array',
        'related_products' => 'array',
        'accessories' => 'array',
        'sort_order' => 'integer',
    ];

    /**
     * Категория товара
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Производитель товара
     */
    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }

    /**
     * Серия товара
     */
    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    /**
     * Значения атрибутов товара
     */
    public function attributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
    }

    /**
     * Scope для активных товаров
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope для рекомендуемых товаров
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope для товаров в наличии
     */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('stock_quantity', '>', 0);
    }

    /**
     * Scope для цифровых товаров
     */
    public function scopeDigital(Builder $query): Builder
    {
        return $query->where('is_digital', true);
    }

    /**
     * Scope для физических товаров
     */
    public function scopePhysical(Builder $query): Builder
    {
        return $query->where('is_digital', false);
    }

    /**
     * Scope для сортировки по цене
     */
    public function scopeOrderByPrice(Builder $query, string $direction = 'asc'): Builder
    {
        return $query->orderBy('price', $direction);
    }

    /**
     * Scope для сортировки по рейтингу
     */
    public function scopeOrderByRating(Builder $query, string $direction = 'desc'): Builder
    {
        return $query->orderBy('rating', $direction);
    }

    /**
     * Scope для сортировки по популярности
     */
    public function scopeOrderByPopularity(Builder $query): Builder
    {
        return $query->orderBy('views_count', 'desc')->orderBy('sales_count', 'desc');
    }

    /**
     * Scope для фильтрации по категории
     */
    public function scopeInCategory(Builder $query, $categoryId): Builder
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * Scope для фильтрации по производителю
     */
    public function scopeByManufacturer(Builder $query, $manufacturerId): Builder
    {
        return $query->where('manufacturer_id', $manufacturerId);
    }

    /**
     * Scope для фильтрации по серии
     */
    public function scopeBySeries(Builder $query, $seriesId): Builder
    {
        return $query->where('series_id', $seriesId);
    }

    /**
     * Scope для фильтрации по диапазону цен
     */
    public function scopePriceBetween(Builder $query, $minPrice, $maxPrice): Builder
    {
        return $query->whereBetween('price', [$minPrice, $maxPrice]);
    }

    /**
     * Scope для поиска по названию и описанию
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->whereFullText(['name', 'description', 'sku'], $search);
    }

    /**
     * Получить актуальную цену товара (с учетом скидки)
     */
    public function getCurrentPrice(): float
    {
        return $this->sale_price ?? $this->price;
    }

    /**
     * Получить размер скидки в процентах
     */
    public function getDiscountPercentage(): ?float
    {
        if (!$this->sale_price || $this->sale_price >= $this->price || $this->price <= 0) {
            return null;
        }

        return round((($this->price - $this->sale_price) / $this->price) * 100, 2);
    }

    /**
     * Проверить, есть ли товар в наличии
     */
    public function isInStock(): bool
    {
        if (!$this->track_inventory) {
            return true;
        }

        return $this->stock_quantity > 0;
    }

    /**
     * Проверить, можно ли заказать товар
     */
    public function isOrderable(): bool
    {
        return $this->is_active && ($this->isInStock() || $this->allow_backorder);
    }

    /**
     * Получить главное изображение товара
     */
    public function getMainImage(): ?string
    {
        if (empty($this->images)) {
            return null;
        }

        // Ищем изображение помеченное как главное
        foreach ($this->images as $image) {
            if (is_array($image) && isset($image['is_primary']) && $image['is_primary']) {
                return $image['url'] ?? $image['path'] ?? null;
            }
        }

        // Если главное не найдено, берем первое
        $firstImage = $this->images[0];
        if (is_string($firstImage)) {
            return $firstImage;
        }

        return $firstImage['url'] ?? $firstImage['path'] ?? null;
    }

    /**
     * Получить все изображения товара
     */
    public function getAllImages(): array
    {
        return $this->images ?? [];
    }

    /**
     * Увеличить счетчик просмотров
     */
    public function incrementViews(): bool
    {
        return $this->increment('views_count');
    }

    /**
     * Уменьшить количество на складе
     */
    public function decrementStock(int $quantity): bool
    {
        if (!$this->track_inventory) {
            return true;
        }

        if ($this->stock_quantity < $quantity && !$this->allow_backorder) {
            return false;
        }

        return $this->decrement('stock_quantity', $quantity);
    }

    /**
     * Увеличить количество на складе
     */
    public function incrementStock(int $quantity): bool
    {
        if (!$this->track_inventory) {
            return true;
        }

        return $this->increment('stock_quantity', $quantity);
    }
}
