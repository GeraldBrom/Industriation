<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attribute extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_filterable' => 'boolean',
        'is_searchable' => 'boolean',
        'is_comparable' => 'boolean',
        'is_range' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'values_count' => 'integer',
        'validation_rules' => 'array',
        'options' => 'array',
        'ai_score' => 'decimal:2',
        'is_custom' => 'boolean',
    ];

    /**
     * Типы атрибутов
     */
    public const TYPE_TEXT = 'text';
    public const TYPE_NUMBER = 'number';
    public const TYPE_DECIMAL = 'decimal';
    public const TYPE_BOOLEAN = 'boolean';
    public const TYPE_SELECT = 'select';
    public const TYPE_MULTISELECT = 'multiselect';
    public const TYPE_DATE = 'date';
    public const TYPE_TEXTAREA = 'textarea';
    public const TYPE_FILE = 'file';

    /**
     * Типы полей ввода
     */
    public const INPUT_TEXT = 'text';
    public const INPUT_NUMBER = 'number';
    public const INPUT_SELECT = 'select';
    public const INPUT_CHECKBOX = 'checkbox';
    public const INPUT_RADIO = 'radio';
    public const INPUT_TEXTAREA = 'textarea';
    public const INPUT_FILE = 'file';
    public const INPUT_DATE = 'date';
    public const INPUT_RANGE = 'range';

    /**
     * Группа атрибутов
     */
    public function attributeGroup(): BelongsTo
    {
        return $this->belongsTo(AttributeGroup::class);
    }

    /**
     * Значения атрибута
     */
    public function values(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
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
        return $this->is_range && in_array($this->type, [self::TYPE_NUMBER, self::TYPE_DECIMAL]);
    }

    /**
     * Получить все возможные типы атрибутов
     */
    public static function getTypes(): array
    {
        return [
            self::TYPE_TEXT => 'Текст',
            self::TYPE_NUMBER => 'Число',
            self::TYPE_DECIMAL => 'Десятичное число',
            self::TYPE_BOOLEAN => 'Логическое значение',
            self::TYPE_SELECT => 'Выбор из списка',
            self::TYPE_MULTISELECT => 'Множественный выбор',
            self::TYPE_DATE => 'Дата',
            self::TYPE_TEXTAREA => 'Многострочный текст',
            self::TYPE_FILE => 'Файл',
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
