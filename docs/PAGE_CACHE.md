# Система кэширования страниц (Page Cache)

Система кэширования страниц для интернет-магазина industriation-back, которая кэширует снапшоты страниц с учетом URL и статуса авторизации пользователя.

## 📋 Возможности

- ✅ Кэширование GET/HEAD запросов для публичных API
- ✅ Уникальные ключи кэша для URL и статуса авторизации
- ✅ Различные TTL для разных типов страниц
- ✅ Поддержка тегов для селективной очистки кэша
- ✅ Исключение определенных путей из кэширования
- ✅ Статистика производительности кэша
- ✅ Прогрев кэша (cache warming)
- ✅ Debug режим с дополнительными заголовками

## 🚀 Быстрый старт

### 1. Конфигурация .env

Добавьте в ваш файл `.env`:

```env
# Включить/выключить кэширование страниц
PAGE_CACHE_ENABLED=true

# Драйвер кэша (оставьте пустым для использования default)
PAGE_CACHE_STORE=

# TTL по умолчанию в минутах
PAGE_CACHE_DEFAULT_TTL=60

# TTL для разных типов страниц
PAGE_CACHE_CATALOG_TTL=120    # 2 часа для каталога
PAGE_CACHE_CATEGORY_TTL=180   # 3 часа для категорий
PAGE_CACHE_PRODUCT_TTL=240    # 4 часа для товаров
PAGE_CACHE_MANUFACTURER_TTL=360  # 6 часов для производителей
PAGE_CACHE_SEARCH_TTL=30      # 30 минут для поиска
PAGE_CACHE_FILTERS_TTL=90     # 1.5 часа для фильтров

# Статистика
PAGE_CACHE_STATS_ENABLED=true
PAGE_CACHE_STATS_TTL_DAYS=30

# Debug режим (добавляет X-Cache-* заголовки)
PAGE_CACHE_DEBUG=false

# Cache Warming
PAGE_CACHE_WARMING_ENABLED=false
PAGE_CACHE_WARMING_CONCURRENT=3
```

### 2. Middleware уже подключен

Middleware автоматически применяется к следующим роутам:
- `/api/catalog/*` - все роуты каталога
- `/api/products/*` - публичные роуты товаров (только GET)
- `/api/manufacturers/*` - публичные роуты производителей (только GET)

## 🛠 Управление кэшем

### Artisan команды

```bash
# Посмотреть статистику кэша
php artisan page-cache stats

# Очистить весь кэш страниц
php artisan page-cache clear

# Очистить кэш по тегам
php artisan page-cache clear --tags=catalog,products

# Очистить кэш для конкретной страницы
php artisan page-cache clear --url=/api/catalog

# Показать список кэшированных страниц
php artisan page-cache list

# Прогреть кэш (если включено в конфиге)
php artisan page-cache warm
```

### Программно из кода

```php
use App\Services\PageCacheService;

// Inject сервис в контроллер/команду
public function __construct(private PageCacheService $pageCacheService) {}

// Очистить кэш по тегам
$this->pageCacheService->clearByTags(['catalog', 'products']);

// Очистить кэш для конкретной страницы
$this->pageCacheService->clearPage('/api/catalog/products/123');

// Получить статистику
$stats = $this->pageCacheService->getStats();
```

## 🔧 Настройка

### Исключение путей из кэширования

В `config/page_cache.php`:

```php
'exclude_paths' => [
    '/api/admin/*',
    '/api/auth/*', 
    '/api/user/*',
    '/api/cart/*',
    '/api/checkout/*',
    '/api/orders/*',
    // Добавьте свои пути
],
```

### Настройка типов страниц

В `config/page_cache.php` можно настроить TTL, теги и паттерны для разных типов страниц:

```php
'page_configs' => [
    'catalog' => [
        'ttl' => 120, // 2 часа
        'vary_by_auth' => true,
        'vary_by_lang' => true,
        'tags' => ['catalog', 'products'],
        'patterns' => ['/api/catalog', '/api/catalog/'],
    ],
    // ... другие типы
],
```

## 📊 Мониторинг

### Debug заголовки

При включении `PAGE_CACHE_DEBUG=true` в ответы добавляются заголовки:
- `X-Cache: HIT|MISS` - статус кэша
- `X-Cache-Date` - время кэширования
- `X-Cache-Key` - хеш ключа кэша
- `X-Cache-TTL` - TTL для данной страницы

### Статистика

```bash
php artisan page-cache stats
```

Покажет:
- Процент попаданий в кэш (Hit Rate)
- Количество чтений/записей/промахов
- Список недавно кэшированных страниц
- Конфигурацию для разных типов страниц

## 🔄 Интеграция с обновлением данных

### При обновлении товаров

```php
// В контроллере после обновления товара
use App\Services\PageCacheService;

public function update($id, PageCacheService $cacheService)
{
    // ... логика обновления товара
    
    // Очищаем связанный кэш
    $cacheService->clearByTags(['products', 'catalog']);
}
```

### При обновлении категорий

```php
// Очищаем кэш категорий
$cacheService->clearByTags(['categories', 'catalog']);
```

### Scheduled Tasks

В `routes/console.php` или в отдельной команде:

```php
// Очистка старого кэша каждый день
Schedule::command('page-cache clear')->daily();

// Прогрев кэша популярных страниц
Schedule::command('page-cache warm')->hourly();
```

## 🚨 Важные замечания

1. **Авторизация**: Кэш учитывает статус авторизации пользователя. Гости и авторизованные пользователи получают разные версии кэша.

2. **Query параметры**: Кэшируются только запросы с разрешенными параметрами: `page`, `per_page`, `sort`, `order`, `limit`.

3. **POST запросы**: НЕ кэшируются, только GET и HEAD.

4. **Административные роуты**: Автоматически исключены из кэширования.

5. **Redis рекомендуется**: Для лучшей производительности и поддержки тегов используйте Redis как драйвер кэша.

## ⚡ Производительность

Ожидаемый прирост производительности:
- **Каталог товаров**: 50-70% снижение времени ответа
- **Страницы товаров**: 60-80% снижение времени ответа
- **Категории**: 40-60% снижение времени ответа
- **Поиск**: 30-50% снижение времени ответа

## 🐛 Отладка

1. Включите `PAGE_CACHE_DEBUG=true`
2. Проверьте заголовки `X-Cache-*` в ответах
3. Используйте команду `php artisan page-cache stats` для мониторинга
4. Проверьте логи Laravel на предмет ошибок кэширования

## 📝 Логирование

Все операции с кэшем логируются в стандартный лог Laravel:
- Очистка кэша
- Ошибки кэширования
- Статистика производительности
