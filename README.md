# 🛍️ Industriation E-commerce Website

<img width="1903" height="962" alt="image" src="https://github.com/user-attachments/assets/2c1393db-eb67-4585-95be-02578d43b532" />


[![Laravel](https://img.shields.io/badge/Laravel-12.x-red.svg)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2+-blue.svg)](https://php.net)
[![Vue.js](https://img.shields.io/badge/Vue.js-3.x-green.svg)](https://vuejs.org)
[![TypeScript](https://img.shields.io/badge/TypeScript-5.x-blue.svg)](https://typescriptlang.org)
[![Architecture](https://img.shields.io/badge/Architecture-DDD-orange.svg)](https://martinfowler.com/bliki/DomainDrivenDesign.html)
[![License](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)

Полноценный веб-сайт интернет-магазина с современным frontend на Vue.js 3 + TypeScript + Blade + SCSS и backend на Laravel 12 с архитектурой **Domain-Driven Design (DDD)**.

## 📋 Обзор проекта

### 🎯 Основная функциональность
- 👤 **Управление пользователями** - регистрация, аутентификация, роли (admin/manager/customer)
- 🛍️ **Каталог товаров** - товары, категории, атрибуты, поиск и фильтрация
- 🛒 **Корзина покупок** - добавление, обновление, управление товарами
- 📦 **Система заказов** - оформление, отслеживание статуса, история
- 💳 **Платежи** - интеграция с платежными системами, статусы платежей
- 🏷️ **Категории** - иерархическая структура, управление
- 🎨 **Современный UI** - адаптивный дизайн, интерактивные компоненты
- 📱 **Мобильная версия** - оптимизация для всех устройств

### 🏗️ Архитектура
- **DDD (Domain-Driven Design)** - чистая архитектура по доменам
- **Laravel Sanctum** - аутентификация через API токены
- **Eloquent ORM** - работа с базой данных
- **RESTful API** - стандартизированные HTTP методы и коды ответов
- **Middleware** - проверка ролей и авторизация
- **Vue.js 3** - современный frontend фреймворк с Composition API
- **TypeScript** - типизированный JavaScript для надежности кода
- **Vite** - быстрый сборщик с hot reload для разработки
- **SCSS** - продвинутые стили с переменными и миксинами

## 🚀 Быстрый старт

### Предварительные требования
- Docker и Docker Compose
- PHP 8.2+
- Composer
- Node.js 18+ и npm (для frontend assets)
- Git

### 1. Клонирование и настройка
```bash
git clone <repository-url>
cd industriation-back
cp env.example .env
```

### 2. Запуск в Docker
```bash
# Создание внешней сети (если не существует)
docker network create appnet

# Запуск приложения
docker-compose up -d
```

### 3. Первоначальная настройка
```bash
# Установка backend зависимостей
docker-compose exec industriation-back-app composer install

# Установка frontend зависимостей
docker-compose exec industriation-back-app npm install

# Генерация ключа приложения
docker-compose exec industriation-back-app php artisan key:generate

# Настройка базы данных в .env файле
# DB_CONNECTION=mysql
# DB_HOST=your-db-host
# DB_PORT=3306
# DB_DATABASE=industriation
# DB_USERNAME=your-username
# DB_PASSWORD=your-password

# Миграции
docker-compose exec industriation-back-app php artisan migrate

# Создание админа
docker-compose exec industriation-back-app php artisan tinker
>>> App\Models\User::create([
    'name' => 'Admin', 
    'email' => 'admin@industriation.ru', 
    'password' => bcrypt('password'), 
    'role' => 'admin'
]);
```

### 4. Доступ к приложению
- **Frontend**: http://localhost:8081
- **API**: http://localhost:8081/api
- **Swagger UI**: http://localhost:8081/docs (если настроено)

## 🔐 Аутентификация и роли

### Система ролей
- **👨‍💼 admin** - полный доступ ко всем операциям
- **👨‍💻 manager** - управление товарами и заказами  
- **🛍️ customer** - покупки в магазине

### Аутентификация через API
API использует **Bearer Token** аутентификацию через Laravel Sanctum.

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

## 📚 Основные API эндпоинты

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
```

## 🏗️ Архитектура проекта

### Backend (Laravel + DDD)
```
app/Domain/
├── Users/              # Управление пользователями
│   ├── Application/Services/     # Сервисы приложения
│   ├── Domain/Entities/         # Доменные сущности  
│   ├── Domain/Events/           # Доменные события
│   ├── Domain/Repositories/     # Интерфейсы репозиториев
│   ├── Domain/ValueObjects/     # Объекты-значения
│   ├── Infrastructure/Repositories/  # Реализации репозиториев
│   └── Presentation/            # Контроллеры, ресурсы, запросы
├── Products/           # Каталог товаров  
├── Orders/             # Система заказов
├── Cart/               # Корзина покупок
└── Payments/           # Платежная система
```

### Frontend (Vue.js + TypeScript)
```
resources/
├── vue/                # Vue.js компоненты
│   ├── components/     # Переиспользуемые компоненты
│   ├── composables/    # Composition API логика
│   ├── stores/         # Состояние приложения
│   └── types/          # TypeScript типы
├── scss/               # Стили SCSS
│   ├── base/           # Базовые стили
│   ├── components/     # Стили компонентов
│   └── layout/         # Стили макета
├── views/              # Blade шаблоны
└── js/                 # JavaScript утилиты
```

### Принципы архитектуры
- **Domain Layer** - содержит бизнес-логику и правила
- **Application Layer** - координация между доменами
- **Infrastructure Layer** - внешние зависимости (БД, API)
- **Presentation Layer** - HTTP контроллеры и ресурсы
- **Frontend Layer** - Vue.js компоненты с TypeScript
- **Asset Pipeline** - Vite для быстрой сборки и hot reload

## 🛠️ Разработка

### Backend команды (Laravel)
```bash
# Разработка (запуск всех сервисов)
composer run dev

# Тестирование
composer run test

# Очистка кеша
php artisan cache:clear
php artisan config:clear
php artisan route:clear

# Работа с базой данных
php artisan migrate
php artisan migrate:rollback
php artisan db:seed

# Создание ресурсов
php artisan make:controller Api/ProductController
php artisan make:request ProductCreateRequest
php artisan make:resource ProductResource
```

### Frontend команды (Vue.js + Vite)
```bash
# Разработка с hot reload
npm run dev

# Сборка для продакшена
npm run build

# Очистка всех кешей (backend + frontend)
npm run clearAll
```

### Структура тестов
```
tests/
├── Feature/             # Интеграционные тесты
│   ├── ApiIntegrationTest.php
│   ├── CategoryApiTest.php
│   └── ProductApiTest.php
└── Unit/                # Модульные тесты
    ├── ProductServiceTest.php
    └── ValueObjects/
        ├── MoneyTest.php
        └── SKUTest.php
```

## 📖 Документация

### API документация
Полная спецификация API доступна в файле:
**`resources/swagger/ShopOpenAPI.yaml`**

### Frontend документация
- **Vue.js 3** - [официальная документация](https://vuejs.org/guide/)
- **TypeScript** - [руководство](https://www.typescriptlang.org/docs/)
- **Vite** - [документация](https://vitejs.dev/guide/)

### Дополнительная документация
- **API.md** - подробное описание API эндпоинтов
- **DOCKER.md** - инструкции по Docker развертыванию
- **docs/** - подробная техническая документация проекта
  - [Архитектура системы](docs/current-architecture.md)
  - [Система матриц атрибутов](docs/matrix-system.md)
  - [Руководство по производительности](docs/performance-guide.md)
  - [История изменений](docs/CHANGELOG.md)

## 🔧 Конфигурация

### Backend настройки
- **APP_ENV** - окружение (local, production)
- **APP_DEBUG** - режим отладки
- **DB_*** - настройки базы данных
- **CACHE_DRIVER** - драйвер кеширования
- **QUEUE_CONNECTION** - драйвер очередей

### Frontend настройки
- **Vite** - конфигурация в `vite.config.js`
- **Vue.js** - настройки в `resources/vue/main.ts`
- **TypeScript** - конфигурация в `tsconfig.json`
- **SCSS** - переменные в `resources/scss/base/_variables.scss`

### Переменные окружения
Скопируйте `env.example` в `.env` и настройте:
```bash
APP_NAME="Industriation E-commerce"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8081

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=industriation
DB_USERNAME=root
DB_PASSWORD=
```

## 🚀 Развертывание

### Production
```bash
# Backend оптимизация
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Frontend сборка
npm run build

# Настройка очередей
php artisan queue:work --daemon
```

### Docker Production
```bash
# Сборка production образа
docker build -t industriation-website:latest .

# Запуск production контейнера
docker run -d \
  -p 8081:80 \
  -e APP_ENV=production \
  -e APP_DEBUG=false \
  industriation-website:latest
```

## 🤝 Вклад в проект

### Backend разработка
1. Форкните репозиторий
2. Создайте ветку для новой функции (`git checkout -b feature/amazing-feature`)
3. Зафиксируйте изменения (`git commit -m 'Add amazing feature'`)
4. Отправьте в ветку (`git push origin feature/amazing-feature`)
5. Откройте Pull Request

### Frontend разработка
1. Убедитесь что установлены все зависимости: `npm install`
2. Запустите dev сервер: `npm run dev`
3. Следуйте Vue.js и TypeScript best practices
4. Используйте SCSS для стилизации
5. Тестируйте на разных устройствах

## 📝 Лицензия

Этот проект лицензирован под [MIT License](https://opensource.org/licenses/MIT).

## 📞 Контакты

- **🏢 Команда Industriation** - dev@industriation.ru
- **🌐 Веб-сайт** - https://industriation.ru
- **📧 Поддержка** - support@industriation.ru

---

**🏢 Industriation Team** | 📧 dev@industriation.ru

*Версия: 2.0.0 | Последнее обновление: декабрь 2024*

### 🆕 Последние обновления (v2.0.0)
- ✅ **Рефакторинг моделей атрибутов** - упрощена архитектура
- ✅ **Улучшение производительности** - фильтрация товаров в 20-160 раз быстрее
- ✅ **Оптимизация базы данных** - составные индексы для быстрого поиска
- ✅ **Обновленная документация** - полное описание архитектуры в папке docs/
