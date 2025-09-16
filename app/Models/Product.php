<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'ind_product_id',
        'name',
        'name_split',
        'sku',
        'sku_org',
        'upc',
        'price',
        'slug',
        'vat_rate',
        'main_image',
        'quantity',
        'quantity_remote',
        'quantity_days',
        'status',
        'is_featured',
        'views_count',
        'sales_count',
        'sort_order',
        'manufacturer_id',
        'series_id',
        'is_active',
    ];

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'status' => 'boolean',
        'price' => 'decimal:4',
        'vat_rate' => 'decimal:4',
        'name_split' => 'array',
    ];

    /**
     * Категории товара (многие-ко-многим)
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'product_categories')
            ->withPivot(['external_category_id', 'is_primary', 'sort_order'])
            ->withTimestamps()
            ->orderBy('product_categories.sort_order');
    }

    /**
     * Основная категория товара
     */
    public function primaryCategory(): BelongsToMany
    {
        return $this->categories()->wherePivot('is_primary', true);
    }

    /**
     * Связи с категориями через pivot таблицу
     */
    public function productCategories(): HasMany
    {
        return $this->hasMany(ProductCategory::class);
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
     * Описание товара
     */
    public function description(): HasOne
    {
        return $this->hasOne(ProductDescription::class);
    }

    /**
     * Файлы товара (документы)
     */
    public function files(): HasMany
    {
        return $this->hasMany(ProductFile::class);
    }

    /**
     * Изображения товара
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    /**
     * Аналоги товара
     */
    public function analogs(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_analogs', 'product_id', 'analog_id');
    }

    /**
     * Товары, для которых этот товар является аналогом
     */
    public function analogFor(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_analogs', 'analog_id', 'product_id');
    }

    /**
     * Отношение к связям продуктов с аксессуарами
     */
    public function productAccessories(): HasMany
    {
        return $this->hasMany(ProductAccessory::class, 'product_id');
    }

    /**
     * Получить все аксессуары, которые связаны с этим продуктом
     */
    public function accessories(): HasMany
    {
        return $this->hasMany(ProductAccessory::class, 'product_id');
    }

    /**
     * Получить сопутствующие товары, сгруппированные по группам аксессуаров
     * Поиск по ind_product_id, но возврат с products.id
     */
    public function getAccessoriesGroupedAttribute()
    {
        // Получаем все записи ProductAccessory для данного товара по ind_product_id
        $productAccessories = ProductAccessory::where('product_id', $this->ind_product_id)
            ->with('accessory')
            ->get();

        if ($productAccessories->isEmpty()) {
            return [];
        }

        $grouped = [];

        foreach ($productAccessories as $productAccessory) {
            $accessoryId = $productAccessory->accessory_id;
            $accessoryName = $productAccessory->accessory->name ?? 'Без названия';
            
            // Получаем массив ID товаров из JSON поля products
            $productIds = $productAccessory->products ?? [];
            
            if (empty($productIds)) {
                continue;
            }

            // Находим товары по ind_product_id и получаем их с products.id
            $products = Product::whereIn('ind_product_id', $productIds)
                ->active()
                ->with('manufacturer')
                ->get();

            if ($products->isNotEmpty()) {
                if (!isset($grouped[$accessoryId])) {
                    $grouped[$accessoryId] = [
                        'id' => $accessoryId,
                        'name' => $accessoryName,
                        'count' => 0,
                        'products' => []
                    ];
                }

                // Добавляем товары к существующим
                $allProducts = array_merge($grouped[$accessoryId]['products'], $products->toArray());
                
                // Устанавливаем общий count (все товары)
                $grouped[$accessoryId]['count'] = count($allProducts);
                
                // Ограничиваем products до максимум 9 товаров
                $grouped[$accessoryId]['products'] = array_slice($allProducts, 0, 9);
            }
        }

        return array_values($grouped);
    }

    /**
     * Scope для активных товаров
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('products.is_active', true);
    }

    /**
     * Scope для рекомендуемых товаров
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('products.is_featured', true);
    }

    /**
     * Scope для поиска товаров
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        // SQLite в тестах не поддерживает fulltext по умолчанию
        return $query->where(function (Builder $q) use ($search) {
            $q->where('products.sku', 'like', "%{$search}%")
                ->orWhere('products.sku_org', 'like', "%{$search}%");
        });
    }

    /**
     * Scope для фильтрации по категории
     */
    public function scopeByCategory(Builder $query, int $categoryId): Builder
    {
        return $query->whereHas('categories', function (Builder $q) use ($categoryId) {
            $q->where('categories.id', $categoryId);
        });
    }

    /**
     * Scope для фильтрации по external_category_id
     */
    public function scopeByExternalCategory(Builder $query, int $externalCategoryId): Builder
    {
        return $query->whereHas('productCategories', function (Builder $q) use ($externalCategoryId) {
            $q->where('external_category_id', $externalCategoryId);
        });
    }

    /**
     * Scope для фильтрации по производителю
     */
    public function scopeByManufacturer(Builder $query, int $manufacturerId): Builder
    {
        return $query->where('products.manufacturer_id', $manufacturerId);
    }

    /**
     * Scope для фильтрации по цене
     */
    public function scopeByPriceRange(Builder $query, float $minPrice, float $maxPrice): Builder
    {
        return $query->whereBetween('products.price', [$minPrice, $maxPrice]);
    }

    /**
     * Scope для товаров в наличии
     */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('products.quantity', '>', 0);
    }

    /**
     * Scope для сортировки
     */
    public function scopeSortBy(Builder $query, string $sortBy): Builder
    {
        return match ($sortBy) {
            'sku' => $query->orderBy('products.sku'),
            'name' => $query->orderBy('products.name'),
            'price' => $query->orderBy('products.price'),
            'price_desc' => $query->orderBy('products.price', 'desc'),
            'created_at' => $query->orderBy('products.created_at'),
            'created_at_desc' => $query->orderBy('products.created_at', 'desc'),
            default => $query->orderBy('products.sort_order')->orderBy('products.id')
        };
    }

    // Геттеры для совместимости с тестами
    public function getStockQuantityAttribute()
    {
        return $this->quantity;
    }

    public function getSalePriceAttribute()
    {
        return null; // В текущей миграции нет поля sale_price
    }

    public function getProductDescriptionAttribute()
    {
        $description = $this->description?->description;
        
        // Декодируем HTML-сущности, если они есть
        if ($description && strpos($description, '&lt;') !== false) {
            $description = html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        
        return $description;
    }

    public function getSlugAttribute()
    {
        // Возвращаем поле slug, если оно заполнено, иначе используем sku как fallback
        return $this->attributes['slug'] ?? $this->sku;
    }

    public function getNameAttribute()
    {
        return $this->attributes['name'] ?? $this->sku; // Используем поле name или SKU как fallback
    }

    public function getRatingAttribute()
    {
        return 0.0; // В текущей миграции нет поля rating
    }

    public function getReviewsCountAttribute()
    {
        return 0; // В текущей миграции нет поля reviews_count
    }

    public function getImagesAttribute()
    {
        return $this->main_image ? [$this->main_image] : [];
    }

    public function getAttributesAttribute()
    {
        return [];
    }

    public function getSpecificationsAttribute()
    {
        return [];
    }

    /**
     * Получить основную категорию в нужном формате (полная иерархия от корня)
     */
    public function getCategoryAttribute()
    {
     
        $primaryCategory = $this->primaryCategory()->first();
        
        if (!$primaryCategory) {
            return null;
        }

        // Построим путь от продукта до корня
        $categoryPath = $this->buildCategoryPath($primaryCategory);
        
        if (empty($categoryPath)) {
            return null;
        }
        
        // Корневая категория - первая в пути (после reverse)
        $rootCategory = $categoryPath[0];
        
        // Загрузим полную иерархию от корня
        $rootWithChildren = Category::where('id', $rootCategory['id'])
            ->with('children.children.children.children.children')
            ->first();

        // Построим дерево, выделив активный путь к продукту
        $result = $this->formatCategoryWithActivePath($rootWithChildren, $categoryPath);
        
        return $result;
    }

    /**
     * Построить путь от категории продукта до корня
     */
    private function buildCategoryPath($category)
    {
        $path = [];
        $current = $category;
        
        while ($current) {
            $path[] = [
                'id' => $current->id,
                'name' => $current->name,
                'slug' => $current->slug,
                'parent_id' => $current->parent_id,
                'is_active' => $current->status ?? true
            ];
            
            if ($current->parent_id) {
                $current = Category::find($current->parent_id);
            } else {
                break;
            }
        }
        
        // Переворачиваем массив, чтобы корень был первым
        return array_reverse($path);
    }

    /**
     * Форматирует категорию с детьми, показывая только путь к продукту
     */
    private function formatCategoryWithActivePath($category, $categoryPath)
    {
        if (!$category) {
            return null;
        }

        $formatted = [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'parent_id' => $category->parent_id,
            'is_active' => $category->status ?? true,
        ];

        // Если у категории есть дети, добавляем только те, которые в пути к продукту
        if ($category->children && $category->children->count() > 0) {
            $children = [];
            
            foreach ($category->children as $child) {
                // Проверяем, находится ли этот ребенок в пути к продукту
                $isInPath = collect($categoryPath)->contains('id', $child->id);
                
                if ($isInPath) {
                    // Если ребенок в пути к продукту, рекурсивно обрабатываем его
                    $children[] = $this->formatCategoryWithActivePath($child, $categoryPath);
                }
                // Если не в пути - НЕ добавляем его вообще
            }
            
            // Добавляем children только если есть дети в пути
            if (!empty($children)) {
                $formatted['children'] = $children;
            }
        }

        return $formatted;
    }



    /**
     * Получить группы атрибутов в нужном формате
     */
    public function getAttributeGroupsAttribute()
    {
        // Получаем все значения атрибутов для этого продукта
        $attributeValues = $this->attributeValues()
            ->with(['attribute.attributeGroup'])
            ->get();

        $groupsByName = [];

        if ($attributeValues->isNotEmpty()) {
            foreach ($attributeValues as $value) {
                // Проверяем, что есть атрибут и группа
                if (!$value->attribute || !$value->attribute->attributeGroup) {
                    continue;
                }

                $attribute = $value->attribute;
                $group = $attribute->attributeGroup;
                
                $groupName = $group->name;

                // Группируем по имени группы, а не по ID, чтобы объединить дубли
                if (!isset($groupsByName[$groupName])) {
                    $groupsByName[$groupName] = [
                        'id' => $group->id, // Берем ID первой встреченной группы с таким именем
                        'name' => $groupName,
                        'attributes' => []
                    ];
                }

                // Формируем значение (value_from и value_to)
                $displayValue = '';
                if ($value->value_from && $value->value_to) {
                    $displayValue = $value->value_from . ' - ' . $value->value_to;
                } elseif ($value->value_from) {
                    $displayValue = $value->value_from;
                } elseif ($value->value_to) {
                    $displayValue = $value->value_to;
                }

                // Проверяем, есть ли уже этот атрибут в группе (по имени атрибута)
                $attributeExists = false;
                foreach ($groupsByName[$groupName]['attributes'] as &$existingAttribute) {
                    if ($existingAttribute['name'] === $attribute->name) {
                        // Добавляем значение к существующему атрибуту, если его еще нет
                        if (!in_array($displayValue, $existingAttribute['values'])) {
                            $existingAttribute['values'][] = $displayValue;
                        }
                        $attributeExists = true;
                        break;
                    }
                }

                // Если атрибута ещё нет, создаем новый
                if (!$attributeExists) {
                    $groupsByName[$groupName]['attributes'][] = [
                        'id' => $attribute->id,
                        'name' => $attribute->name,
                        'values' => [$displayValue]
                    ];
                }
            }
        }

        $groups = [];

        // Добавляем специальную группу "Шапка атрибутов" в начало
        $headerGroup = $this->getHeaderAttributesGroup();
        if (!empty($headerGroup['attributes'])) {
            // Проверяем, есть ли уже группа с именем "Шапка"
            if (isset($groupsByName['Шапка'])) {
                // Добавляем атрибуты из headerGroup в существующую группу "Шапка"
                $groupsByName['Шапка']['attributes'] = array_merge(
                    $headerGroup['attributes'],
                    $groupsByName['Шапка']['attributes']
                );
            } else {
                // Если нет группы "Шапка", добавляем нашу специальную группу в начало
                $groups[] = $headerGroup;
            }
        }

        // Добавляем обычные группы
        $groups = array_merge($groups, array_values($groupsByName));

        return $groups;
    }

    /**
     * Получить специальную группу "Шапка атрибутов"
     */
    private function getHeaderAttributesGroup(): array
    {
        $attributes = [];

        // 1. Родина бренда (страна производителя)
        if ($this->manufacturer && $this->manufacturer->country) {
            $attributes[] = [
                'id' => 'country',
                'name' => 'Родина бренда',
                'values' => [$this->manufacturer->country->name]
            ];
        }

        // 2. Производитель
        if ($this->manufacturer) {
            $attributes[] = [
                'id' => 'manufacturer',
                'name' => 'Производитель',
                'values' => [$this->manufacturer->name]
            ];
        }

        // 3. Серия
        if ($this->series) {
            $attributes[] = [
                'id' => 'series',
                'name' => 'Серия',
                'values' => [$this->series->name]
            ];
        }

        // 4. Артикул производителя (из атрибутов продукта)
        $manufacturerSku = $this->attributeValues()
            ->where('attribute_id', 69001)
            ->first();
        
        if ($manufacturerSku && ($manufacturerSku->value_from || $manufacturerSku->value_to)) {
            $skuValue = $manufacturerSku->value_from ?: $manufacturerSku->value_to;
            $attributes[] = [
                'id' => 'manufacturer_sku',
                'name' => 'Артикул производителя',
                'values' => [$skuValue]
            ];
        }

        // 5. Категория оборудования (из атрибутов продукта)
        $equipmentCategory = $this->attributeValues()
            ->where('attribute_id', 69002)
            ->first();
        
        if ($equipmentCategory && ($equipmentCategory->value_from || $equipmentCategory->value_to)) {
            $categoryValue = $equipmentCategory->value_from ?: $equipmentCategory->value_to;
            $attributes[] = [
                'id' => 'equipment_category',
                'name' => 'Категория оборудования',
                'values' => [$categoryValue]
            ];
        }

        return [
            'id' => 'group',
            'name' => 'Шапка',
            'attributes' => $attributes
        ];
    }

    /**
     * Получить производителя в нужном формате
     */
    public function getManufacturerDataAttribute()
    {
        if (!$this->manufacturer) {
            return null;
        }

        return [
            'id' => $this->manufacturer->id,
            'name' => $this->manufacturer->name,
            'slug' => $this->manufacturer->slug,
            'image' => $this->manufacturer->image
        ];
    }

    /**
     * Получить серию в нужном формате
     */
    public function getSeriesDataAttribute()
    {
        if (!$this->series) {
            return null;
        }

        return [
            'id' => $this->series->id,
            'name' => $this->series->name,
            'slug' => $this->series->slug,
            'description' => $this->series->description
        ];
    }

    /**
     * Получить изображения в нужном формате
     */
    public function getProductImagesAttribute()
    {
        return $this->images()->get()->map(function ($image) {
            return [
                'id' => $image->id,
                'url' => $image->image,
                'alt' => $this->name,
                'is_primary' => $image->sort_order === 0
            ];
        })->toArray();
    }

    /**
     * URL алиасы товара
     */
    public function urlAliases(): HasMany
    {
        return $this->hasMany(UrlAlias::class);
    }

    /**
     * Получить аналоги в нужном формате
     */
    public function getAnalogProductAttribute()
    {
        $analog = $this->analogs()->with('manufacturer')->first();
        
        if (!$analog) {
            return null;
        }

        return [
            'id' => $analog->id,
            'name' => $analog->name,
            'sku' => $analog->sku,
            'slug' => $analog->slug,
            'price' => $analog->price,
            'image' => $analog->main_image,
            'manufacturer_id' => $analog->manufacturer_id ? [
                'id' => $analog->manufacturer->id,
                'name' => $analog->manufacturer->name,
                'slug' => $analog->manufacturer->slug,
                'image' => $analog->manufacturer->image
            ] : null
        ];
    }

    /**
     * Получить метрику количества
     */
    public function getQuantityMetricAttribute()
    {
        return 'шт'; // По умолчанию штуки, можно добавить связь с таблицей метрик
    }

    /**
     * Получить активность товара
     */
    public function getIsActiveAttribute()
    {
        return $this->status ?? true;
    }

    /**
     * Получить документы товара в нужном формате
     */
    public function getDocumentsAttribute()
    {
        return $this->files()->get()->map(function ($file) {
            return [
                'id' => $file->id,
                'name' => $file->name,
                'file' => $file->file
            ];
        })->toArray();
    }

    /**
     * Получить URL изображения товара
     */
    public function getImageUrl(): ?string
    {
        return $this->main_image;
    }

    /**
     * Получить снимок атрибутов товара для заказа
     */
    public function getAttributesSnapshot(): array
    {
        if (!$this->relationLoaded('attributeValues')) {
            return [];
        }
        
        return $this->attributeValues->map(function ($attributeValue) {
            return [
                'attribute_id' => $attributeValue->attribute_id,
                'attribute_name' => $attributeValue->attribute->name ?? null,
                'value' => $attributeValue->value,
                'unit' => $attributeValue->unit ?? null,
            ];
        })->toArray();
    }


}
