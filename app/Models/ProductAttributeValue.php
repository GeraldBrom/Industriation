<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use App\Jobs\UpdateCategoryFiltersJob;

class ProductAttributeValue extends Model
{
    use HasFactory;

    protected $table = 'product_attribute_values';

    protected $fillable = [
        'product_id',
        'attribute_id', 
        'value_from',
        'value_to',
        'value_from_id',
        'value_to_id',
    ];

    protected $casts = [
        'value_from_id' => 'integer',
        'value_to_id' => 'integer',
    ];

    /**
     * Товар
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Атрибут
     */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(ProductAttribute::class);
    }

    /**
     * Категория
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Scope для фильтрации по товару
     */
    public function scopeForProduct(Builder $query, int $productId): Builder
    {
        return $query->where('product_id', $productId);
    }

    /**
     * Scope для фильтрации по атрибуту
     */
    public function scopeForAttribute(Builder $query, int $attributeId): Builder
    {
        return $query->where('attribute_id', $attributeId);
    }

    /**
     * Scope для фильтрации по категории
     */
    public function scopeForCategory(Builder $query, int $categoryId): Builder
    {
        return $query->whereHas('product', function ($q) use ($categoryId) {
            $q->where('category_id', $categoryId);
        });
    }

    /**
     * Установить значение в зависимости от типа атрибута
     * Аналог WooCommerce update_post_meta()
     */
    public function setValue($value, string $type = 'text'): void
    {
        // Автоматическая типизация значений
        switch ($type) {
            case 'range':
                if (is_array($value) && isset($value['from'], $value['to'])) {
                    $this->value_from = (string) $value['from'];
                    $this->value_to = (string) $value['to'];
                }
                break;

            default:
                $this->value_from = (string) $value;
                break;
        }

        $this->save();

        // Асинхронно обновляем кэш фильтров для категории товара
        UpdateCategoryFiltersJob::dispatch($this->product->category_id);
    }

    /**
     * Получить отформатированное значение для отображения
     * Аналог WooCommerce get_formatted_meta()
     */
    public function getDisplayValue(): string
    {
        if ($this->value_from !== null && $this->value_to !== null) {
            return $this->value_from . ' - ' . $this->value_to;
        }

        return $this->value_from ?? '';
    }

    /**
     * Получить сырое значение для фильтрации
     */
    public function getRawValue()
    {
        if ($this->value_from !== null && $this->value_to !== null) {
            return [
                'from' => $this->value_from,
                'to' => $this->value_to,
            ];
        }

        return $this->value_from;
    }

    /**
     * Проверить, попадает ли значение в указанный диапазон
     */
    public function isInRange($min, $max): bool
    {
        if ($this->value_from !== null && $this->value_to !== null) {
            $from = (float) $this->value_from;
            $to = (float) $this->value_to;
            return !($to < $min || $from > $max);
        }

        if (is_numeric($this->value_from)) {
            $value = (float) $this->value_from;
            return $value >= $min && $value <= $max;
        }

        return false;
    }

    /**
     * Event hooks
     */
    protected static function booted()
    {
        // При создании/обновлении значения атрибута - обновляем кэш фильтров
        static::saved(function ($model) {
            UpdateCategoryFiltersJob::dispatch($model->product->category_id);
        });

        static::deleted(function ($model) {
            UpdateCategoryFiltersJob::dispatch($model->product->category_id);
        });
    }
}