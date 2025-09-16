# 🚀 Расширенное кэширование каталога и фильтров

## 📋 Обзор системы кэширования

Система кэширования каталога состоит из **трёх основных сервисов**, каждый из которых отвечает за свою область:

### 🏗️ Архитектура кэширования

```
┌─────────────────────────────────────────────────────────┐
│                    КЭШИРОВАНИЕ КАТАЛОГА                   │
├─────────────────────────────────────────────────────────┤
│                                                         │
│  ┌─────────────────────┐  ┌────────────────────────────┐  │
│  │   ProductCache      │  │      FilterCache          │  │
│  │   Service          │  │      Service             │  │
│  │                    │  │                          │  │
│  │ • Товары по        │  │ • Фильтры по категориям │  │
│  │   категориям       │  │ • Быстрые фильтры       │  │
│  │ • Популярные       │  │ • Производители         │  │
│  │ • Рекомендуемые    │  │ • Диапазоны цен         │  │
│  │ • Поиск           │  │ • База данных кэш        │  │
│  │ • Статистика      │  │                          │  │
│  └─────────────────────┘  └────────────────────────────┘  │
│             │                        │                    │
│             └─────────┬──────────────┘                    │
│                      │                                   │
│          ┌─────────────────────────────┐                 │
│          │       CategoryCache         │                 │
│          │       Service              │                 │
│          │                           │                 │
│          │ • Дерево категорий        │                 │
│          │ • Дочерние категории      │                 │
│          │ • Активные категории      │                 │
│          │ • Пути к категориям       │                 │
│          └─────────────────────────────┘                 │
└─────────────────────────────────────────────────────────┘
```

## 🛠️ ProductCacheService - Кэширование каталога товаров

### ⏰ TTL конфигурация

```php
private const CACHE_TTL = 900;           // 15 минут - обычные товары
private const CATALOG_CACHE_TTL = 1800;  // 30 минут - статистика каталога
private const POPULAR_CACHE_TTL = 3600;  // 1 час - популярные товары
private const FEATURED_CACHE_TTL = 7200; // 2 часа - рекомендуемые товары
```

### 📊 Основные методы

#### Получение товаров по категориям

```php
// Кэшированные товары с пагинацией
$products = $productCacheService->getProductsByCategories($categoryIds, $page, $perPage);

// Товары с применением фильтров
$filtered = $productCacheService->getProductsByCategoriesWithFilters(
    $categoryIds, $filters, $page, $perPage
);
```

#### Специальные коллекции товаров

```php
// Популярные товары (1 час кэш)
$popular = $productCacheService->getPopularProducts($limit);

// Рекомендуемые товары (2 часа кэш)
$featured = $productCacheService->getFeaturedProducts($limit);

// Новинки (15 минут кэш)
$newest = $productCacheService->getNewestProducts($limit);

// Поиск товаров (30 минут кэш)
$searchResults = $productCacheService->searchProducts($query, $page, $perPage);
```

#### Статистика каталога

```php
// Общая статистика (30 минут кэш)
$stats = $productCacheService->getCatalogStatistics();

// Структура ответа:
[
    'total_products' => 12458,
    'total_categories' => 156,
    'avg_price' => 1250.75,
    'price_range' => ['min' => 99.99, 'max' => 25000.00],
    'top_brands' => [...],
]

// Статистика по категории
$categoryStats = $productCacheService->getCategoryStatistics($categoryId);
```

### 🔄 Управление кэшем

#### Инвалидация кэша

```php
// Очистить кэш конкретной категории
$productCacheService->invalidateCategoryCache($categoryId);

// Очистить кэш всех товаров
$productCacheService->invalidateAllProductCache();

// Очистить только популярные товары
$productCacheService->invalidatePopularProductsCache();

// Очистить кэш поиска
$productCacheService->invalidateSearchCache($query);
```

#### Массовое прогревание

```php
// Прогреть кэш для популярных категорий
$results = $productCacheService->warmupPopularCategories($limit = 20);

// Прогреть кэш для всех активных категорий
$results = $productCacheService->warmupAllActiveCategories($maxCategories = 50);
```

## 🎯 FilterCacheService - Кэширование фильтров

### ⏰ TTL конфигурация

```php
private const FILTERS_CACHE_TTL = 1800;    // 30 минут - полные фильтры
private const QUICK_FILTERS_TTL = 900;     // 15 минут - быстрые фильтры
private const CACHE_KEY_PREFIX = 'filters:'; // Префикс ключей
```

### 🗄️ Двухуровневая архитектура

#### Уровень 1: База данных кэш
- **Таблица**: `category_filters_cache`
- **Содержимое**: предрассчитанные фильтры для каждой категории
- **Обновление**: при изменении товаров через джобы

#### Уровень 2: Laravel кэш
- **Хранилище**: Redis/File/Database
- **Содержимое**: готовые к использованию структуры данных
- **Обновление**: по TTL или при инвалидации

### 📋 Основные методы

#### Полные фильтры категории

```php
$filters = $filterCacheService->getCachedFiltersForCategory($categoryId);

// Структура ответа:
[
    $attributeId => [
        'attribute_id' => 123,
        'values' => [
            ['value' => 'Красный', 'count' => 15, 'type' => 'text'],
            ['value' => 'Синий', 'count' => 8, 'type' => 'text'],
        ],
        'total_products' => 23,
    ],
    // ...
]
```

#### Быстрые фильтры (топ-5 значений)

```php
$quickFilters = $filterCacheService->getQuickFiltersForCategory($categoryId);

// Возвращает только 5 самых популярных значений для каждого атрибута
// Используется для мобильных версий или предварительной загрузки
```

#### Фильтры по производителям

```php
$manufacturers = $filterCacheService->getCachedManufacturerFilters($categoryId);

// Структура ответа:
[
    ['id' => 1, 'name' => 'Nike', 'products_count' => 150],
    ['id' => 2, 'name' => 'Adidas', 'products_count' => 120],
    // ... максимум 50 производителей
]
```

#### Диапазон цен для категории

```php
$priceRange = $filterCacheService->getCachedPriceRangeForCategory($categoryId);

// Структура ответа:
[
    'min' => 299.99,
    'max' => 15999.99,
    'products_count' => 1248,
]
```

#### Комплексные фильтры

```php
$completeFilters = $filterCacheService->getCompleteFiltersForCategory($categoryId);

// Возвращает все типы фильтров одним запросом:
[
    'attributes' => [...],      // полные фильтры
    'manufacturers' => [...],   // производители
    'price_range' => [...],     // диапазон цен
    'category_id' => 123,
    'cached_at' => '2024-01-15T10:30:00Z',
]
```

### 🔄 Управление кэшем фильтров

#### Перестроение кэша

```php
// Перестроить кэш для одной категории
$filterCacheService->rebuildCategoryFiltersCache($categoryId);

// Массовое перестроение
$results = $filterCacheService->rebuildMultipleCategoriesCache($categoryIds);
```

#### Прогревание кэша

```php
// Прогрев фильтров для категорий
$results = $filterCacheService->warmupFiltersCache($categoryIds);

// Структура результата:
[
    123 => ['success' => true, 'cached_at' => Carbon],
    124 => ['success' => false, 'error' => 'Database connection failed'],
]
```

#### Очистка кэша

```php
// Очистить кэш конкретной категории
$filterCacheService->clearCategoryCache($categoryId);

// Очистить весь кэш фильтров
$filterCacheService->clearAllFiltersCache();
```

### 📊 Мониторинг и диагностика

#### Статистика кэша

```php
// Статистика по конкретной категории
$stats = $filterCacheService->getCacheStats($categoryId);

// Общая статистика по всем категориям
$globalStats = $filterCacheService->getCacheStatsForAllCategories();

// Структура ответа:
[
    'categories_cached' => 156,
    'total_filter_values' => 12384,
    'avg_products_per_filter' => 15.6,
    'oldest_cache' => '2024-01-15 08:00:00',
    'newest_cache' => '2024-01-15 15:30:00',
]
```

#### Проверка необходимости обновления

```php
// Нужно ли обновить кэш? (по умолчанию проверяет 60 минут)
$needsRebuild = $filterCacheService->shouldRebuildCache($categoryId, $maxAgeMinutes);
```

#### Информация о состоянии кэша

```php
$cacheInfo = $filterCacheService->getFiltersCacheInfo();

// Возвращает:
[
    'cache_driver' => 'redis',
    'supports_tags' => true,
    'database_cache_stats' => [...],
    'laravel_cache_keys' => [
        'category_1' => true,   // кэш существует
        'category_2' => false,  // кэш отсутствует
    ],
]
```

## 🏢 CategoryCacheService - Кэширование категорий

### ⏰ TTL конфигурация

```php
private const CACHE_TTL = 3600; // 1 час для всех типов кэша категорий
```

### 🌳 Основные методы

#### Дерево категорий

```php
$tree = $categoryCacheService->getCategoriesTree();
// Возвращает полное дерево категорий с вложенными children
```

#### Активные категории

```php
$active = $categoryCacheService->getActiveCategories();
// Плоский список всех активных категорий
```

#### Дочерние категории

```php
$childIds = $categoryCacheService->getChildCategoriesIds($categoryId);
// Массив ID всех дочерних категорий (использует CTE запросы)
```

#### Путь к категории

```php
$path = $categoryCacheService->getCategoryPath($categoryId);
// Массив категорий от корня до указанной категории
```

### 🔄 Управление кэшем категорий

#### Инвалидация

```php
// Очистить кэш конкретной категории (+ родительские)
$categoryCacheService->invalidateCategoryCache($categoryId);

// Очистить весь кэш категорий
$categoryCacheService->clearCache();
```

## 🎮 Команда прогрева кэша

### 🚀 WarmupCatalogCache - Обновленная команда

#### Базовое использование

```bash
# Прогрев всего кэша каталога (до 50 категорий)
php artisan catalog:warmup-cache

# Прогрев только популярных категорий (до 20 категорий)
php artisan catalog:warmup-cache --popular-only
```

#### Что прогревается

1. **Дерево категорий** - полная структура с дочерними
2. **Статистика каталога** - счетчики товаров и диапазоны цен
3. **Популярные товары** - кэш на 1 час
4. **Рекомендуемые товары** - кэш на 2 часа
5. **Новинки** - кэш на 15 минут
6. **Товары по категориям** - первые 3 страницы
7. **Фильтры по категориям** - полные и быстрые фильтры

#### Пример вывода команды

```
🚀 Прогревание кэша каталога...

✅ Дерево категорий: 156 категорий (325ms)
✅ Статистика каталога (1.2s)
✅ Популярные товары: 50 товаров (850ms)
✅ Рекомендуемые товары: 30 товаров (650ms)

📊 Прогрев фильтров:
├── Категория "Электроника" (15 фильтров) ✅ 450ms
├── Категория "Одежда" (12 фильтров) ✅ 380ms
├── Категория "Спорт" (8 фильтров) ✅ 250ms
└── ...

🎯 Завершено за 15.3s
🗄️ Кэшировано: 1,250 товаров, 156 категорий, 89 фильтров
```

## 🔧 Интеграция с CacheInvalidationService

### 🔄 Автоматическая инвалидация

```php
// При обновлении товара
Product::updating(function ($product) {
    // Автоматически очищает связанные кэши
    app(CacheInvalidationService::class)->invalidateProductCaches($product);
});

// При изменении категории
Category::updated(function ($category) {
    app(CacheInvalidationService::class)->invalidateCategoryCaches($category);
});

// При массовых операциях
DB::listen(function ($query) {
    if (str_contains($query->sql, 'products') && str_contains($query->sql, 'UPDATE')) {
        app(CacheInvalidationService::class)->scheduleInvalidation('products');
    }
});
```

## 📊 Мониторинг производительности

### 🔍 Диагностика кэша

#### Информация о ProductCache

```php
$productCacheService = app(ProductCacheService::class);
$info = $productCacheService->getCacheInfo();

// Возвращает:
[
    'total_keys' => 1250,
    'memory_usage' => '156MB',
    'hit_rate' => 0.85,
    'miss_rate' => 0.15,
]
```

#### Информация о FilterCache

```php
$filterCacheService = app(FilterCacheService::class);
$stats = $filterCacheService->getCacheStatsForAllCategories();

// Возвращает статистику по всем кэшированным фильтрам
```

### ⚡ Оптимизация производительности

#### Рекомендуемые настройки Redis

```bash
# redis.conf
maxmemory 2gb
maxmemory-policy allkeys-lru
save 900 1
save 300 10
timeout 300
```

#### Рекомендуемые настройки Laravel

```php
// config/cache.php
'redis' => [
    'client' => 'phpredis',
    'options' => [
        'cluster' => env('REDIS_CLUSTER', 'redis'),
        'prefix' => env('REDIS_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_database_'),
        'serializer' => Redis::SERIALIZER_IGBINARY,
        'compression' => Redis::COMPRESSION_LZ4,
    ],
    'default' => [
        'url' => env('REDIS_URL'),
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'password' => env('REDIS_PASSWORD', null),
        'port' => env('REDIS_PORT', '6379'),
        'database' => env('REDIS_DB', '0'),
        'read_timeout' => 60,
        'context' => [],
    ],
]
```

## 🚨 Troubleshooting

### Частые проблемы и решения

#### 1. Медленный прогрев кэша

```bash
# Проверить подключение к Redis
redis-cli ping

# Увеличить timeout для команды
php artisan catalog:warmup-cache --timeout=300
```

#### 2. Ошибки при инвалидации кэша

```php
// Проверить поддержку тегов
if (Cache::supportsTags()) {
    Cache::tags(['products'])->flush();
} else {
    // Fallback для драйверов без тегов
    Cache::flush();
}
```

#### 3. Переполнение памяти Redis

```bash
# Очистить старые ключи кэша
redis-cli FLUSHDB

# Или через Laravel
php artisan cache:clear
```

#### 4. Несоответствие данных в кэше

```bash
# Полная перестройка кэша фильтров
php artisan tinker
FilterCacheService::clearAllFiltersCache();
WarmupCatalogCache::handle();
```

## 🎯 Лучшие практики

### ✅ Рекомендации по использованию

1. **Прогревайте кэш** после обновления товаров:
   ```bash
   php artisan catalog:warmup-cache --popular-only
   ```

2. **Мониторьте размер кэша**:
   ```php
   $size = $productCacheService->getCacheSize();
   if ($size['total_keys'] > 10000) {
       Log::warning('Cache size exceeded threshold', $size);
   }
   ```

3. **Используйте теги кэша** для групповой инвалидации:
   ```php
   Cache::tags(['products', 'category_123'])->put($key, $value, $ttl);
   ```

4. **Настройте автоматическую очистку**:
   ```php
   // В планировщике задач
   $schedule->command('cache:prune')->daily();
   ```

### ❌ Чего избегать

- **Не кэшируйте** большие объекты (>1MB) в Redis
- **Не используйте** слишком короткие TTL (<5 минут)
- **Не забывайте** об инвалидации при изменении данных
- **Не прогревайте** кэш слишком часто (ресурсоемко)
- **Не игнорируйте** ошибки кэширования в логах