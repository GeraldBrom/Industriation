# Быстрый запуск системы поиска Elasticsearch

## 🚀 Быстрая установка

### 1. Проверьте настройки в .env
```env
ELASTICSEARCH_HOST=elasticsearch
ELASTICSEARCH_PORT=9200
ELASTICSEARCH_SCHEME=http
ELASTICSEARCH_USER=elastic
ELASTICSEARCH_PASS='dvUa*xXp66VCbr'
ELASTICSEARCH_INDEX_PREFIX=industriation_
ELASTICSEARCH_TIMEOUT=30
```

### 2. Проверьте подключение
```bash
php artisan elasticsearch:test --connection
```

### 3. Создайте индекс и проиндексируйте товары
```bash
# Создание индекса и индексация всех товаров одной командой
php artisan elasticsearch:reindex --create-index --force
```

### 4. Протестируйте поиск
```bash
# Тест поиска
php artisan elasticsearch:test "электродвигатель"

# Тест поиска по SKU
php artisan elasticsearch:test --sku=ABC123

# Тест автодополнения
php artisan elasticsearch:test --autocomplete="элект"
```

## 📡 API Endpoints

### Основной поиск товаров
```http
GET /api/search?q=электродвигатель&page=1&per_page=20
```

### Поиск по SKU
```http
GET /api/search/sku?sku=ABC123
```

### Автодополнение
```http
GET /api/search/autocomplete?q=элект&limit=10
```

### Похожие товары
```http
GET /api/search/similar/123?limit=5
```

### Фильтры и агрегации
```http
GET /api/search/aggregations?q=двигатель
```

## 🔧 Основные команды

```bash
# Управление индексом
php artisan elasticsearch:index create          # Создать индекс
php artisan elasticsearch:index recreate --force # Пересоздать индекс
php artisan elasticsearch:index status          # Статус индекса
php artisan elasticsearch:index stats           # Подробная статистика

# Индексация товаров
php artisan elasticsearch:reindex               # Переиндексировать все товары
php artisan elasticsearch:reindex --product-id=123 # Конкретный товар
php artisan elasticsearch:reindex --batch-size=500  # Настройка размера пакета

# Тестирование
php artisan elasticsearch:test --connection     # Проверка подключения
php artisan elasticsearch:test "поисковый запрос" # Тест поиска
```

## 📊 Приоритеты полей поиска

Система использует следующие приоритеты согласно требованиям:

1. **ID** (100.0) - наивысший приоритет
2. **SKU** (50.0-60.0) - артикул товара
3. **Name** (15.0-25.0) - название товара  
4. **Description** (5.0) - описание товара

## ⚡ Примеры использования

### JavaScript (Frontend)
```javascript
// Поиск товаров
const response = await fetch('/api/search?q=электродвигатель&page=1');
const data = await response.json();

// Автодополнение
const suggestions = await fetch('/api/search/autocomplete?q=элект');
```

### PHP (Backend)
```php
use App\Services\ProductSearchService;

$searchService = app(ProductSearchService::class);

// Поиск с фильтрами
$results = $searchService->search(
    query: 'двигатель',
    filters: ['price_from' => 1000, 'in_stock' => true],
    page: 1,
    perPage: 20
);
```

## 🔄 Автоматическая синхронизация

Система автоматически синхронизирует изменения товаров:
- ✅ Создание товара → автоматическая индексация
- ✅ Обновление товара → переиндексация
- ✅ Удаление товара → удаление из индекса

## 🛠️ Устранение неполадок

### Проблема: "Не удается подключиться к Elasticsearch"
```bash
# Проверьте статус Elasticsearch
curl http://elasticsearch:9200/_cluster/health

# Проверьте настройки в .env
php artisan config:clear
```

### Проблема: "Товары не находятся"
```bash
# Проверьте индекс
php artisan elasticsearch:index status

# Переиндексируйте товары
php artisan elasticsearch:reindex --force
```

### Проблема: "Медленный поиск"
```bash
# Проверьте статистику
php artisan elasticsearch:index stats

# Оптимизируйте размер результатов
# Используйте фильтры для уменьшения выборки
```

## 📈 Мониторинг

```bash
# Статус системы
php artisan elasticsearch:test --connection

# Статистика индекса
php artisan elasticsearch:index stats

# Тестирование производительности
time php artisan elasticsearch:test "популярный запрос"
```

## 🎯 Готово!

Ваша система поиска настроена и готова к использованию. 

Для подробной документации см. `docs/ELASTICSEARCH_SEARCH.md`

Примеры использования см. в `examples/search_usage_example.php`

