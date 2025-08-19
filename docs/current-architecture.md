# Текущая архитектура системы

## 📊 Обзор

Система построена на базе **оптимизированной EAV архитектуры** с добавлением кэширования фильтров для обеспечения высокой производительности при работе с большими каталогами товаров.

## 🗄️ Структура базы данных

### Основные таблицы

#### `products` - Товары
```sql
- id (PK)
- sku (UNIQUE) - артикул товара
- sku_org - артикул поставщика  
- name - наименование
- category_id (FK) - категория товара
- manufacturer_id (FK) - производитель
- series_id (FK) - серия
- price - цена
- status - активность товара
- quantity - количество на складе
- main_image - главное изображение
```

**Особенности:**
- Индексы: `(category_id, status)`, `(category_id, manufacturer_id, status)`
- Поддержка soft deletes
- 410K записей (планируется рост до миллионов)

#### `categories` - Категории
```sql
- id (PK)
- name - название категории
- parent_id (FK) - родительская категория
- attribute_matrix (JSON) - матрица атрибутов
- status - активность
- sort_order - порядок сортировки
```

**Особенности:**
- Иерархическая структура (self-referencing)
- JSON поле для хранения матриц атрибутов
- 1100+ категорий

#### `product_attribute_values` - Значения атрибутов
```sql
- id (PK)
- product_id (FK) - товар
- attribute_id (FK) - атрибут
- value_from (VARCHAR) - значение "от"
- value_to (VARCHAR) - значение "до"
- value_from_id (INT) - ID значения из справочника "от"
- value_to_id (INT) - ID значения из справочника "до"
```

**Особенности:**
- Простая структура для гибкости развития
- Поддержка диапазонов через value_from/value_to
- Связь со справочниками через value_from_id/value_to_id
- ~50M записей при полном заполнении
- Управляется через модель `ProductAttributeValue`

#### `category_filters_cache` - Кэш фильтров
```sql
- id (PK)
- category_id (FK) - категория
- attribute_id (FK) - атрибут
- filter_value - значение фильтра
- products_count - количество товаров
- value_type - тип значения (text/number/range)
- min_value/max_value - диапазон для числовых значений
```

**Особенности:**
- Материализованное представление для быстрой фильтрации
- Обновляется асинхронно через очереди
- Индексы по популярности фильтров

### Вспомогательные таблицы

- `product_attributes` - справочник атрибутов
- `product_attribute_groups` - группы атрибутов  
- `manufacturers` - производители
- `series` - серии товаров

## 🔄 Архитектурные паттерны

### 1. Оптимизированная EAV система

**Преимущества:**
- Гибкость в добавлении новых атрибутов
- Знакомый подход для команды (аналог WooCommerce)
- Простота разработки и отладки

**Оптимизации:**
- Типизированные поля (`meta_value_num`, `meta_value_date`)
- Партицирование больших таблиц
- Составные индексы для популярных комбинаций фильтров

### 2. Кэширование фильтров

**Принцип:**
```
Исходные данные (EAV) → Материализованный кэш → Быстрые фильтры
```

**Обновление кэша:**
- Асинхронное через Laravel Queues
- При изменении товаров/атрибутов
- Пересчет только измененных категорий

### 3. Матричная система атрибутов

**Концепция:**
Каждая категория содержит JSON-конфигурацию:
```json
{
  "groups": {
    "Основные характеристики": {
      "sort_order": 1,
      "attributes": {
        "Производитель": {
          "type": "select",
          "required": true,
          "filterable": true
        }
      }
    }
  }
}
```

## ⚡ Производительность

### Текущие показатели
- **Простые списки**: 10-50ms
- **Фильтрация до 5 атрибутов**: 100-300ms  
- **Получение доступных фильтров**: 10-50ms

### Целевые показатели (после оптимизации)
- **Фильтрация 36K товаров**: 50-200ms
- **Доступные фильтры**: 5-20ms
- **Обновление товара**: 50-150ms

## 📈 Масштабируемость

### Горизонтальное масштабирование
- **Read replicas** для распределения нагрузки чтения
- **Очереди** для асинхронных операций
- **Elasticsearch** для поиска (при необходимости)

### Вертикальное масштабирование  
- **Индексы** на критических путях
- **Кэширование** популярных запросов
- **Оптимизация** SQL запросов

## 🔧 Инструменты разработки

### Laravel Artisan команды
```bash
# Создание миграций
php artisan make:migration optimize_products_for_matrices

# Обновление кэша фильтров
php artisan queue:work --queue=filters

# Очистка кэшей
php artisan cache:clear
```

### Мониторинг производительности
- Laravel Telescope (разработка)
- Query logging
- Performance profiling

## 🚀 Развертывание

### Локальная разработка
```bash
# Docker окружение
docker-compose up -d

# Миграции
php artisan migrate

# Очереди
php artisan queue:work
```

### Production
- **Web сервер**: Nginx
- **PHP**: PHP-FPM 8.4
- **База данных**: MySQL 8.0
- **Кэш**: Redis
- **Очереди**: Redis + Supervisor

## 📝 Примеры использования

### Фильтрация товаров
```php
$filterService = new ProductFilterService();

$products = $filterService->filterProducts(
    categoryId: 123,
    filters: [
        'Производитель' => 'Festo',
        'Рабочее давление' => ['min' => 10, 'max' => 20]
    ],
    perPage: 20
);
```

### Получение фильтров
```php
$filters = $filterService->getAvailableFilters(123);
```

### Работа с матрицами
```php
$category = Category::find(123);
$matrix = $category->getAttributeMatrix();
$filterableAttrs = $category->getFilterableAttributes();

// Работа с атрибутами товаров
$attributeValue = new ProductAttributeValue();
$attributeValue->setValue(['from' => 10, 'to' => 20], 'range', 'бар');
```
