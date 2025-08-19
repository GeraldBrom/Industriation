# Матричная система атрибутов

## 🎯 Концепция

Матричная система позволяет каждой из 1100+ категорий иметь уникальный набор групп атрибутов и атрибутов. Это обеспечивает гибкость в описании разнообразного промышленного оборудования.

## 📋 Структура матрицы

### JSON схема матрицы категории

```json
{
  "groups": {
    "Шапка": {
      "sort_order": 0,
      "is_filterable": false,
      "description": "Группа дубликатов для верхней части описания товара",
      "attributes": {
        "Родина бренда": {
          "type": "select",
          "required": false,
          "filterable": false,
          "display_in_header": true
        },
        "Группа": {
          "type": "text", 
          "required": false,
          "filterable": false,
          "display_in_header": true
        }
      }
    },
    "Основные характеристики": {
      "sort_order": 1,
      "is_filterable": true,
      "attributes": {
        "Производитель": {
          "type": "select",
          "required": true,
          "filterable": true,
          "searchable": true,
          "options_source": "manufacturers"
        },
        "Серия": {
          "type": "select",
          "required": false,
          "filterable": true,
          "depends_on": "Производитель"
        },
        "Рабочая температура": {
          "type": "range",
          "required": false,
          "filterable": true,
          "unit": "°C",
          "validation": {
            "min": -50,
            "max": 200
          }
        }
      }
    },
    "Технические характеристики": {
      "sort_order": 2,
      "is_filterable": true,
      "attributes": {
        "Рабочее давление": {
          "type": "number",
          "required": true,
          "filterable": true,
          "unit": "бар",
          "validation": {
            "min": 0,
            "max": 1000
          }
        },
        "Степень фильтрации": {
          "type": "number",
          "required": false,
          "filterable": true,
          "unit": "мкм"
        }
      }
    },
    "Монтажные характеристики": {
      "sort_order": 3,
      "is_filterable": true,
      "attributes": {
        "Тип крепления": {
          "type": "select",
          "required": false,
          "filterable": true,
          "options": [
            "Линейный монтаж",
            "Настенный монтаж", 
            "На панель"
          ]
        }
      }
    }
  },
  "filter_priority": [
    "Производитель",
    "Серия", 
    "Рабочее давление",
    "Рабочая температура"
  ]
}
```

## 🏗️ Типы атрибутов

### 1. Текстовые атрибуты
```json
{
  "type": "text",
  "validation": {
    "max_length": 255
  }
}
```

### 2. Числовые атрибуты
```json
{
  "type": "number",
  "unit": "мм",
  "validation": {
    "min": 0,
    "max": 1000
  }
}
```

### 3. Диапазоны
```json
{
  "type": "range", 
  "unit": "°C",
  "validation": {
    "min": -50,
    "max": 200
  }
}
```

### 4. Списки выбора
```json
{
  "type": "select",
  "options": ["Вариант 1", "Вариант 2"],
  "options_source": "manufacturers"
}
```

### 5. Множественный выбор
```json
{
  "type": "multiselect",
  "options": ["Опция 1", "Опция 2", "Опция 3"]
}
```

### 6. Логические значения
```json
{
  "type": "boolean",
  "default": false
}
```

### 7. Даты
```json
{
  "type": "date",
  "format": "Y-m-d"
}
```

## 🎨 Группы атрибутов

### Специальная группа "Шапка"
- **Назначение**: Отображение в верхней части карточки товара рядом с изображением
- **Фильтрация**: НЕ участвует в фильтрах
- **Содержимое**: Дубликаты основных характеристик для быстрого обзора

### Фильтруемые группы
- **Основные характеристики** - ключевые параметры товара
- **Технические характеристики** - детальные технические параметры
- **Монтажные характеристики** - параметры установки и крепления
- **Материал** - характеристики материалов изготовления
- **Условия эксплуатации** - рабочие условия
- **Массо-габаритные характеристики** - размеры и вес

## 🔧 Реализация в коде

### Модель Category

```php
class Category extends Model
{
    protected $casts = [
        'attribute_matrix' => 'array',
    ];

    /**
     * Получить матрицу атрибутов категории
     */
    public function getAttributeMatrix(): array
    {
        return $this->attribute_matrix ?? [];
    }

    /**
     * Получить только фильтруемые атрибуты
     */
    public function getFilterableAttributes(): array
    {
        $groups = $this->getAttributeGroups();
        $filterableAttributes = [];

        foreach ($groups as $groupName => $group) {
            if ($this->isFilterableGroup($groupName)) {
                foreach ($group['attributes'] as $attrName => $config) {
                    if ($config['filterable'] ?? false) {
                        $filterableAttributes[$attrName] = $config;
                    }
                }
            }
        }

        return $filterableAttributes;
    }

    /**
     * Проверить, является ли группа фильтруемой
     */
    public function isFilterableGroup(string $groupName): bool
    {
        return $groupName !== 'Шапка';
    }
}
```

### Пример работы с товаром

```php
class Product extends Model
{
    /**
     * Получить атрибуты товара в формате матрицы
     */
    public function getMatrixAttributes(): array
    {
        $category = $this->category;
        $matrix = $category->getAttributeMatrix();
        
        $values = $this->attributeValuesOptimized()
            ->with('attribute')
            ->get()
            ->keyBy('attribute.name');
        
        $result = [];
        foreach ($matrix['groups'] as $groupName => $group) {
            $groupData = [
                'name' => $groupName,
                'is_filterable' => $category->isFilterableGroup($groupName),
                'attributes' => []
            ];
            
            foreach ($group['attributes'] as $attrName => $config) {
                $value = $values->get($attrName);
                $groupData['attributes'][] = [
                    'name' => $attrName,
                    'value' => $value?->getDisplayValue() ?? '',
                    'unit' => $value?->unit ?? $config['unit'] ?? '',
                    'is_filterable' => $config['filterable'] ?? false
                ];
            }
            
            $result[$groupName] = $groupData;
        }
        
        return $result;
    }
}
```

## 📊 Примеры реальных данных

### Фильтр пневматический Festo LF-D-MAXI

```json
{
  "groups": {
    "Шапка": {
      "attributes": {
        "Родина бренда": {
          "value": "Германия"
        },
        "Группа": {
          "value": "Фильтры пневматические"
        }
      }
    },
    "Основные характеристики": {
      "attributes": {
        "Производитель": {
          "value": "Festo"
        },
        "Серия": {
          "value": "LF"
        },
        "Рабочая температура": {
          "value": "от -10 до 60",
          "from": -10,
          "to": 60,
          "unit": "°C"
        }
      }
    },
    "Технические характеристики": {
      "attributes": {
        "Рабочее давление": {
          "value": "16",
          "numeric_value": 16,
          "unit": "бар"
        },
        "Степень фильтрации": {
          "value": "40",
          "numeric_value": 40,
          "unit": "мкм"
        }
      }
    }
  }
}
```

## 🚀 Управление матрицами

### Создание матрицы для новой категории

```php
$category = Category::find(123);

$matrix = [
    'groups' => [
        'Основные характеристики' => [
            'sort_order' => 1,
            'attributes' => [
                'Производитель' => [
                    'type' => 'select',
                    'required' => true,
                    'filterable' => true,
                    'options_source' => 'manufacturers'
                ]
            ]
        ]
    ],
    'filter_priority' => ['Производитель']
];

$category->setAttributeMatrix($matrix);
```

### Добавление атрибута в существующую матрицу

```php
$category->addAttributeToGroup(
    'Технические характеристики',
    'Новый параметр',
    [
        'type' => 'number',
        'unit' => 'мм',
        'filterable' => true
    ]
);
```

## 📈 Статистика и аналитика

### Популярность атрибутов
```php
// Получение статистики использования атрибутов
$stats = DB::table('product_attribute_values_optimized')
    ->select('attribute_id', DB::raw('COUNT(*) as usage_count'))
    ->groupBy('attribute_id')
    ->orderBy('usage_count', 'desc')
    ->get();
```

### Эффективность фильтров
```php
// Анализ эффективности фильтров по категориям
$filterEfficiency = DB::table('category_filters_cache')
    ->select('category_id', 'attribute_id', 'products_count')
    ->where('products_count', '>', 10) // только эффективные фильтры
    ->get();
```

## 🔄 Миграция данных

### Перенос атрибутов в оптимизированную таблицу

```php
class MigrateAttributesToOptimized extends Command
{
    public function handle()
    {
        Product::chunk(1000, function ($products) {
            foreach ($products as $product) {
                $this->migrateProductAttributes($product);
            }
        });
    }

    private function migrateProductAttributes(Product $product)
    {
        $oldValues = $product->attributeValues()->with('attribute')->get();
        
        foreach ($oldValues as $oldValue) {
            ProductAttributeValueOptimized::create([
                'product_id' => $product->id,
                'attribute_id' => $oldValue->attribute_id,
                'category_id' => $product->category_id,
                'meta_value' => $oldValue->value_from ?: $oldValue->value_to,
                'meta_value_num' => $this->extractNumericValue($oldValue),
                'range_from' => $oldValue->value_from,
                'range_to' => $oldValue->value_to,
            ]);
        }
    }
}
