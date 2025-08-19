# Руководство по производительности

## 🎯 Цели производительности

### Текущие показатели (до оптимизации)
- **Фильтрация 36K товаров**: 2-8 секунд ❌
- **Получение списка фильтров**: 500ms-2сек ❌  
- **Загрузка каталога без фильтров**: 300-1000ms ❌
- **Обновление товара**: 200-500ms ⚠️

### Целевые показатели (после оптимизации)
- **Фильтрация 36K товаров**: 50-200ms ✅
- **Получение списка фильтров**: 10-50ms ✅
- **Загрузка каталога без фильтров**: 20-100ms ✅
- **Обновление товара**: 50-150ms ✅

## ⚡ Ключевые оптимизации

### 1. Партицирование таблиц

**Проблема**: Таблица `product_attribute_values` будет содержать 50M+ записей

**Решение**: Партицирование по `category_id`
```sql
ALTER TABLE product_attribute_values_optimized 
PARTITION BY HASH(category_id) PARTITIONS 16;
```

**Эффект**: 
- Каждая партиция содержит ~3M записей вместо 50M
- Фильтрация работает только с релевантной партицией
- Ускорение в 10-15 раз

### 2. Составные индексы

**Критичные индексы для фильтрации**:
```sql
-- Быстрая фильтрация по категории + атрибут + значение
INDEX idx_category_attr_value (category_id, attribute_id, meta_value(100))

-- Числовые фильтры и диапазоны  
INDEX idx_category_attr_num (category_id, attribute_id, meta_value_num)

-- Диапазонные значения
INDEX idx_category_attr_range (category_id, attribute_id, range_from, range_to)
```

**Размер индексов**: ~8GB для 50M записей

### 3. Материализованное кэширование

**Концепция**: Предвычисленные фильтры в отдельной таблице
```sql
CREATE TABLE category_filters_cache (
    category_id BIGINT,
    attribute_id BIGINT, 
    filter_value VARCHAR(500),
    products_count INT,
    -- Обновляется асинхронно
);
```

**Преимущества**:
- Получение фильтров за 5-20ms
- Не зависит от размера основных таблиц
- Показывает количество товаров для каждого значения

### 4. Типизированные поля

**Проблема**: JSON извлечение медленное
```sql
-- Медленно (500ms+)
WHERE JSON_EXTRACT(document, '$.price') BETWEEN 1000 AND 5000
```

**Решение**: Дублирование в типизированные поля
```sql
-- Быстро (10-50ms)
WHERE meta_value_num BETWEEN 1000 AND 5000
```

## 📊 Бенчмарки производительности

### Фильтрация товаров (36K в категории)

| Метод | Время | Описание |
|-------|-------|----------|
| **Простые WHERE** | 2-8 сек | Текущая EAV через множественные JOIN |
| **Составные индексы** | 200-500ms | EAV + правильные индексы |
| **Партицирование** | 100-300ms | + разделение по категориям |
| **Кэш + индексы** | 50-200ms | + материализованные фильтры |
| **Elasticsearch** | 20-100ms | Полнотекстовый поиск |

### Получение доступных фильтров

| Метод | Время | Записей | 
|-------|-------|---------|
| **GROUP BY на лету** | 1-5 сек | 50M записей |
| **Кэш-таблица** | 50-200ms | 10K записей в кэше |
| **Redis кэш** | 5-20ms | Предвычисленные данные |

### Обновление товара

| Операция | До оптимизации | После оптимизации |
|----------|----------------|-------------------|
| **Сохранение товара** | 50-100ms | 20-50ms |
| **Обновление атрибутов** | 200-500ms | 50-100ms |
| **Пересчет кэша** | Синхронно 1-3сек | Асинхронно |

## 🔧 Инструменты мониторинга

### 1. Query Log анализ

```sql
-- Включение медленных запросов
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 0.1; -- запросы > 100ms

-- Анализ логов
pt-query-digest mysql-slow.log
```

### 2. Laravel Telescope

```php
// Мониторинг производительности в коде
Telescope::tag(function () {
    return ['performance', 'filters'];
});
```

### 3. Custom metrics

```php
class PerformanceMonitor 
{
    public function trackFilterPerformance($categoryId, $filtersCount, $timeMs) 
    {
        Log::channel('performance')->info('Filter performance', [
            'category_id' => $categoryId,
            'filters_count' => $filtersCount, 
            'time_ms' => $timeMs,
            'products_count' => $this->getProductsCount($categoryId)
        ]);
    }
}
```

## 🎯 Оптимизация запросов

### 1. Эффективная фильтрация

**❌ Неэффективно:**
```php
// N+1 проблема + медленные подзапросы
$products = Product::where('category_id', $categoryId)
    ->whereHas('attributeValues', function($q) use ($filter1) {
        $q->whereHas('attribute', fn($attr) => $attr->where('name', 'Производитель'))
          ->where('value_text', $filter1);
    })
    ->whereHas('attributeValues', function($q) use ($filter2) {
        $q->whereHas('attribute', fn($attr) => $attr->where('name', 'Серия'))
          ->where('value_text', $filter2);
    })
    ->get();
```

**✅ Эффективно:**
```php
// Один JOIN через оптимизированную таблицу
$query = Product::from('products as p')
    ->join('product_attribute_values_optimized as pavo', 'p.id', '=', 'pavo.product_id')
    ->where('p.category_id', $categoryId)
    ->where('p.status', true);

// Фильтры через составной индекс
foreach ($filters as $attributeId => $value) {
    $alias = "pav_{$attributeId}";
    $query->join("product_attribute_values_optimized as {$alias}", function($join) use ($alias, $attributeId, $value) {
        $join->on('p.id', '=', "{$alias}.product_id")
             ->where("{$alias}.category_id", $categoryId)
             ->where("{$alias}.attribute_id", $attributeId)
             ->where("{$alias}.meta_value", $value);
    });
}

$products = $query->select('p.*')->paginate(20);
```

### 2. Кэширование запросов

```php
class ProductFilterService
{
    public function getAvailableFilters(int $categoryId): array
    {
        $cacheKey = "filters_cat_{$categoryId}";
        
        return Cache::remember($cacheKey, 1800, function() use ($categoryId) {
            return DB::table('category_filters_cache')
                ->where('category_id', $categoryId)
                ->where('products_count', '>', 0)
                ->orderBy('products_count', 'desc')
                ->get()
                ->groupBy('attribute_id');
        });
    }
}
```

### 3. Eager Loading оптимизация

```php
// ❌ N+1 queries
$products = Product::where('category_id', $categoryId)->get();
foreach ($products as $product) {
    echo $product->manufacturer->name; // +N запросов
}

// ✅ 2 queries
$products = Product::where('category_id', $categoryId)
    ->with(['manufacturer', 'series'])
    ->get();
```

## 💾 Кэш-стратегии

### 1. Многоуровневое кэширование

```php
class CacheStrategy
{
    // L1: Application cache (Laravel Cache)
    public function getFilters($categoryId) {
        return Cache::remember("filters_{$categoryId}", 1800, function() {
            return $this->getFiltersFromRedis($categoryId);
        });
    }
    
    // L2: Redis cache
    private function getFiltersFromRedis($categoryId) {
        return Redis::remember("redis_filters_{$categoryId}", 3600, function() {
            return $this->getFiltersFromDB($categoryId);
        });
    }
    
    // L3: Database cache table
    private function getFiltersFromDB($categoryId) {
        return DB::table('category_filters_cache')
            ->where('category_id', $categoryId)->get();
    }
}
```

### 2. Инвалидация кэша

```php
class CacheInvalidation
{
    public function invalidateProductFilters($productId) 
    {
        $product = Product::find($productId);
        $categoryId = $product->category_id;
        
        // Очищаем все уровни кэша
        Cache::forget("filters_{$categoryId}");
        Redis::del("redis_filters_{$categoryId}");
        
        // Помечаем кэш для обновления
        UpdateCategoryFiltersJob::dispatch($categoryId);
    }
}
```

### 3. Прогрев кэшей

```php
class CacheWarmup extends Command
{
    public function handle()
    {
        // Прогрев кэшей для популярных категорий
        $popularCategories = DB::table('products')
            ->select('category_id', DB::raw('COUNT(*) as products_count'))
            ->groupBy('category_id')
            ->orderBy('products_count', 'desc')
            ->limit(100)
            ->get();
            
        foreach ($popularCategories as $category) {
            $this->warmupCategoryCache($category->category_id);
        }
    }
    
    private function warmupCategoryCache($categoryId)
    {
        $filterService = new ProductFilterService();
        $filterService->getAvailableFilters($categoryId);
        
        $this->info("Warmed up cache for category {$categoryId}");
    }
}
```

## 📈 Масштабирование базы данных

### 1. Read Replicas

```php
// config/database.php
'mysql' => [
    'read' => [
        'host' => ['192.168.1.1', '192.168.1.2'],
    ],
    'write' => [
        'host' => ['192.168.1.3'],
    ],
    'driver' => 'mysql',
    // ...
];

// Автоматическое разделение чтения/записи
$products = Product::on('mysql::read')->where('category_id', 123)->get(); // читаем с реплики
$product = Product::create($data); // пишем в мастер
```

### 2. Connection Pooling

```php
// config/database.php
'mysql' => [
    'options' => [
        PDO::ATTR_PERSISTENT => true,
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
    ],
    'pool' => [
        'min_connections' => 5,
        'max_connections' => 20,
    ]
];
```

### 3. Query optimization

```sql
-- Анализ выполнения запросов
EXPLAIN SELECT p.* 
FROM products p
JOIN product_attribute_values_optimized pavo ON p.id = pavo.product_id
WHERE p.category_id = 123 
  AND pavo.attribute_id = 456 
  AND pavo.meta_value = 'Festo';

-- Оптимизация MySQL конфигурации
[mysqld]
innodb_buffer_pool_size = 8G
innodb_log_file_size = 2G
query_cache_size = 256M
sort_buffer_size = 4M
```

## 🚨 Мониторинг критических метрик

### 1. Response Time мониторинг

```php
class PerformanceMiddleware
{
    public function handle($request, Closure $next)
    {
        $start = microtime(true);
        
        $response = $next($request);
        
        $duration = (microtime(true) - $start) * 1000;
        
        if ($duration > 200) { // > 200ms
            Log::warning('Slow request', [
                'url' => $request->url(),
                'duration_ms' => $duration,
                'memory_mb' => memory_get_peak_usage(true) / 1024 / 1024
            ]);
        }
        
        return $response;
    }
}
```

### 2. Database performance

```php
// Мониторинг медленных запросов
DB::listen(function ($query) {
    if ($query->time > 100) { // > 100ms
        Log::channel('slow-queries')->warning('Slow query', [
            'sql' => $query->sql,
            'bindings' => $query->bindings,
            'time' => $query->time
        ]);
    }
});
```

### 3. Cache hit rates

```php
class CacheMetrics
{
    public function trackCacheHit($key)
    {
        Redis::incr("cache_hits:{$key}");
        Redis::incr("cache_total:{$key}");
    }
    
    public function trackCacheMiss($key)
    {
        Redis::incr("cache_total:{$key}");
    }
    
    public function getHitRate($key): float
    {
        $hits = Redis::get("cache_hits:{$key}") ?: 0;
        $total = Redis::get("cache_total:{$key}") ?: 1;
        
        return ($hits / $total) * 100;
    }
}
```

## ⚡ Checklist оптимизации

### База данных
- [ ] ✅ Составные индексы для популярных фильтров
- [ ] ✅ Партицирование больших таблиц
- [ ] [ ] Read replicas для распределения нагрузки
- [ ] [ ] Оптимизация MySQL конфигурации
- [ ] [ ] Регулярная очистка старых данных

### Кэширование
- [ ] ✅ Материализованные фильтры
- [ ] [ ] Redis для быстрого доступа
- [ ] [ ] Многоуровневое кэширование
- [ ] [ ] Автоматическая инвалидация
- [ ] [ ] Прогрев популярных данных

### Код
- [ ] ✅ Оптимизированные запросы
- [ ] ✅ Eager loading
- [ ] [ ] Асинхронная обработка
- [ ] [ ] Минимизация N+1 проблем
- [ ] [ ] Профилирование узких мест

### Мониторинг
- [ ] [ ] Tracking медленных запросов
- [ ] [ ] Мониторинг cache hit rate
- [ ] [ ] Алерты на превышение времени ответа
- [ ] [ ] Дашборды производительности
