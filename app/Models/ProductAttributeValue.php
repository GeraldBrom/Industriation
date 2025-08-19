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

    protected $table = 'product_attribute_values_optimized';

    protected $fillable = [
        'product_id',
        'attribute_id', 
        'category_id',
        'meta_value',
        'meta_value_num',
        'meta_value_date',
        'range_from',
        'range_to',
        'unit',
        'sort_order',
    ];

    protected $casts = [
        'meta_value_num' => 'decimal:4',
        'range_from' => 'decimal:4',
        'range_to' => 'decimal:4',
        'meta_value_date' => 'date',
        'sort_order' => 'integer',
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
        return $query->where('category_id', $categoryId);
    }

    /**
     * Установить значение в зависимости от типа атрибута
     * Аналог WooCommerce update_post_meta()
     */
    public function setValue($value, string $type = 'text', ?string $unit = null): void
    {
        $this->unit = $unit;

        // Автоматическая типизация значений
        switch ($type) {
            case 'number':
            case 'decimal':
                if (is_numeric($value)) {
                    $this->meta_value = (string) $value;
                    $this->meta_value_num = (float) $value;
                }
                break;

            case 'date':
                $this->meta_value = (string) $value;
                $this->meta_value_date = $value;
                break;

            case 'range':
                if (is_array($value) && isset($value['from'], $value['to'])) {
                    $this->range_from = (float) $value['from'];
                    $this->range_to = (float) $value['to'];
                    $this->meta_value = $value['from'] . ' - ' . $value['to'];
                    
                    // Для числовых диапазонов также заполняем числовое поле средним значением
                    $this->meta_value_num = ($this->range_from + $this->range_to) / 2;
                }
                break;

            case 'boolean':
                $this->meta_value = $value ? 'Да' : 'Нет';
                $this->meta_value_num = $value ? 1 : 0;
                break;

            default:
                $this->meta_value = (string) $value;
                break;
        }

        $this->save();

        // Асинхронно обновляем кэш фильтров для категории
        UpdateCategoryFiltersJob::dispatch($this->category_id);
    }

    /**
     * Получить отформатированное значение для отображения
     * Аналог WooCommerce get_formatted_meta()
     */
    public function getDisplayValue(): string
    {
        if ($this->range_from !== null && $this->range_to !== null) {
            $unit = $this->unit ? ' ' . $this->unit : '';
            $from = rtrim(rtrim(number_format($this->range_from, 4), '0'), '.');
            $to = rtrim(rtrim(number_format($this->range_to, 4), '0'), '.');
            return $from . ' - ' . $to . $unit;
        }

        if ($this->meta_value_num !== null && $this->unit) {
            $value = rtrim(rtrim(number_format($this->meta_value_num, 4), '0'), '.');
            return $value . ' ' . $this->unit;
        }

        return $this->meta_value ?? '';
    }

    /**
     * Получить сырое значение для фильтрации
     */
    public function getRawValue()
    {
        if ($this->range_from !== null && $this->range_to !== null) {
            return [
                'from' => $this->range_from,
                'to' => $this->range_to,
            ];
        }

        return $this->meta_value_num ?? $this->meta_value;
    }

    /**
     * Проверить, попадает ли значение в указанный диапазон
     */
    public function isInRange($min, $max): bool
    {
        if ($this->meta_value_num !== null) {
            return $this->meta_value_num >= $min && $this->meta_value_num <= $max;
        }

        if ($this->range_from !== null && $this->range_to !== null) {
            return !($this->range_to < $min || $this->range_from > $max);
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
            UpdateCategoryFiltersJob::dispatch($model->category_id);
        });

        static::deleted(function ($model) {
            UpdateCategoryFiltersJob::dispatch($model->category_id);
        });
    }
}