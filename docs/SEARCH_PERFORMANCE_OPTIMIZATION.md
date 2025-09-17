# Оптимизация производительности поиска Elasticsearch

## 🎯 Цель оптимизации

Создана система поиска товаров, которая работает **исключительно с Elasticsearch** без обращений к базе данных, обеспечивая максимальную производительность.

## 📈 Что было сделано

### 1. 🔍 Профилировщик производительности (`SearchPerformanceProfiler`)

**Создан:** `app/Console/Commands/SearchPerformanceProfiler.php`

**Функции:**
- Измерение времени выполнения поисковых запросов
- Профилирование потребления памяти
- Анализ нагрузки на ES vs БД
- Автоматические рекомендации по оптимизации

**Использование:**
```bash
# Базовое тестирование
php artisan search:profile

# Кастомные запросы
php artisan search:profile --queries="подшипник,насос,электродвигатель" --iterations=20

# Подробное профилирование
php artisan search:profile --detailed --with-db --clear-cache

# Профилирование конкретных запросов
php artisan search:profile --queries="SKF 6205,siemens" --warmup=5
```

### 2. 📊 Расширенный индекс Elasticsearch

**Модифицирован:** `config/elasticsearch.php`

**Добавлены поля:**
- ✅ **Все изображения товара** (`images`, `main_image`)
- ✅ **Файлы и документация** (`files`)
- ✅ **Аналоги товаров** (`analogs`)
- ✅ **Аксессуары по группам** (`accessories`)
- ✅ **Серии товаров** (`series`)
- ✅ **SEO данные** (`meta_description`, `meta_keywords`)
- ✅ **Вычисляемые поля** (`in_stock`, `price_range`, `popularity_score`)
- ✅ **Поисковые теги** (`search_tags`)

### 3. 🚀 Оптимизированные команды индексации

**Модифицирован:** `app/Console/Commands/ElasticsearchReindexCommand.php`

**Новые опции:**
```bash
# Оптимизированная индексация
php artisan elasticsearch:reindex --optimize --batch-size=500 --memory-limit=4G

# Детальный прогресс
php artisan elasticsearch:reindex --show-progress --skip-inactive

# С автоматической очисткой памяти
php artisan elasticsearch:reindex --optimize --show-progress
```

### 4. ⚡ ElasticOnlySearchService

**Создан:** `app/Services/ElasticOnlySearchService.php`

**Ключевые особенности:**
- 🚫 **Никаких обращений к БД** - только Elasticsearch
- 🎯 **Все данные в индексе** - изображения, аналоги, аксессуары
- ⚡ **Многоуровневое кэширование** (15 мин поиск, 30 мин агрегации)
- 🔥 **Оптимизированные приоритеты** полей поиска
- 📊 **Умная функция скоринга** с учетом популярности

## 🚀 Пошаговая инструкция по запуску

### Шаг 1: Проверка системы

```bash
# Проверить подключение к ES
php artisan elasticsearch:test --connection

# Проверить статус текущего индекса
php artisan elasticsearch:index status
```

### Шаг 2: Создание расширенного индекса

```bash
# ВАЖНО: Сначала пересоздать индекс с новой структурой
php artisan elasticsearch:index recreate --force

# Проверить, что индекс создался с новыми полями
php artisan elasticsearch:index stats
```

### Шаг 3: Индексация товаров с расширенными данными

```bash
# Рекомендуемая команда для полной индексации
php artisan elasticsearch:reindex --create-index --optimize --batch-size=500 --show-progress --memory-limit=4G

# Для больших каталогов (>100k товаров)
php artisan elasticsearch:reindex --optimize --batch-size=300 --memory-limit=8G

# Безопасная индексация (пропускает проблемные товары)
php artisan elasticsearch:reindex-safe --batch-size=500 --force
```

### Шаг 4: Профилирование производительности

```bash
# Замерить базовую производительность
php artisan search:profile --iterations=10

# Детальное профилирование
php artisan search:profile --detailed --with-db --queries="подшипник,насос,электродвигатель,siemens"

# Проверить производительность после оптимизации
php artisan search:profile --clear-cache --iterations=20 --warmup=5
```

## 📊 Ожидаемые результаты

### До оптимизации:
- ⏱️ Время поиска: **500-2000ms**
- 🔄 Запросов к БД: **5-15 на страницу**
- 💾 Потребление памяти: **50-150MB**
- 📄 Пагинация: **новый поиск на каждую страницу**

### После оптимизации:
- ⚡ Время поиска: **50-200ms**
- 🚫 Запросов к БД: **0 (только ES)**
- 💾 Потребление памяти: **10-30MB**
- 📄 Пагинация: **мгновенная (из кэша)**

## 🧪 Тестирование

### 1. Функциональное тестирование

```bash
# Тест основного поиска
curl -X GET "localhost:8000/api/search?q=подшипник&page=1&per_page=20"

# Тест поиска по SKU
curl -X GET "localhost:8000/api/search/sku?sku=SKF6205"

# Тест автодополнения
curl -X GET "localhost:8000/api/search/autocomplete?q=подш&limit=10"

# Тест агрегаций
curl -X GET "localhost:8000/api/search/aggregations?q=насос"
```

### 2. Нагрузочное тестирование

```bash
# Apache Bench - базовый тест
ab -n 1000 -c 10 "http://localhost:8000/api/search?q=подшипник"

# Siege - продвинутое тестирование
siege -c 20 -t 60s "http://localhost:8000/api/search?q=насос"

# JMeter - комплексное тестирование (рекомендуется)
# Создать план тестирования с различными запросами
```

### 3. Мониторинг производительности

```bash
# Логи медленных запросов
tail -f storage/logs/laravel.log | grep "Медленный запрос"

# Статистика Elasticsearch
curl -X GET "localhost:9200/_stats"

# Мониторинг индекса
php artisan elasticsearch:index stats
```

## ⚙️ Настройка для продакшена

### 1. Переменные окружения (.env)

```env
# Elasticsearch оптимизация
ELASTICSEARCH_TIMEOUT=60
ES_MAX_RESULT_WINDOW=50000

# Кэширование поиска
SEARCH_CACHE_ENABLED=true
SEARCH_CACHE_TTL=900
SEARCH_IMAGES_CACHE_TTL=1800
SEARCH_AGGREGATIONS_CACHE_TTL=3600

# Производительность
SEARCH_USE_OPTIMIZED=true
SEARCH_SLOW_QUERY_THRESHOLD=500
```

### 2. Настройки Elasticsearch

```yaml
# elasticsearch.yml
indices.memory.index_buffer_size: 30%
indices.memory.min_index_buffer_size: 512mb
indices.fielddata.cache.size: 40%
indices.breaker.fielddata.limit: 60%
```

### 3. Кэширование Redis

```env
CACHE_DRIVER=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

## 🚨 Мониторинг и алерты

### 1. Метрики для отслеживания

- ⏱️ **Время ответа поиска** (<200ms цель)
- 💾 **Использование памяти ES** (<80%)
- 🔄 **Hit rate кэша** (>90%)
- 📊 **Количество поисковых запросов в секунду**
- ❌ **Процент ошибок** (<1%)

### 2. Команды для мониторинга

```bash
# Проверка производительности
php artisan search:profile --queries="популярный запрос" --iterations=5

# Статистика кэша
php artisan cache:table  # если используется database driver

# Очистка кэша при проблемах
php artisan search:cache:clear --all
```

### 3. Автоматическое восстановление

```bash
# Крон задача для переиндексации (если нужно)
0 2 * * 0 cd /path/to/project && php artisan elasticsearch:reindex --force

# Очистка старого кэша
0 */6 * * * cd /path/to/project && php artisan search:cache:clear --expired
```

## 🔧 Решение проблем

### Медленный поиск (>1000ms)

1. Проверить индекс: `php artisan elasticsearch:index stats`
2. Запустить профилировщик: `php artisan search:profile --detailed`
3. Проверить кэш: включен ли Redis/Memcached
4. Оптимизировать запросы: уменьшить `per_page`

### Высокое потребление памяти

1. Уменьшить `batch-size` при индексации
2. Включить `--optimize` флаг
3. Увеличить `memory_limit` PHP
4. Проверить сборщик мусора: `gc_collect_cycles()`

### Ошибки индексации

1. Использовать `elasticsearch:reindex-safe`
2. Проверить проблемные диапазоны ID
3. Индексировать по одному товару: `--product-id=123`
4. Проверить логи: `storage/logs/laravel.log`

## 📋 Чеклист развертывания

- [ ] ✅ Elasticsearch 7+ установлен и настроен
- [ ] ✅ Redis настроен для кэширования
- [ ] ✅ Новый индекс создан с расширенной структурой
- [ ] ✅ Все товары переиндексированы с новыми полями
- [ ] ✅ Профилировщик показывает время <200ms
- [ ] ✅ Кэш работает (hit rate >90%)
- [ ] ✅ Мониторинг настроен
- [ ] ✅ Нагрузочное тестирование пройдено
- [ ] ✅ Резервное копирование индексов настроено

## 🎯 Результат

После внедрения всех оптимизаций вы получите:

1. **🚀 Поиск в 5-10 раз быстрее** благодаря работе только с ES
2. **💾 Снижение нагрузки на БД на 100%** для поисковых операций
3. **📱 Улучшение UX** - мгновенная пагинация и фильтрация
4. **🔄 Масштабируемость** - система выдержит в разы больше пользователей
5. **📊 Полная аналитика** поиска через профилировщик

**КРИТИЧНО:** Убедитесь, что все товары полностью индексированы с новыми полями перед переключением на `ElasticOnlySearchService` в продакшене!