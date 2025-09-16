# 🛠️ Техническое руководство по системе фильтров

## 🚀 Быстрый старт

### Инициализация системы

```typescript
import { catalogFiltersInitializer } from './services/CatalogFiltersInitializer.refactored'
import { performanceMonitor } from './utils/PerformanceMonitor'

// Инициализация с мониторингом
performanceMonitor.startMonitoring()
await catalogFiltersInitializer.initialize()

// Получение метрик
const stats = catalogFiltersInitializer.getPerformanceStats()
console.log('Активных listeners:', stats.listenersCount)
console.log('Использование памяти:', stats.memoryUsage)
```

### Использование оптимизированного composable

```typescript
import { useCatalogFilters } from './composables/useCatalogFilters.optimized'

const {
  filters,
  activeFilters,
  addFilterValue,
  removeFilterValue,
  getPerformanceMetrics
} = useCatalogFilters('category-slug')

// Мониторинг производительности
const metrics = getPerformanceMetrics()
console.log('Cache size:', metrics.cacheSize)
console.log('Filters count:', metrics.filtersCount)
```

## 📋 Команды генерации фильтров

### Основные команды

```bash
# Основной способ использования - умная генерация с синхронизацией групп
php artisan filters:generate --mode=smart --sync-groups

# Генерация для конкретной категории с принудительным обновлением
php artisan filters:generate 123 --mode=direct --force

# Режимы генерации фильтров
php artisan filters:generate --mode=smart          # Умная стратегия (по умолчанию)
php artisan filters:generate --mode=direct         # Прямая генерация из атрибутов товаров
php artisan filters:generate --mode=100-percent    # Генерация всех возможных фильтров
php artisan filters:generate --mode=aggregated     # Агрегация из дочерних категорий
```

### Дополнительные опции

```bash
# Проверка и исправление консистентности
php artisan filters:generate --validate-consistency  # Проверить связи фильтров и групп
php artisan filters:generate --fix-consistency       # Исправить проблемы консистентности

# Управление группами атрибутов
php artisan filters:generate --sync-groups           # Синхронизировать с группами атрибутов

# Дополнительные опции
php artisan filters:generate --dry-run               # Предварительный просмотр без сохранения
php artisan filters:generate --force                 # Перегенерировать существующие фильтры
php artisan filters:generate --min-coverage=75       # Минимальный процент покрытия товаров
```

### Режимы генерации

- **`smart`** - умная стратегия: сначала агрегированные, потом прямые (рекомендуется)
- **`direct`** - прямая генерация из значений атрибутов товаров
- **`100-percent`** - генерация всех фильтров с минимальным покрытием
- **`aggregated`** - агрегация уникальных фильтров из дочерних категорий

## 🗄️ Команды кэширования

### Прогрев кэша

```bash
# Прогрев всего кэша каталога (до 50 категорий)
php artisan catalog:warmup-cache

# Прогрев только популярных категорий (до 20 категорий)
php artisan catalog:warmup-cache --popular-only
```

### Что прогревается

1. **Дерево категорий** - полная структура с дочерними
2. **Статистика каталога** - счетчики товаров и диапазоны цен
3. **Популярные товары** - кэш на 1 час
4. **Рекомендуемые товары** - кэш на 2 часа
5. **Новинки** - кэш на 15 минут
6. **Товары по категориям** - первые 3 страницы
7. **Фильтры по категориям** - полные и быстрые фильтры

### Управление кэшем

```bash
# Очистка кэша фильтров
php artisan tinker
FilterCacheService::clearAllFiltersCache();

# Полная перестройка кэша
php artisan cache:clear
php artisan catalog:warmup-cache
```

## 🛠️ Полная структура файлов

```
resources/
├── scss/
│   ├── app.scss (обновлен - добавлен импорт фильтров)
│   └── components/
│       └── filters/
│           └── _catalog-filters.scss (333 строки стилей)
├── views/
│   ├── pages/catalog/
│   │   └── catalog-page.blade.php (интеграция компонентов)
│   └── components/catalog/
│       └── filters-bar.blade.php (полная HTML разметка, 306 строк)
└── vue/
    ├── presentation/services/
    │   ├── CatalogFiltersInitializer.refactored.ts (200 строк)
    │   ├── PerformantFilterEventHandlers.ts (400 строк)
    │   ├── FilterUrlManager.ts (200 строк)
    │   ├── FilterDomUpdater.ts (250 строк)
    │   ├── FilterProductUpdater.ts (150 строк)
    │   └── EventManager.ts (200 строк)
    ├── composables/
    │   └── useCatalogFilters.ts (400 строк)
    ├── domain/services/
    │   └── CatalogFilterService.ts (500 строк)
    └── utils/
        ├── PerformanceMonitor.ts (400 строк)
        └── FilterTestRunner.ts (300 строк)
```

## 🔍 Отладка и диагностика

### Включение детального логирования

```typescript
// В development режиме
if (process.env.NODE_ENV === 'development') {
  performanceMonitor.startMonitoring()

  // Логирование всех операций
  window.__FILTER_DEBUG__ = true

  // Доступ к внутренним метрикам
  window.__filterMetrics__ = {
    monitor: performanceMonitor,
    testRunner: filterTestRunner,
    initializer: catalogFiltersInitializer
  }
}
```

### Анализ проблем производительности

```typescript
// Проверка узких мест
const report = performanceMonitor.getPerformanceReport()
if (report.slowOperations.length > 0) {
  console.group('🐌 Медленные операции:')
  report.slowOperations.forEach(op => {
    console.log(`${op.operation}: ${op.duration}ms (${op.impact})`)
  })
  console.groupEnd()
}

// Анализ использования памяти
if (report.memoryUsage > 10) {
  console.warn(`Высокое потребление памяти: ${report.memoryUsage}MB`)
  if (window.gc) window.gc() // Принудительная сборка мусора
}
```

### Профилирование операций

```typescript
// Детальное профилирование
const profiler = performanceMonitor.createProfiler('filter_application')
profiler.step('validation')
profiler.step('url_update')
profiler.step('dom_sync')
const result = profiler.finish()

console.log('Узкие места:', result.bottlenecks)
```

## 🚨 Решение проблем

### 1. Медленная работа

```bash
# Проверить metrics в консоли
performanceMonitor.logPerformanceReport()

# Запустить тесты производительности
filterTestRunner.runAllTests()

# Проверить Redis подключение
php artisan tinker
Cache::get('test')

# Увеличить timeout для команды прогрева
php artisan catalog:warmup-cache --timeout=300
```

### 2. Ошибки при инвалидации кэша

```php
// Проверить поддержку тегов
if (Cache::supportsTags()) {
    Cache::tags(['products'])->flush();
} else {
    // Fallback для драйверов без тегов
    Cache::flush();
}
```

### 3. Переполнение памяти Redis

```bash
# Очистить старые ключи кэша
redis-cli FLUSHDB

# Или через Laravel
php artisan cache:clear
```

### 4. Несоответствие данных в кэше

```bash
# Полная перестройка кэша фильтров
php artisan tinker
FilterCacheService::clearAllFiltersCache();
WarmupCatalogCache::handle();
```

## 🧪 Тестирование

### Автоматические тесты

```bash
# Запуск всех тестов фильтров
php artisan test --filter=Filter

# Тесты производительности AJAX
php artisan test --filter=CatalogFiltersAjaxTest

# Тесты генерации фильтров
php artisan test --filter=FilterGenerateCommandTest
```

### Frontend тестирование

```typescript
// Запуск всех тестов производительности
import { filterTestRunner } from './utils/FilterTestRunner'

const results = await filterTestRunner.runAllTests()
console.log(`${results.passedTests}/${results.totalTests} тестов пройдено`)
```

### Локальное тестирование производительности

```bash
# Запуск всех тестов производительности
npm run test:filters:performance

# Только тесты памяти
npm run test:filters:memory

# Бенчмарки на разных браузерах
npm run test:filters:cross-browser

# Генерация отчета
npm run performance:report
```

## 📊 Мониторинг системы

### Диагностика фильтров

```bash
# Проверка состояния фильтров
php artisan filters:diagnose

# Статистика кэша
php artisan cache:stats filters

# Информация о кэше товаров
php artisan tinker
$service = app(ProductCacheService::class);
$info = $service->getCacheInfo();
print_r($info);
```

### Мониторинг производительности

```php
// Рекомендуемые настройки Redis
// redis.conf
maxmemory 2gb
maxmemory-policy allkeys-lru
save 900 1
save 300 10
timeout 300
```

```php
// Рекомендуемые настройки Laravel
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

3. **Используйте умную генерацию** фильтров:
   ```bash
   php artisan filters:generate --mode=smart --sync-groups
   ```

4. **Регулярно проверяйте производительность**:
   ```typescript
   performanceMonitor.startMonitoring()
   setInterval(() => {
     const report = performanceMonitor.getPerformanceReport()
     if (report.slowOperations.length > 0) {
       console.warn('Обнаружены медленные операции:', report.slowOperations)
     }
   }, 60000)
   ```

### ❌ Чего избегать

- **Не используйте** `--force` без необходимости
- **Не прогревайте** кэш слишком часто (не чаще раза в час)
- **Не включайте** debug режим в продакшене
- **Не игнорируйте** предупреждения производительности
- **Не забывайте** очищать кэш после обновления структуры БД

## 🔧 Интеграция с новыми компонентами

### Добавление нового типа фильтра

1. **Обновите enum FilterType**:
   ```php
   enum FilterType {
       case SELECT;
       case RANGE;
       case GROUP;
       case NEW_TYPE; // Добавить новый тип
   }
   ```

2. **Расширьте FilterTypeResolver**:
   ```php
   public function resolveFilterType(ProductAttribute $attribute): FilterType {
       // Добавить логику определения нового типа
   }
   ```

3. **Обновите Blade компонент**:
   ```blade
   @if($filter['type'] === 'new_type')
       {{-- Новая разметка --}}
   @endif
   ```

4. **Добавьте обработку в JavaScript**:
   ```typescript
   handleNewTypeFilter(filterElement: HTMLElement) {
       // Логика обработки нового типа
   }
   ```

### Добавление нового режима генерации

1. **Расширьте FilterGenerationMode**:
   ```php
   enum FilterGenerationMode {
       case SMART;
       case DIRECT;
       case HUNDRED_PERCENT;
       case AGGREGATED;
       case NEW_MODE; // Добавить новый режим
   }
   ```

2. **Обновите FilterGenerationService**:
   ```php
   private function generateWithNewMode(Category $category, FilterGenerationOptions $options): array {
       // Логика нового режима генерации
   }
   ```

## 📞 Техническая поддержка

При возникновении проблем:

1. **Проверьте логи**: `storage/logs/laravel.log`
2. **Запустите диагностику**: `php artisan filters:diagnose`
3. **Проверьте метрики**: `performanceMonitor.getPerformanceReport()`
4. **Протестируйте AJAX**: откройте Network панель в DevTools
5. **Проверьте кэш**: `php artisan cache:stats`