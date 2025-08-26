# Система корзины (Cart System)

Данная документация описывает реализацию системы корзины, основанной на принципах Domain-Driven Design (DDD) и лучших практиках ecommerce.

## Архитектура

Система корзины построена на основе DDD и разделена на следующие слои:

### Domain слой
- **Entities**: `Cart`, `CartItem` - основные сущности предметной области
- **Value Objects**: `CartId`, `CartItemId`, `Quantity`, `SessionId` - объекты-значения
- **Domain Services**: `CartDomainService` - бизнес-логика домена
- **Events**: События для интеграции с другими частями системы
- **Repositories**: Интерфейсы для работы с данными

### Infrastructure слой
- **Repositories**: `EloquentCartRepository` - реализация репозитория
- **Models**: Eloquent модели для работы с базой данных

### Application слой
- **Services**: `CartApplicationService` - orchestration logic

### Presentation слой
- **Controllers**: API контроллеры
- **Requests**: Валидация входящих данных
- **Resources**: Форматирование ответов

## Функциональность

### Основные возможности:
1. **Создание корзины** для авторизованных пользователей и гостей
2. **Добавление товаров** в корзину с указанием количества
3. **Обновление количества** товаров в корзине
4. **Удаление товаров** из корзины
5. **Очистка корзины** полностью
6. **Объединение корзин** при авторизации пользователя
7. **Автоматическое удаление** устаревших корзин

### Поддерживаемые сценарии:
- Работа с корзиной для гостей (по session_id)
- Работа с корзиной для авторизованных пользователей (по user_id)
- Автоматическое объединение гостевой корзины с пользовательской при авторизации
- Срок жизни корзины (30 дней по умолчанию)

## API Endpoints

### Получение корзины
```
GET /api/cart/
```
Возвращает текущую корзину пользователя или создает новую.

### Добавление товара в корзину
```
POST /api/cart/items
{
  "product_id": 123,
  "quantity": 2
}
```

### Обновление количества товара
```
PUT /api/cart/items/{productId}
{
  "quantity": 5
}
```

### Удаление товара из корзины
```
DELETE /api/cart/items/{productId}
```

### Очистка корзины
```
DELETE /api/cart/clear
```

### Получение количества товаров
```
GET /api/cart/items-count
```

### Получение общей суммы
```
GET /api/cart/total
```

### Объединение корзин (только для авторизованных)
```
POST /api/cart/merge
```

## Frontend компоненты

### Vue.js компоненты:
1. **CartButton** - кнопка корзины с индикатором количества
2. **CartModal** - модальное окно корзины
3. **CartItem** - элемент товара в корзине
4. **CartIcon** - иконка корзины с счетчиком
5. **BtnCheckoutCard** - кнопка "Добавить в корзину" на карточке товара

### Pinia Store:
- **CartStore** - управление состоянием корзины
- Автоматическая синхронизация с API
- Обработка ошибок и состояний загрузки

### Использование в шаблонах:

#### Кнопка корзины в header:
```html
<div data-cart-button></div>
```

#### Кнопка "Добавить в корзину" на карточке товара:
```html
<div 
  data-add-to-cart-card 
  data-product-id="123" 
  data-quantity="1"
></div>
```

#### Кнопка "Добавить в корзину" на странице товара:
```html
<div 
  data-add-to-cart-page 
  data-product-id="123" 
  data-quantity="2"
></div>
```

## База данных

### Таблица `carts`:
- `id` - primary key
- `user_id` - ID пользователя (nullable)
- `session_id` - ID сессии (nullable)
- `total_amount` - общая сумма
- `currency` - валюта
- `items_count` - количество товаров
- `expires_at` - дата истечения
- `created_at`, `updated_at` - timestamps

### Таблица `cart_items`:
- `id` - primary key
- `cart_id` - foreign key to carts
- `product_id` - foreign key to products
- `quantity` - количество
- `unit_price` - цена за единицу
- `currency` - валюта
- `total_price` - общая стоимость товара
- `created_at`, `updated_at` - timestamps

## Консольные команды

### Очистка устаревших корзин:
```bash
php artisan cart:cleanup-expired
```
Рекомендуется запускать в cron каждый день.

## События (Events)

Система генерирует события для интеграции:
- `CartCreated` - создана новая корзина
- `CartItemAdded` - добавлен товар
- `CartItemUpdated` - обновлено количество
- `CartItemRemoved` - удален товар

## Тестирование

### Unit тесты:
- `QuantityTest` - тесты Value Object Quantity
- `CartTest` - тесты Entity Cart

### Feature тесты:
- `CartApiTest` - тесты API endpoints

### Запуск тестов:
```bash
php artisan test tests/Unit/Domain/Cart/
php artisan test tests/Feature/Cart/
```

## Лучшие практики

1. **Безопасность**: Корзина не хранит конфиденциальную информацию
2. **Performance**: Индексы на user_id, session_id, expires_at
3. **Reliability**: Atomic операции в транзакциях
4. **Maintenance**: Автоматическая очистка устаревших корзин
5. **UX**: Плавные анимации и обратная связь в UI

## Расширение функциональности

Система спроектирована для легкого расширения:
- Добавление скидок и промокодов
- Интеграция с системой доставки
- Сохранение избранного
- Рекомендации товаров
- Напоминания о забытой корзине