# Использование индекса категорий в Elasticsearch

Этот документ описывает как использовать новый функционал поиска по категориям.

## Команды для работы с индексом категорий

### 1. Создание индекса категорий

```bash
php artisan elasticsearch:index create --index=categories
```

### 2. Пересоздание индекса категорий

```bash
php artisan elasticsearch:index recreate --index=categories --force
```

### 3. Удаление индекса категорий

```bash
php artisan elasticsearch:index delete --index=categories --force
```

### 4. Проверка статуса индекса

```bash
php artisan elasticsearch:index status --index=categories
```

### 5. Получение статистики индекса

```bash
php artisan elasticsearch:index stats --index=categories
```

## Переиндексация категорий

### Переиндексация всех категорий

```bash
php artisan elasticsearch:reindex-categories --batch-size=100 --show-progress
```

### Переиндексация конкретной категории

```bash
php artisan elasticsearch:reindex-categories --category-id=123
```

### Переиндексация только активных категорий

```bash
php artisan elasticsearch:reindex-categories --skip-inactive --force
```

### Переиндексация с оптимизацией производительности

```bash
php artisan elasticsearch:reindex-categories --optimize --memory-limit=2G
```

## Использование в коде

### 1. Поиск категорий

```php
use App\Services\CategorySearchService;

$categorySearch = app(CategorySearchService::class);

// Поиск категорий по запросу
$results = $categorySearch->search(
    query: 'подшипники',
    filters: ['is_active' => true],
    sort: ['products_count' => 'desc'],
    page: 1,
    perPage: 20
);

// Результат содержит:
// - data: массив найденных категорий
// - pagination: информация о пагинации
```

### 2. Автодополнение по категориям

```php
$suggestions = $categorySearch->autocomplete('подш', 10);

// Возвращает массив подсказок с полями:
// - text: название категории
// - type: 'category'
// - id: ID категории
// - slug: slug категории
// - products_count: количество товаров
// - url: URL категории
```

### 3. Поиск категории по slug

```php
$category = $categorySearch->searchBySlug('podshipniki');

// Возвращает массив с данными категории или null
```

### 4. Получение популярных категорий

```php
$popularCategories = $categorySearch->getPopularCategories(10);

// Возвращает топ-10 категорий по количеству товаров
```

### 5. Комбинированный поиск (товары + категории)

```php
use App\Services\UnifiedSearchService;

$unifiedSearch = app(UnifiedSearchService::class);

// Поиск и товаров, и категорий одновременно
$results = $unifiedSearch->combinedSearch(
    query: 'подшипники',
    filters: [],
    sort: [],
    page: 1,
    perPage: 20,
    includeInactive: false,
    context: 'web',
    categoriesLimit: 5
);

// Результат содержит:
// - success: true/false
// - products: результаты поиска товаров
// - categories: результаты поиска категорий
```

### 6. Поиск только по категориям через UnifiedSearchService

```php
$categoryResults = $unifiedSearch->searchCategories(
    query: 'подшипники',
    filters: ['is_featured' => true],
    sort: ['sort_order' => 'asc'],
    page: 1,
    perPage: 10,
    includeInactive: false,
    context: 'api'
);
```

### 7. Автодополнение с включением категорий

```php
$autocomplete = $unifiedSearch->unifiedAutocomplete(
    query: 'подш',
    limit: 10,
    includePopular: true,
    includeCategories: true, // включить категории в автодополнение
    context: 'web'
);

// Возвращает объединенные предложения товаров и категорий
```

## Структура данных категории в Elasticsearch

```json
{
    "id": 123,
    "name": "Подшипники",
    "slug": "podshipniki",
    "description": "Описание категории",
    "is_active": true,
    "is_featured": false,
    "status": true,
    "sort_order": 10,
    "external_category_id": 456,
    "parent_id": 12,
    "level": 2,
    "path": [1, 12],
    "full_path": "Запчасти > Подшипники",
    "image": "category.jpg",
    "main_image": "main_category.jpg",
    "meta_title": "SEO заголовок",
    "meta_description": "SEO описание",
    "meta_keywords": "ключевые слова",
    "products_count": 1250,
    "search_tags": "подшипники шариковые роликовые",
    "parent": {
        "id": 12,
        "name": "Запчасти",
        "slug": "zapchasti"
    },
    "children": [
        {
            "id": 124,
            "name": "Шариковые подшипники",
            "slug": "sharikovye-podshipniki",
            "is_active": true
        }
    ],
    "attribute_matrix": {...},
    "has_attribute_matrix": true,
    "suggest": {
        "input": ["Подшипники", "подшипники", "шариковые", "роликовые"]
    },
    "created_at": "2024-01-01T00:00:00Z",
    "updated_at": "2024-01-15T00:00:00Z"
}
```

## Кэширование

Поиск по категориям использует кэширование:

- **Поиск**: 5 минут (300 сек)
- **Автодополнение**: 10 минут (600 сек)
- **Популярные категории**: 1 час (3600 сек)

### Очистка кэша

```php
// Очистка всего кэша категорий
$categorySearch->clearCache();

// Очистка кэша для конкретного запроса
$categorySearch->clearCache('подшипники');

// Очистка кэша через UnifiedSearchService (и товары, и категории)
$unifiedSearch->clearCache();
```

## Мониторинг и отладка

### Получение статистики кэша

```php
$stats = $categorySearch->getCacheStats();
// Возвращает информацию о настройках кэша

$allStats = $unifiedSearch->getCacheStats();
// Возвращает статистику для товаров и категорий
```

### Логирование

Все ошибки поиска логируются в Laravel logs:

- `app/logs/laravel.log` - основные ошибки
- Поисковые запросы сохраняются в таблице `search_queries`

## Производительность

Для оптимальной производительности рекомендуется:

1. **Переиндексация**: Запускать в непиковое время
2. **Размер батча**: 50-100 категорий для переиндексации
3. **Память**: Увеличить до 1-2GB для больших объемов
4. **Кэш**: Использовать Redis для кэширования
5. **Мониторинг**: Отслеживать размер индекса и время ответа

## Интеграция с фронтендом

### API endpoints (примеры)

```php
// routes/api.php
Route::get('/search/categories', function(Request $request) {
    $unifiedSearch = app(UnifiedSearchService::class);

    return $unifiedSearch->searchCategories(
        query: $request->get('q', ''),
        filters: $request->get('filters', []),
        page: $request->get('page', 1),
        perPage: $request->get('per_page', 20),
        context: 'api'
    );
});

Route::get('/search/autocomplete/categories', function(Request $request) {
    $categorySearch = app(CategorySearchService::class);

    return $categorySearch->autocomplete(
        $request->get('q', ''),
        $request->get('limit', 10)
    );
});

Route::get('/search/combined', function(Request $request) {
    $unifiedSearch = app(UnifiedSearchService::class);

    return $unifiedSearch->combinedSearch(
        query: $request->get('q', ''),
        page: $request->get('page', 1),
        perPage: $request->get('per_page', 20),
        context: 'api',
        categoriesLimit: 5
    );
});
```

### Быстрый поиск на странице

Для реализации быстрого поиска на странице теперь можно использовать комбинированный поиск, который покажет и товары, и категории в одном результате.