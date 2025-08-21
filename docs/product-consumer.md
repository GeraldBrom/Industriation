# Consumer продуктов Industriation-back

## Обзор

Consumer система для обработки событий продуктов, поступающих из CMS Public через RabbitMQ. Поддерживает высокопроизводительную обработку больших объемов данных с автоматическим масштабированием через Supervisor.

## Архитектура Consumer'а

```
RabbitMQ Queues                 Consumer Process              Database
┌─────────────────┐            ┌─────────────────┐           ┌──────────────┐
│ product.created │ ──────────→│ ConsumeProduct  │ ────────→ │ products     │
│ product.updated │            │ EventsCommand   │           │ table        │
│ product.created.│            │                 │           │              │
│ batch           │            │ ↓               │           │ product_     │
│ product.updated.│            │ ProcessProducts │           │ attribute_   │
│ batch           │            │ BatchJob        │           │ values       │
│ product.deleted │            │                 │           │ table        │
└─────────────────┘            └─────────────────┘           └──────────────┘
```

## Компоненты

### 1. ConsumeProductEventsCommand

Основной consumer, который:
- Слушает все очереди продуктов
- Обрабатывает сообщения батчами
- Мониторит память и производительность
- Поддерживает graceful shutdown

### 2. ProcessProductsBatchJob

Обрабатывает батчи продуктов:
- Разбивает большие батчи на отдельные задачи
- Обеспечивает fault tolerance
- Логирует статистику обработки

### 3. ProcessProductJob

Обрабатывает отдельные продукты с учетом специфики industriation-back:
- Создание новых продуктов (маппинг полей из CMS Public)
- Обновление существующих
- Удаление продуктов
- Синхронизация атрибутов (адаптация под структуру industriation-back)
- Обработка S3 изображений

#### Маппинг полей CMS Public → Industriation-back:
- `product_id` → `id`
- `manufacturer_id` → `manufacturer_id`
- `series_id` → `series_id`  
- `quantity_class` → `quantity`
- `image` → `main_image` (с обработкой S3 URL)
- `status` → `status` + `is_active`

## Supervisor конфигурация

### Обычный режим (4 воркера)

```ini
[program:rabbitmq-products]
command=/usr/local/bin/php artisan rabbitmq:consume-product-events --timeout=7200 --sleep=2 --batch-size=50 --memory=2048 --max-jobs=1000 --silent --summary
numprocs=4
autostart=true
```

**Характеристики:**
- 4 процесса × 2GB RAM
- Batch size: 50
- Timeout: 2 часа
- Max jobs: 1000 на процесс

### TURBO режим (8 воркеров)

```ini
[program:rabbitmq-products-turbo]
command=/usr/local/bin/php artisan rabbitmq:consume-product-events --timeout=14400 --sleep=1 --batch-size=100 --memory=4096 --max-jobs=2000 --silent --summary
numprocs=8
autostart=false
```

**Характеристики:**
- 8 процессов × 4GB RAM
- Batch size: 100
- Timeout: 4 часа
- Max jobs: 2000 на процесс

## Управление Consumer'ами

### Обычные операции

```bash
# Статус всех consumer'ов
supervisorctl status | grep rabbitmq-products

# Перезапуск обычных воркеров
supervisorctl restart rabbitmq-products:*

# Просмотр логов
tail -f /var/log/rabbitmq-products-*.log
```

### Переключение в TURBO режим

```bash
# 1. Остановка обычных воркеров
supervisorctl stop rabbitmq-products:*

# 2. Запуск TURBO воркеров
supervisorctl start rabbitmq-products-turbo:*

# 3. Проверка статуса
supervisorctl status | grep rabbitmq-products
```

### Возврат в обычный режим

```bash
# 1. Остановка TURBO воркеров
supervisorctl stop rabbitmq-products-turbo:*

# 2. Запуск обычных воркеров
supervisorctl start rabbitmq-products:*
```

## Мониторинг и логирование

### Ключевые метрики

Consumer предоставляет следующие метрики:

- **Обработано заданий** - общее количество
- **Скорость обработки** - заданий/сек
- **Использование памяти** - текущее/пик
- **Статистика по очередям** - количество по типам

### Логи

Структура логов:
```
/var/log/
├── rabbitmq-products-00.log           # Обычный режим
├── rabbitmq-products-01.log
├── rabbitmq-products-02.log
├── rabbitmq-products-03.log
├── rabbitmq-products-turbo-00.log     # TURBO режим
├── rabbitmq-products-turbo-01.log
└── ...
```

### Пример лога обработки

```
[2024-01-15 10:30:00] INFO: Processing products batch job
{
  "products_count": 100,
  "event_type": "created",
  "processed": 98,
  "errors": 2,
  "execution_time": 15.5,
  "memory_usage": "256MB"
}
```

## Производительность

### Пропускная способность

| Режим     | Воркеров | Batch Size | Продуктов/мин | RAM Usage |
|-----------|----------|------------|---------------|-----------|
| Обычный   | 4        | 50         | 500-800       | 8GB       |
| TURBO     | 8        | 100        | 1500-2500     | 32GB      |

### Оптимизация

Для максимальной производительности:

1. **Настройка батчей**
   - Увеличивайте batch-size для больших объемов
   - Мониторьте память при увеличении

2. **Масштабирование воркеров**
   - Добавляйте воркеров при высокой нагрузке
   - Учитывайте ограничения БД

3. **База данных**
   - Используйте индексы на часто обновляемых полях
   - Оптимизируйте запросы атрибутов

## Обработка ошибок

### Типы ошибок

1. **Ошибки валидации данных**
   - Некорректный формат сообщения
   - Отсутствующие обязательные поля
   - **Действие**: Сообщение отклоняется, логируется

2. **Ошибки БД**
   - Нарушения constraints
   - Недоступность БД
   - **Действие**: Retry с exponential backoff

3. **Ошибки памяти**
   - Превышение лимита
   - **Действие**: Graceful shutdown воркера

### Retry механизм

Consumer использует встроенный retry механизм Laravel:
- 3 попытки для каждого сообщения
- Exponential backoff: 30s, 60s, 120s
- Failed jobs сохраняются в отдельную таблицу

## Мониторинг очередей

### RabbitMQ команды

```bash
# Статус всех очередей продуктов
rabbitmqctl list_queues name messages consumers | grep product

# Детальная информация об очереди
rabbitmqctl list_queues name messages consumers message_stats

# Очистка очереди (ОСТОРОЖНО!)
rabbitmqctl purge_queue product.created.batch
```

### Алерты

Настройте мониторинг для:
- Размер очереди > 10000 сообщений
- Количество consumer'ов = 0
- Высокая частота ошибок
- Использование памяти > 90%

## Безопасность

### Принципы

1. **Изоляция процессов** - каждый воркер в отдельном процессе
2. **Лимиты ресурсов** - memory и time limits
3. **Валидация данных** - проверка всех входящих сообщений
4. **Логирование** - все операции логируются

### Рекомендации

- Регулярно мониторьте логи на подозрительную активность
- Используйте отдельного пользователя для consumer'ов
- Ограничивайте доступ к RabbitMQ
- Регулярно обновляйте зависимости

## Устранение неисправностей

### Проблема: Consumer не обрабатывает сообщения

1. Проверьте статус: `supervisorctl status`
2. Проверьте логи: `tail -f /var/log/rabbitmq-products-*.log`
3. Проверьте RabbitMQ: `rabbitmqctl list_queues`
4. Перезапустите: `supervisorctl restart rabbitmq-products:*`

### Проблема: Высокое потребление памяти

1. Уменьшите batch-size
2. Уменьшите max-jobs
3. Проверьте на memory leaks в коде
4. Перезапустите воркеры

### Проблема: Медленная обработка

1. Увеличьте количество воркеров
2. Увеличьте batch-size
3. Проверьте производительность БД
4. Оптимизируйте индексы

### Проблема: Ошибки обработки

1. Проверьте формат сообщений
2. Проверьте доступность БД
3. Проверьте логи Laravel
4. Проверьте failed_jobs таблицу