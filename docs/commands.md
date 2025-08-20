# Консольные команды Industriation Back

Этот документ описывает все доступные консольные команды для Industriation Back, аналогичные командам в CMS Public.

## Команды синхронизации

### 1. Проверка статуса синхронизации - `sync:status`

Получение статуса системы синхронизации и RabbitMQ.

```bash
php artisan sync:status [опции]
```

**Параметры:**
- `--type=all` - Тип синхронизации (attributes|attribute-groups|categories|products|all)
- `--detailed` - Показать детальную информацию
- `--json` - Вывести в формате JSON
- `--watch` - Мониторить статус в реальном времени
- `--connection=rabbitmq` - Подключение к очереди

**Примеры:**
```bash
# Общий статус
docker exec industriation-back-app php artisan sync:status

# Статус атрибутов
docker exec industriation-back-app php artisan sync:status --type=attributes

# Статус товаров
docker exec industriation-back-app php artisan sync:status --type=products

# Детальная информация
docker exec industriation-back-app php artisan sync:status --detailed

# Вывод в JSON
docker exec industriation-back-app php artisan sync:status --json

# Мониторинг в реальном времени
docker exec industriation-back-app php artisan sync:status --watch
```

### 2. Остановка синхронизации - `sync:stop`

Остановка текущей синхронизации и очистка очередей.

```bash
php artisan sync:stop [опции]
```

**Параметры:**
- `--type=all` - Тип синхронизации для остановки (attributes|attribute-groups|categories|products|all)
- `--force` - Принудительная остановка без подтверждения
- `--timeout=60` - Таймаут ожидания в секундах
- `--clear-cache` - Очистить кэш синхронизации
- `--restart-workers` - Перезапустить воркеры после остановки
- `--user-id=1` - ID пользователя для логирования
- `--connection=rabbitmq` - Подключение к очереди

**Примеры:**
```bash
# Остановка всех типов синхронизации
docker exec industriation-back-app php artisan sync:stop --type=all

# Принудительная остановка атрибутов
docker exec industriation-back-app php artisan sync:stop --type=attributes --force

# Остановка товаров
docker exec industriation-back-app php artisan sync:stop --type=products --force

# Остановка с очисткой кэша
docker exec industriation-back-app php artisan sync:stop --clear-cache --restart-workers
```

## RabbitMQ команды

### Тестирование подключения - `rabbitmq:test-connection`

Тестирование подключения к RabbitMQ и отправка тестового сообщения.

```bash
php artisan rabbitmq:test-connection [опции]
```

**Параметры:**
- `--connection=rabbitmq` - Подключение к очереди
- `--detailed` - Показать детальную информацию о подключении
- `--send-test` - Отправить тестовое сообщение
- `--queue=test` - Название очереди для тестового сообщения

**Примеры:**
```bash
# Простое тестирование
docker exec industriation-back-app php artisan rabbitmq:test-connection

# Детальная информация
docker exec industriation-back-app php artisan rabbitmq:test-connection --detailed

# Тестирование с отправкой сообщения
docker exec industriation-back-app php artisan rabbitmq:test-connection --send-test

# Отправка в конкретную очередь
docker exec industriation-back-app php artisan rabbitmq:test-connection --send-test --queue=attribute.created
```

## Consumer команды

### 1. Consumer для атрибутов - `rabbitmq:consume-attribute-events`

Consumer для обработки событий атрибутов из RabbitMQ.

```bash
docker exec industriation-back-app php artisan rabbitmq:consume-attribute-events [опции]
```

**Параметры:**
- `--timeout=0` - Таймаут в секундах
- `--connection=rabbitmq` - Подключение к очереди
- `--memory=512` - Лимит памяти в МБ
- `--sleep=1` - Время сна при отсутствии заданий
- `--batch-size=5` - Размер пакета для обработки
- `--max-jobs=0` - Максимальное количество заданий для обработки
- `--silent` - Отключить детальное логирование
- `--summary` - Показывать только итоговую статистику

### 2. Consumer для групп атрибутов - `rabbitmq:consume-attribute-group-events`

Consumer для обработки событий групп атрибутов из RabbitMQ.

```bash
php artisan rabbitmq:consume-attribute-group-events [опции]
```

**Параметры:** аналогичны `rabbitmq:consume-attribute-events`

### 3. Consumer для категорий - `rabbitmq:consume-category-events`

Consumer для обработки событий категорий из RabbitMQ.

```bash
docker exec industriation-back-app php artisan rabbitmq:consume-category-events [опции]
```

**Параметры:** аналогичны `rabbitmq:consume-attribute-events`

### 4. Consumer для товаров - `rabbitmq:consume-product-events`

Consumer для обработки событий товаров из RabbitMQ.

```bash
docker exec industriation-back-app php artisan rabbitmq:consume-product-events [опции]
```

**Параметры:**
- `--timeout=0` - Таймаут в секундах
- `--connection=rabbitmq` - Подключение к очереди
- `--memory=1024` - Лимит памяти в МБ (увеличен для товаров)
- `--sleep=2` - Время сна при отсутствии заданий
- `--batch-size=10` - Размер пакета для обработки
- `--max-jobs=0` - Максимальное количество заданий для обработки
- `--silent` - Отключить детальное логирование
- `--summary` - Показывать только итоговую статистику

## Доступные очереди

В Industriation Back используются следующие очереди:

### Атрибуты
- `attribute.created` - Создание атрибутов
- `attribute.updated` - Обновление атрибутов
- `attribute.created.batch` - Пакетное создание атрибутов
- `attribute.updated.batch` - Пакетное обновление атрибутов
- `attribute.deleted` - Удаление атрибутов

### Группы атрибутов
- `attribute-group.created` - Создание групп атрибутов
- `attribute-group.updated` - Обновление групп атрибутов
- `attribute-group.created.batch` - Пакетное создание групп атрибутов
- `attribute-group.updated.batch` - Пакетное обновление групп атрибутов
- `attribute-group.deleted` - Удаление групп атрибутов

### Категории
- `category.created` - Создание категорий
- `category.updated` - Обновление категорий
- `category.created.batch` - Пакетное создание категорий
- `category.updated.batch` - Пакетное обновление категорий
- `category.deleted` - Удаление категорий

### Товары
- `product.created` - Создание товаров
- `product.updated` - Обновление товаров
- `product.created.batch` - Пакетное создание товаров
- `product.updated.batch` - Пакетное обновление товаров
- `product.deleted` - Удаление товаров

## Пример скрипта для очистки системы

```bash
#!/bin/bash

echo "1. Остановка всех процессов..."
docker exec industriation-back-app php artisan sync:stop --force --timeout=60

echo "2. Перезапуск RabbitMQ..."
docker compose restart rabbitmq

echo "3. Очистка кэша..."
docker exec industriation-back-app php artisan cache:clear
docker exec industriation-back-app php artisan config:clear

echo "4. Перезапуск queue workers..."
supervisorctl restart all

echo "5. Проверка статуса..."
docker exec industriation-back-app php artisan sync:status
```

## Логирование

Все команды записывают логи в стандартные файлы Laravel:
- `storage/logs/laravel.log` - Основные логи
- Каналы логирования настраиваются в `config/logging.php`

## Мониторинг

Для мониторинга работы команд используйте:
- `sync:status --watch` - Мониторинг в реальном времени
- `rabbitmq:test-connection --detailed` - Проверка подключения
- Логи приложения для детального анализа

## Автоматизация

Для автоматизации процессов добавьте команды в crontab:

```bash
# Проверка статуса каждые 5 минут
*/5 * * * * cd /path/to/industriation-back && php artisan sync:status > /dev/null 2>&1

# Очистка кэша каждый час
0 * * * * cd /path/to/industriation-back && php artisan cache:clear > /dev/null 2>&1
```

## Опции логирования

Все consumer команды поддерживают опции для управления логированием:

### Опции командной строки

- `--silent` - отключает детальное логирование (только ошибки и краткая статистика)
- `--summary` - показывает только итоговую статистику обработки

### Примеры использования

#### Тихий режим (минимум логов)
```bash
php artisan rabbitmq:consume-attribute-events --silent
php artisan rabbitmq:consume-attribute-group-events --silent
php artisan rabbitmq:consume-category-events --silent
php artisan rabbitmq:consume-product-events --silent
```

#### Только итоговая статистика
```bash
php artisan rabbitmq:consume-attribute-events --summary
php artisan rabbitmq:consume-attribute-group-events --summary
php artisan rabbitmq:consume-category-events --summary
php artisan rabbitmq:consume-product-events --summary
```

#### Комбинированный режим (самый тихий)
```bash
php artisan rabbitmq:consume-attribute-events --silent --summary
php artisan rabbitmq:consume-attribute-group-events --silent --summary
php artisan rabbitmq:consume-category-events --silent --summary
php artisan rabbitmq:consume-product-events --silent --summary
```

## Конфигурация Supervisor

Рекомендованная конфигурация для production в `supervisord.conf`:

```ini
[program:rabbitmq-attributes]
command=/usr/local/bin/php artisan rabbitmq:consume-attribute-events --timeout=0 --memory=512 --silent --summary

[program:rabbitmq-attribute-groups]
command=/usr/local/bin/php artisan rabbitmq:consume-attribute-group-events --timeout=0 --memory=512 --silent --summary

[program:rabbitmq-categories]
command=/usr/local/bin/php artisan rabbitmq:consume-category-events --timeout=0 --batch-size=5 --sleep=1 --max-jobs=500 --silent --summary

[program:rabbitmq-products]
command=/usr/local/bin/php artisan rabbitmq:consume-product-events --timeout=0 --memory=1024 --sleep=2 --silent --summary
```

## Рекомендации

- **Production**: используйте `--silent --summary` для минимума логов
- **Development**: используйте обычный режим или только `--summary`
- **Debug**: включите `APP_DEBUG=true` для максимальной детализации
- **Мониторинг**: логи ошибок остаются подробными для диагностики

## Структура проекта

Команды RabbitMQ расположены в:
```
app/Console/Commands/RabbitMQ/
├── ConsumeAttributeEventsCommand.php
├── ConsumeAttributeGroupEventsCommand.php
├── ConsumeCategoryEventsCommand.php
├── ConsumeProductEventsCommand.php
├── SyncStatusCommand.php
├── SyncStopCommand.php
└── TestConnectionCommand.php
```

Команды автоматически регистрируются Laravel через auto-discovery.
