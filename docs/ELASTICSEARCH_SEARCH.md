# Система поиска на Elasticsearch

## Обзор

Система поиска интернет-магазина построена на Elasticsearch 9.1 и обеспечивает быстрый и релевантный поиск товаров с приоритизацией полей согласно требованиям: **id → sku → name → description**.

## Архитектура

### Основные компоненты

1. **ElasticsearchService** - базовый сервис для работы с Elasticsearch
2. **ProductIndexer** - сервис для индексации товаров
3. **ProductSearchService** - сервис поиска с оптимизированными запросами
4. **SearchController** - API контроллер для поиска
5. **ProductObserver** - автоматическая синхронизация изменений товаров

### Приоритеты полей поиска

Система использует следующие приоритеты (boost values):

- **id**: 100.0 - наивысший приоритет
- **sku.keyword**: 60.0 - точное совпадение SKU
- **sku**: 50.0 - частичное совпадение SKU
- **sku.autocomplete**: 40.0 - автодополнение SKU
- **name.keyword**: 25.0 - точное совпадение названия
- **name**: 20.0 - частичное совпадение названия
- **name.autocomplete**: 15.0 - автодополнение названия
- **manufacturer**: 10.0 - производитель
- **categories.name**: 8.0 - категории
- **description**: 5.0 - описание товара
- **attributes.value**: 3.0 - значения атрибутов

## Настройка

### Переменные окружения (.env)

```env
ELASTICSEARCH_HOST=elasticsearch
ELASTICSEARCH_PORT=9200
ELASTICSEARCH_SCHEME=http
ELASTICSEARCH_USER=elastic
ELASTICSEARCH_PASS='dvUa*xXp66VCbr'
ELASTICSEARCH_INDEX_PREFIX=industriation_
ELASTICSEARCH_TIMEOUT=30
```

### Конфигурация индекса

Конфигурация находится в `config/elasticsearch.php` и включает:

- **Анализаторы**: русский морфологический анализ, SKU анализатор, автодополнение
- **Маппинг полей**: оптимизированное сопоставление типов данных
- **Настройки индекса**: количество шардов, реплик, размер окна результатов

## Установка и инициализация

### 1. Проверка подключения

```bash
php artisan elasticsearch:test --connection
```

### 2. Создание индекса

```bash
php artisan elasticsearch:index create
```

### 3. Индексация товаров

```bash
# Индексация всех активных товаров
php artisan elasticsearch:reindex --create-index

# Индексация конкретного товара
php artisan elasticsearch:reindex --product-id=123

# Индексация с настройкой размера пакета
php artisan elasticsearch:reindex --batch-size=500
```

## API Endpoints

### Основной поиск

```http
GET /api/search?q=поисковый+запрос&page=1&per_page=20
```

**Параметры:**
- `q` - поисковый запрос
- `page` - номер страницы (по умолчанию: 1)
- `per_page` - количество результатов на странице (по умолчанию: 20, максимум: 100)
- `sort` - сортировка (массив: `{"price": "asc", "name": "desc"}`)
- `filters` - фильтры (см. ниже)
- `include_inactive` - включать неактивные товары (по умолчанию: false)

**Фильтры:**
```json
{
  "filters": {
    "price_from": 1000,
    "price_to": 50000,
    "manufacturer": "Siemens",
    "category": 123,
    "categories": [123, 456],
    "in_stock": true,
    "is_featured": true
  }
}
```

**Сортировка:**
```json
{
  "sort": {
    "price": "asc",
    "name": "desc",
    "relevance": "desc",
    "views_count": "desc",
    "sales_count": "desc",
    "created_at": "desc"
  }
}
```

### Поиск по SKU

```http
GET /api/search/sku?sku=ABC123
```

Быстрый поиск товара по точному совпадению SKU.

### Автодополнение

```http
GET /api/search/autocomplete?q=поис&limit=10
```

Возвращает предложения для автодополнения поискового запроса.

### Похожие товары

```http
GET /api/search/similar/123?limit=5
```

Поиск товаров, похожих на товар с указанным ID.

### Агрегации для фильтров

```http
GET /api/search/aggregations?q=запрос&filters[category]=123
```

Возвращает агрегированные данные для построения фильтров:
- Список производителей
- Список категорий
- Статистика цен
- Ценовые диапазоны

## Консольные команды

### Управление индексами

```bash
# Создать индекс
php artisan elasticsearch:index create

# Пересоздать индекс (удалить и создать заново)
php artisan elasticsearch:index recreate --force

# Удалить индекс
php artisan elasticsearch:index delete --force

# Статус индекса
php artisan elasticsearch:index status

# Подробная статистика
php artisan elasticsearch:index stats
```

### Индексация товаров

```bash
# Переиндексация всех товаров
php artisan elasticsearch:reindex

# Переиндексация с созданием индекса
php artisan elasticsearch:reindex --create-index

# Переиндексация конкретного товара
php artisan elasticsearch:reindex --product-id=123

# Настройка размера пакета
php artisan elasticsearch:reindex --batch-size=1000

# Принудительная переиндексация без подтверждения
php artisan elasticsearch:reindex --force
```

### Тестирование

```bash
# Проверка подключения
php artisan elasticsearch:test --connection

# Тест поиска
php artisan elasticsearch:test "поисковый запрос"

# Тест поиска по SKU
php artisan elasticsearch:test --sku=ABC123

# Тест автодополнения
php artisan elasticsearch:test --autocomplete="поис"

# Тест поиска похожих товаров
php artisan elasticsearch:test --similar=123
```

## Автоматическая синхронизация

Система автоматически синхронизирует изменения товаров с Elasticsearch через обсервер `ProductObserver`:

- **Создание товара** - автоматическая индексация
- **Обновление товара** - переиндексация или удаление из индекса
- **Удаление товара** - удаление из индекса
- **Восстановление товара** - повторная индексация

## Оптимизация производительности

### Настройки индекса

1. **Количество шардов**: 1 (для небольших и средних каталогов)
2. **Количество реплик**: 0 (для разработки), 1+ (для продакшена)
3. **Размер окна результатов**: 10,000 документов
4. **Анализаторы**: оптимизированы для русского языка

### Рекомендации по использованию

1. **Пакетная индексация**: используйте размер пакета 500-2000 товаров
2. **Регулярное обновление**: настройте периодическую переиндексацию
3. **Мониторинг**: отслеживайте статистику через команду `stats`
4. **Кэширование**: результаты поиска можно кэшировать на уровне приложения

### Мониторинг

```bash
# Проверка статуса
php artisan elasticsearch:index status

# Подробная статистика
php artisan elasticsearch:index stats

# Тестирование производительности
php artisan elasticsearch:test "популярный запрос"
```

## Примеры использования

### JavaScript (Frontend)

```javascript
// Основной поиск
const searchProducts = async (query, filters = {}, page = 1) => {
  const params = new URLSearchParams({
    q: query,
    page: page,
    per_page: 20,
    ...filters
  });
  
  const response = await fetch(`/api/search?${params}`);
  return await response.json();
};

// Автодополнение
const getAutocomplete = async (query) => {
  const response = await fetch(`/api/search/autocomplete?q=${encodeURIComponent(query)}&limit=10`);
  return await response.json();
};

// Поиск по SKU
const findBySku = async (sku) => {
  const response = await fetch(`/api/search/sku?sku=${encodeURIComponent(sku)}`);
  return await response.json();
};
```

### PHP (Backend)

```php
use App\Services\ProductSearchService;

// Внедрение зависимости
public function __construct(private ProductSearchService $searchService) {}

// Поиск товаров
$results = $this->searchService->search(
    query: 'электродвигатель',
    filters: ['manufacturer' => 'Siemens', 'price_from' => 1000],
    sort: ['price' => 'asc'],
    page: 1,
    perPage: 20
);

// Поиск по SKU
$product = $this->searchService->searchBySku('ABC123');

// Автодополнение
$suggestions = $this->searchService->autocomplete('элект', 10);

// Похожие товары
$similar = $this->searchService->findSimilar(123, 5);
```

## Устранение неполадок

### Частые проблемы

1. **Не удается подключиться к Elasticsearch**
   - Проверьте настройки в `.env`
   - Убедитесь, что Elasticsearch запущен
   - Проверьте сетевую доступность

2. **Индекс не создается**
   - Проверьте права доступа пользователя Elasticsearch
   - Убедитесь в корректности конфигурации

3. **Товары не находятся**
   - Проверьте, что товары проиндексированы
   - Убедитесь, что товары активны (`is_active = true`)
   - Проверьте анализаторы для русского языка

4. **Медленный поиск**
   - Оптимизируйте размер результатов
   - Проверьте количество шардов
   - Рассмотрите возможность кэширования

### Логирование

Все операции с Elasticsearch логируются в стандартные логи Laravel:

```bash
# Просмотр логов
tail -f storage/logs/laravel.log | grep -i elasticsearch
```

## Масштабирование

### Для больших каталогов (100k+ товаров)

1. Увеличьте количество шардов до 3-5
2. Настройте репликацию для отказоустойчивости
3. Используйте кластер Elasticsearch
4. Оптимизируйте размер пакетов индексации
5. Настройте мониторинг производительности

### Кластерная конфигурация

```env
ELASTICSEARCH_HOST=es-node1,es-node2,es-node3
ELASTICSEARCH_PORT=9200
```

Система автоматически распределит нагрузку между узлами кластера.

