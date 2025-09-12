<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductAttribute extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'group_id',
        'name',
        'display_name',
        'alias',
        'type',
        'unit',
        'options',
        'is_required',
        'is_filterable',
        'order_index',
        'priority',
        'annotations',
        'is_active',
        'description',
        'is_range',
        'value_class',
    ];

    protected $attributes = [
        'type' => self::TYPE_STRING,
        'is_required' => false,
        'is_filterable' => false,
        'is_active' => true,
        'is_range' => false,
        'order_index' => 0,
        'priority' => 1,
    ];

    // Типы атрибутов
    const TYPE_NUMBER = 'number';

    const TYPE_STRING = 'string';

    const TYPE_SELECT = 'select';

    const TYPE_MULTISELECT = 'multiselect';

    const TYPE_BOOLEAN = 'boolean';

    // Типы полей ввода
    const INPUT_TEXT = 'text';

    const INPUT_NUMBER = 'number';

    const INPUT_SELECT = 'select';

    const INPUT_CHECKBOX = 'checkbox';

    const INPUT_RADIO = 'radio';

    const INPUT_TEXTAREA = 'textarea';

    const INPUT_FILE = 'file';

    const INPUT_DATE = 'date';

    const INPUT_RANGE = 'range';

    protected $casts = [
        'options' => 'array',
        'annotations' => 'array',
        'is_required' => 'boolean',
        'is_filterable' => 'boolean',
        'is_active' => 'boolean',
        'is_range' => 'boolean',
    ];

    /**
     * Группа атрибутов
     */
    public function attributeGroup(): BelongsTo
    {
        return $this->belongsTo(ProductAttributeGroup::class, 'group_id');
    }

    /**
     * Группа атрибутов (алиас для удобства)
     */
    public function group(): BelongsTo
    {
        return $this->attributeGroup();
    }

    /**
     * Значения атрибута
     */
    public function values(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class, 'attribute_id');
    }

    /**
     * Scope для активных атрибутов
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope для обязательных атрибутов
     */
    public function scopeRequired($query)
    {
        return $query->where('is_required', true);
    }

    /**
     * Scope для фильтруемых атрибутов
     */
    public function scopeFilterable($query)
    {
        return $query->where('is_filterable', true);
    }

    /**
     * Scope для атрибутов участвующих в поиске
     */
    public function scopeSearchable($query)
    {
        return $query->where('is_searchable', true);
    }

    /**
     * Scope для сравниваемых атрибутов
     */
    public function scopeComparable($query)
    {
        return $query->where('is_comparable', true);
    }

    /**
     * Scope для сортировки
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Scope для фильтрации по типу
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope для фильтрации по группе
     */
    public function scopeByGroup($query, $groupId)
    {
        return $query->where('attribute_group_id', $groupId);
    }

    /**
     * Проверить, поддерживает ли атрибут диапазоны
     */
    public function supportsRange(): bool
    {
        return $this->is_range && in_array($this->type, [self::TYPE_NUMBER]);
    }

    /**
     * Получить все возможные типы атрибутов
     */
    public static function getTypes(): array
    {
        return [
            self::TYPE_STRING => 'Строка',
            self::TYPE_NUMBER => 'Число',
            self::TYPE_BOOLEAN => 'Логическое значение',
            self::TYPE_SELECT => 'Выбор из списка',
            self::TYPE_MULTISELECT => 'Множественный выбор',
        ];
    }

    /**
     * Получить все возможные типы полей ввода
     */
    public static function getInputTypes(): array
    {
        return [
            self::INPUT_TEXT => 'Текстовое поле',
            self::INPUT_NUMBER => 'Числовое поле',
            self::INPUT_SELECT => 'Выпадающий список',
            self::INPUT_CHECKBOX => 'Флажок',
            self::INPUT_RADIO => 'Радиокнопка',
            self::INPUT_TEXTAREA => 'Текстовая область',
            self::INPUT_FILE => 'Загрузка файла',
            self::INPUT_DATE => 'Поле даты',
            self::INPUT_RANGE => 'Диапазон',
        ];
    }
}
