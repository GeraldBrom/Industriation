# 🐳 Docker Setup для Industriation Backend

## Локальная разработка

### Быстрый старт

1. **Скопируйте переменные окружения:**
   ```bash
   cp env.example .env
   ```

2. **Отредактируйте `.env` файл** при необходимости

3. **Запустите контейнеры:**
   ```bash
   docker-compose up -d
   ```

4. **Установите зависимости (если нужно):**
   ```bash
   docker-compose exec industriation-back-app composer install
   ```

5. **Запустите миграции:**
   ```bash
   docker-compose exec industriation-back-app php artisan migrate
   ```

6. **Сгенерируйте ключ приложения:**
   ```bash
   docker-compose exec industriation-back-app php artisan key:generate
   ```

### Доступ к сервисам

- **API**: http://localhost:8081
- **Adminer (БД)**: http://localhost:8082
- **RabbitMQ Management**: http://localhost:15673 (admin/secret)

### Полезные команды

```bash
# Просмотр логов
docker-compose logs -f industriation-back-app

# Выполнение Artisan команд
docker-compose exec industriation-back-app php artisan tinker
docker-compose exec industriation-back-app php artisan queue:work

# Подключение к БД
docker-compose exec industriation-db mysql -u industriation -p industriation

# Перезапуск сервисов
docker-compose restart industriation-back-app

# Остановка всех сервисов
docker-compose down
```

## Продакшн (infra/)

Проект интегрирован в основную инфраструктуру через `infra/docker-compose.yml`.

### Доступ в продакшне

- **API**: https://industriation-back.nccn.ru
- **Локальное тестирование**: http://industriation-back.localhost

### Переменные окружения для продакшна

Добавьте в `.env` файл инфраструктуры:

```env
# Industriation Backend
INDUSTRIATION_DB_DATABASE=industriation
INDUSTRIATION_DB_USERNAME=industriation  
INDUSTRIATION_DB_PASSWORD=your_secure_password
```

### Deployment

1. **Билд и запуск из infra/**:
   ```bash
   cd ../infra
   docker-compose up -d industriation-back-app industriation-back-nginx
   ```

2. **Миграции в продакшне**:
   ```bash
   docker-compose exec industriation-back-app php artisan migrate --force
   ```

## Архитектура контейнеров

### Локальная разработка
```
industriation-back-nginx:8081  → industriation-back-app:9000
industriation-db:3307          ← Laravel App
industriation-redis:6380       ← Cache/Sessions  
industriation-rabbitmq:5673    ← Queue Jobs
industriation-adminer:8082     → industriation-db
```

### Продакшн (через Traefik)
```
traefik:443 → industriation-back-nginx:80 → industriation-back-app:9000
                                           ← shared-redis
                                           ← shared-rabbitmq  
                                           ← shared-mysql
```

## Особенности

- **Supervisor** для управления queue workers
- **Cron** для Laravel Scheduler
- **Redis** для кеширования и сессий [[memory:5249621]]
- **RabbitMQ** для очередей задач [[memory:5249621]]
- **Nginx** в качестве reverse proxy
- **Healthcheck** endpoints на `/health` и `/api/info`

## Troubleshooting

### Проблемы с правами доступа
```bash
docker-compose exec industriation-back-app chown -R www-data:www-data /var/www/storage
docker-compose exec industriation-back-app chmod -R 775 /var/www/storage
```

### Очистка кеша
```bash
docker-compose exec industriation-back-app php artisan cache:clear
docker-compose exec industriation-back-app php artisan config:clear
docker-compose exec industriation-back-app php artisan route:clear
```

### Перезапуск queue workers
```bash
docker-compose exec industriation-back-app php artisan queue:restart
```
