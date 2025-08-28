<?php

namespace App\Models;

use App\Infrastructure\Queue\Jobs\UpdateCategoryFiltersJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductAttributeValue extends Model
{
    use HasFactory;

    protected $table = 'product_attribute_values';

    protected $fillable = [
        'product_id',
        'attribute_id',
        'value_from',
        'value_to',
        'value',
        'value_from_id',
        'value_to_id',
        'unit',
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
                    $this->value = (string) $value['from'];
                    $this->value_to = (string) $value['to'];
                }
                break;

            default:
                $this->value = (string) $value;
                break;
        }

        $this->save();

        // Асинхронно обновляем кэш фильтров для всех категорий товара
        if ($this->product) {
            $categoryIds = $this->product->categories()->pluck('categories.id');
            foreach ($categoryIds as $categoryId) {
                UpdateCategoryFiltersJob::dispatch($categoryId);
            }
        }
    }

    /**
     * Получить отформатированное значение для отображения
     * Аналог WooCommerce get_formatted_meta()
     */
    public function getDisplayValue(): string
    {
        $unit = $this->unit ? ' '.$this->unit : '';
        
        if ($this->value_from !== null && $this->value_to !== null) {
            return $this->value_from.' - '.$this->value_to.$unit;
        }

        return ($this->value_from ?? '').$unit;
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

            return ! ($to < $min || $from > $max);
        }

        if (is_numeric($this->value_from)) {
            $val = (float) $this->value_from;

            return $val >= $min && $val <= $max;
        }

        return false;
    }

    /**
     * Массовое сохранение значений атрибутов для продукта
     */
    public static function saveProductAttributes(int $productId, array $attributesData): int
    {
        $saved = 0;

        // Удаляем все существующие значения для продукта
        static::where('product_id', $productId)->delete();

        $valuesToInsert = [];
        $now = now();

        foreach ($attributesData as $attributeData) {
            if (! isset($attributeData['attribute_id']) || ! isset($attributeData['value'])) {
                continue;
            }

            $value = $attributeData['value'];
            if ($value === null || $value === '') {
                continue;
            }

            $valueData = [
                'product_id' => $productId,
                'attribute_id' => $attributeData['attribute_id'],
                'created_at' => $now,
                'updated_at' => $now,
            ];

            // Обрабатываем значение в зависимости от типа
            if (isset($attributeData['is_range']) && $attributeData['is_range'] && is_array($value) && isset($value['from'], $value['to'])) {
                $valueData['value'] = (string) $value['from'];
                $valueData['value_to'] = (string) $value['to'];
            } elseif (is_array($value)) {
                $valueData['value'] = json_encode($value);
            } else {
                $valueData['value'] = (string) $value;
            }

            $valuesToInsert[] = $valueData;
        }

        if (! empty($valuesToInsert)) {
            static::insert($valuesToInsert);
            $saved = count($valuesToInsert);
        }

        return $saved;
    }

    /**
     * Получить все значения атрибутов для продукта
     */
    public static function getProductAttributes(int $productId, bool $withAttributeInfo = false): \Illuminate\Database\Eloquent\Collection
    {
        $query = static::where('product_id', $productId);

        if ($withAttributeInfo) {
            $query->with(['attribute:id,name,type,is_range']);
        }

        return $query->get();
    }

    /**
     * Очистка значений атрибутов для продукта
     */
    public static function clearProductAttributes(int $productId): int
    {
        return static::where('product_id', $productId)->delete();
    }

    /**
     * Проверить существование значения атрибута
     */
    public static function attributeValueExists(int $productId, int $attributeId): bool
    {
        return static::where('product_id', $productId)
            ->where('attribute_id', $attributeId)
            ->exists();
    }

    /**
     * Получить значение конкретного атрибута продукта
     */
    public static function getProductAttributeValue(int $productId, int $attributeId): ?self
    {
        return static::where('product_id', $productId)
            ->where('attribute_id', $attributeId)
            ->first();
    }

    /**
     * Подсчет количества значений атрибутов для продукта
     */
    public static function countProductAttributes(int $productId): int
    {
        return static::where('product_id', $productId)->count();
    }

    /**
     * Event hooks
     * ВРЕМЕННО ОТКЛЮЧЕНЫ для устранения зацикливания
     */
    protected static function booted()
    {
        // ВРЕМЕННО ОТКЛЮЧЕНО - вызывает зацикливание в очередях
        // При создании/обновлении значения атрибута - обновляем кэш фильтров
        /*
        static::saved(function ($model) {
            if ($model->product) {
                // Обновляем кэш для всех категорий товара
                $categoryIds = $model->product->categories()->pluck('categories.id');
                foreach ($categoryIds as $categoryId) {
                    UpdateCategoryFiltersJob::dispatch($categoryId);
                }
            }
        });

        static::deleted(function ($model) {
            if ($model->product) {
                // Обновляем кэш для всех категорий товара
                $categoryIds = $model->product->categories()->pluck('categories.id');
                foreach ($categoryIds as $categoryId) {
                    UpdateCategoryFiltersJob::dispatch($categoryId);
                }
            }
        });
        */
    }
}
