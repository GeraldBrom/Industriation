<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;

class ProductAttributeValue extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'value_number' => 'decimal:4',
        'value_boolean' => 'boolean',
        'value_date' => 'date',
        'value_json' => 'array',
        'number_from' => 'decimal:4',
        'number_to' => 'decimal:4',
        'sort_order' => 'integer',
        'is_verified' => 'boolean',
        'is_visible' => 'boolean',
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
        return $this->belongsTo(Attribute::class);
    }

    /**
     * Scope для видимых значений
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true);
    }

    /**
     * Scope для проверенных значений
     */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('is_verified', true);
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
     * Scope для сортировки
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Получить отформатированное значение для отображения
     */
    public function getDisplayValue(): string
    {
        $attribute = $this->attribute;
        
        if (!$attribute) {
            return '';
        }

        switch ($attribute->type) {
            case Attribute::TYPE_TEXT:
            case Attribute::TYPE_TEXTAREA:
                return $this->value_text ?? '';

            case Attribute::TYPE_NUMBER:
            case Attribute::TYPE_DECIMAL:
                if ($attribute->is_range && ($this->number_from !== null || $this->number_to !== null)) {
                    $from = $this->number_from ?? '';
                    $to = $this->number_to ?? '';
                    $unit = $this->unit ? ' ' . $this->unit : '';
                    
                    if ($from && $to) {
                        return $from . ' - ' . $to . $unit;
                    } elseif ($from) {
                        return 'от ' . $from . $unit;
                    } elseif ($to) {
                        return 'до ' . $to . $unit;
                    }
                }
                
                $value = $this->value_number;
                if ($value !== null) {
                    $unit = $this->unit ? ' ' . $this->unit : '';
                    return $value . $unit;
                }
                return '';

            case Attribute::TYPE_BOOLEAN:
                return $this->value_boolean ? 'Да' : 'Нет';

            case Attribute::TYPE_DATE:
                return $this->value_date ? $this->value_date->format('d.m.Y') : '';

            case Attribute::TYPE_SELECT:
            case Attribute::TYPE_MULTISELECT:
                // Если есть reference_id, нужно получить значение из справочника
                if ($this->reference_id && $this->reference_type) {
                    // TODO: Реализовать получение значения из справочника
                    return $this->value_text ?? '';
                }
                return $this->value_text ?? '';

            case Attribute::TYPE_FILE:
                if ($this->value_json && is_array($this->value_json)) {
                    $files = $this->value_json;
                    if (!empty($files)) {
                        return implode(', ', array_column($files, 'name'));
                    }
                }
                return $this->value_text ?? '';

            default:
                return $this->value_text ?? '';
        }
    }

    /**
     * Получить сырое значение для фильтрации и сравнения
     */
    public function getRawValue()
    {
        $attribute = $this->attribute;
        
        if (!$attribute) {
            return null;
        }

        switch ($attribute->type) {
            case Attribute::TYPE_TEXT:
            case Attribute::TYPE_TEXTAREA:
            case Attribute::TYPE_SELECT:
            case Attribute::TYPE_MULTISELECT:
                return $this->value_text;

            case Attribute::TYPE_NUMBER:
            case Attribute::TYPE_DECIMAL:
                if ($attribute->is_range) {
                    return [
                        'from' => $this->number_from,
                        'to' => $this->number_to,
                    ];
                }
                return $this->value_number;

            case Attribute::TYPE_BOOLEAN:
                return $this->value_boolean;

            case Attribute::TYPE_DATE:
                return $this->value_date;

            case Attribute::TYPE_FILE:
                return $this->value_json;

            default:
                return $this->value_text;
        }
    }

    /**
     * Установить значение в зависимости от типа атрибута
     */
    public function setValue($value, ?string $unit = null): void
    {
        $attribute = $this->attribute;
        
        if (!$attribute) {
            return;
        }

        // Очищаем все поля значений
        $this->fill([
            'value_text' => null,
            'value_number' => null,
            'value_boolean' => null,
            'value_date' => null,
            'value_json' => null,
            'value_from' => null,
            'value_to' => null,
            'number_from' => null,
            'number_to' => null,
            'unit' => $unit,
        ]);

        switch ($attribute->type) {
            case Attribute::TYPE_TEXT:
            case Attribute::TYPE_TEXTAREA:
                $this->value_text = (string) $value;
                break;

            case Attribute::TYPE_NUMBER:
            case Attribute::TYPE_DECIMAL:
                if ($attribute->is_range && is_array($value)) {
                    $this->number_from = $value['from'] ?? null;
                    $this->number_to = $value['to'] ?? null;
                    $this->value_from = (string) ($value['from'] ?? '');
                    $this->value_to = (string) ($value['to'] ?? '');
                } else {
                    $this->value_number = (float) $value;
                    $this->value_text = (string) $value;
                }
                break;

            case Attribute::TYPE_BOOLEAN:
                $this->value_boolean = (bool) $value;
                $this->value_text = $this->value_boolean ? 'Да' : 'Нет';
                break;

            case Attribute::TYPE_DATE:
                $this->value_date = $value;
                $this->value_text = $value ? (string) $value : '';
                break;

            case Attribute::TYPE_SELECT:
            case Attribute::TYPE_MULTISELECT:
                if (is_array($value)) {
                    $this->value_json = $value;
                    $this->value_text = implode(', ', $value);
                } else {
                    $this->value_text = (string) $value;
                }
                break;

            case Attribute::TYPE_FILE:
                if (is_array($value)) {
                    $this->value_json = $value;
                    $this->value_text = implode(', ', array_column($value, 'name'));
                } else {
                    $this->value_text = (string) $value;
                }
                break;

            default:
                $this->value_text = (string) $value;
                break;
        }
    }

    /**
     * Проверить, попадает ли значение в указанный диапазон
     */
    public function isInRange($min, $max): bool
    {
        $value = $this->value_number;
        
        if ($value === null) {
            return false;
        }

        if ($min !== null && $value < $min) {
            return false;
        }

        if ($max !== null && $value > $max) {
            return false;
        }

        return true;
    }

    /**
     * Проверить, содержит ли значение указанный текст
     */
    public function contains(string $search): bool
    {
        $displayValue = $this->getDisplayValue();
        return stripos($displayValue, $search) !== false;
    }
}
