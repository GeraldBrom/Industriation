# 🛍️ Industriation E-commerce API

Полноценный REST API для интернет-магазина с архитектурой Domain-Driven Design (DDD).

## 📋 Обзор

### Функциональность
- 👤 **Управление пользователями** - регистрация, аутентификация, роли (admin/manager/customer)
- 🛍️ **Каталог товаров** - товары, категории, поиск, фильтрация
- 🛒 **Корзина покупок** - добавление, обновление, управление товарами
- 📦 **Система заказов** - оформление, отслеживание статуса, история
- 💳 **Платежи** - интеграция с ЮKassa, Сбербанк, статусы платежей
- 🏷️ **Категории** - иерархическая структура, управление

### Архитектура
- **DDD (Domain-Driven Design)** - чистая архитектура по доменам
- **Laravel Sanctum** - аутентификация через API токены
- **RabbitMQ** - асинхронная обработка событий и уведомлений
- **Redis** - кеширование данных и сессии
- **RESTful API** - стандартизированные HTTP методы и коды ответов

## 🚀 Быстрый старт

### 1. Запуск в Docker
```bash
cd industriation-back
cp env.example .env
docker-compose up -d
```

### 2. Первоначальная настройка
```bash
# Установка зависимостей
docker-compose exec industriation-back-app composer install

# Генерация ключа приложения
docker-compose exec industriation-back-app php artisan key:generate

# Миграции
docker-compose exec industriation-back-app php artisan migrate

# Создание админа
docker-compose exec industriation-back-app php artisan tinker
>>> App\Models\User::create(['name' => 'Admin', 'email' => 'admin@industriation.ru', 'password' => 'password', 'role' => 'admin']);
```

### 3. Доступ к API
- **Local**: http://localhost:8081/api
- **Swagger UI**: http://localhost:8081/docs (если настроено)
- **Production**: https://industriation-back.nccn.ru/api

## 🔐 Аутентификация

API использует **Bearer Token** аутентификацию через Laravel Sanctum.

### Получение токена
```bash
# Регистрация
curl -X POST http://localhost:8081/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Тест Пользователь",
    "email": "test@example.com", 
    "password": "password123",
    "password_confirmation": "password123"
  }'

# Вход в систему
curl -X POST http://localhost:8081/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "password123"
  }'
```

### Использование токена
```bash
curl -X GET http://localhost:8081/api/users/profile \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Content-Type: application/json"
```

## 👥 Система ролей

### Роли пользователей
- **👨‍💼 admin** - полный доступ ко всем операциям
- **👨‍💻 manager** - управление товарами и заказами  
- **🛍️ customer** - покупки в магазине

### Разрешения по ролям
| Операция | Admin | Manager | Customer |
|----------|-------|---------|----------|
| Управление пользователями | ✅ | ❌ | ❌ |
| Управление товарами | ✅ | ✅ | 👁️ |
| Управление заказами | ✅ | ✅ | 👤 |
| Корзина и покупки | ✅ | ✅ | ✅ |
| Просмотр статистики | ✅ | ✅ | ❌ |

*👁️ - только просмотр, 👤 - только свои данные*

## 📚 Основные эндпоинты

### Аутентификация
```
POST   /api/auth/register     # Регистрация
POST   /api/auth/login        # Вход
POST   /api/auth/logout       # Выход
GET    /api/auth/me           # Текущий пользователь
```

### Пользователи
```
GET    /api/users             # Список пользователей (admin/manager)
POST   /api/users             # Создание пользователя (admin)
GET    /api/users/{id}        # Получение пользователя
PUT    /api/users/{id}        # Обновление пользователя (admin)
DELETE /api/users/{id}        # Удаление пользователя (admin)
GET    /api/users/search      # Поиск пользователей
GET    /api/users/statistics  # Статистика пользователей
GET    /api/users/profile     # Мой профиль
```

### Товары и каталог
```
GET    /api/products          # Список товаров (публичный)
POST   /api/products          # Создание товара (admin/manager)
GET    /api/products/{id}     # Детали товара (публичный)
PUT    /api/products/{id}     # Обновление товара (admin/manager)
DELETE /api/products/{id}     # Удаление товара (admin/manager)
GET    /api/categories        # Дерево категорий (публичный)
```

### Корзина
```
GET    /api/cart              # Моя корзина
POST   /api/cart/items        # Добавить в корзину
PUT    /api/cart/items/{id}   # Обновить количество
DELETE /api/cart/items/{id}   # Удалить из корзины
DELETE /api/cart              # Очистить корзину
```

### Заказы
```
GET    /api/orders            # Мои заказы
POST   /api/orders            # Создать заказ
GET    /api/orders/{id}       # Детали заказа
POST   /api/orders/{id}/cancel # Отменить заказ

# Административные
GET    /api/admin/orders      # Все заказы (admin/manager)
PUT    /api/admin/orders/{id}/status # Изменить статус
```

### Платежи
```
GET    /api/payments/methods  # Доступные способы оплаты (публичный)
POST   /api/orders/{id}/payment # Создать платеж
GET    /api/payments/{id}/status # Статус платежа
POST   /api/payments/webhook/{provider} # Webhook (публичный)
```

## 🧪 Примеры использования

### 1. Получение каталога товаров
```bash
curl -X GET "http://localhost:8081/api/products?page=1&per_page=10&category_id=1&min_price=1000&in_stock=true"
```

### 2. Добавление товара в корзину
```bash
curl -X POST http://localhost:8081/api/cart/items \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"product_id": 1, "quantity": 2}'
```

### 3. Оформление заказа
```bash
curl -X POST http://localhost:8081/api/orders \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "shipping_address": {
      "country": "Россия",
      "city": "Москва", 
      "street": "ул. Ленина",
      "house": "1",
      "postal_code": "101000",
      "full_name": "Иван Петров",
      "phone": "+7(900)123-45-67"
    },
    "delivery_method": "courier",
    "payment_method": "yookassa"
  }'
```

### 4. Создание платежа
```bash
curl -X POST http://localhost:8081/api/orders/1/payment \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "payment_method": "yookassa",
    "return_url": "https://shop.com/payment/return"
  }'
```

## 📝 Формат ответов

### Успешный ответ
```json
{
  "success": true,
  "data": {
    // Данные ответа
  }
}
```

### Ошибка валидации
```json
{
  "success": false,
  "message": "Ошибка валидации",
  "errors": {
    "email": ["Поле email обязательно для заполнения"],
    "password": ["Пароль должен содержать минимум 8 символов"]
  }
}
```

### Ошибка авторизации
```json
{
  "success": false,
  "message": "Недостаточно прав для выполнения операции"
}
```

## 🔧 Коды ответов HTTP

| Код | Описание |
|-----|----------|
| 200 | Успешный запрос |
| 201 | Ресурс создан |
| 204 | Успешно, нет содержимого |
| 400 | Неверный запрос |
| 401 | Требуется аутентификация |
| 403 | Недостаточно прав |
| 404 | Ресурс не найден |
| 422 | Ошибка валидации |
| 500 | Внутренняя ошибка сервера |

## 🏗️ Архитектура DDD

### Домены
```
app/Domain/
├── Users/              # Управление пользователями
├── Products/           # Каталог товаров  
├── Orders/             # Система заказов
├── Cart/               # Корзина покупок
└── Payments/           # Платежная система
```

### Структура домена
```
Domain/Users/
├── Application/Services/     # Сервисы приложения
├── Domain/Entities/         # Доменные сущности  
├── Domain/Events/           # Доменные события
├── Domain/Repositories/     # Интерфейсы репозиториев
├── Domain/ValueObjects/     # Объекты-значения
├── Infrastructure/Repositories/  # Реализации репозиториев
└── Presentation/            # Контроллеры, ресурсы, запросы
```

## 🛠️ Инструменты разработки

### Доступные сервисы
- **API**: http://localhost:8081
- **Adminer (БД)**: http://localhost:8082  
- **RabbitMQ Management**: http://localhost:15673 (admin/secret)

### Команды для разработки
```bash
# Логи приложения
docker-compose logs -f industriation-back-app

# Выполнение Artisan команд
docker-compose exec industriation-back-app php artisan tinker

# Работа с очередями
docker-compose exec industriation-back-app php artisan queue:work

# Очистка кеша
docker-compose exec industriation-back-app php artisan cache:clear
```

### Тестирование API
Рекомендуемые инструменты:
- **Postman** - коллекция запросов
- **Insomnia** - REST клиент
- **curl** - командная строка
- **Swagger UI** - интерактивная документация

## 📖 OpenAPI документация

Полная спецификация API доступна в файле:
**`resources/swagger/ShopOpenAPI.yaml`**

Для просмотра в Swagger UI можно использовать:
- https://editor.swagger.io/ (онлайн)
- Локальную установку Swagger UI
- Интеграцию с Laravel (например, L5-Swagger)

## 🔄 События и очереди

### Доменные события
- `UserCreated` - создание пользователя
- `UserUpdated` - обновление пользователя
- `OrderCreated` - создание заказа  
- `OrderStatusChanged` - изменение статуса заказа
- `PaymentCompleted` - успешная оплата

### Очереди RabbitMQ
- `industriation` - основная очередь для событий
- `emails` - отправка уведомлений
- `reports` - генерация отчетов

## ⚡ Производительность

### Кеширование
- **Redis** для сессий и временных данных
- **Кеш запросов** к БД через Laravel Cache
- **Автоочистка** кеша при изменениях через middleware

### Оптимизации
- **Eager Loading** для связанных моделей
- **Pagination** для больших списков
- **Database Indexing** для поисковых запросов
- **Queue Jobs** для тяжелых операций

## 🔒 Безопасность

### Меры безопасности
- **CORS** настройки для API
- **Rate Limiting** для защиты от спама
- **SQL Injection** защита через Eloquent ORM
- **XSS Protection** заголовки
- **HTTPS** обязательно для продакшена

### Валидация данных
- **Request Classes** для валидации входящих данных
- **Custom Rules** для бизнес-логики
- **Sanitization** входящих данных

---

**🏢 Industriation Team** | 📧 dev@industriation.ru

*API версия: 1.0.0 | Документация обновлена: 2024*
