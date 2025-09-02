# Wishlist API с поддержкой гостевого избранного

## 🎯 Концепция работы

### **Авторизованные пользователи:**
- Избранное хранится в БД (таблица `wishlist`)
- Синхронизация между устройствами
- Постоянное хранение

### **Неавторизованные пользователи (гости):**
- Избранное хранится в `localStorage` браузера
- Быстрая работа без запросов к серверу
- При авторизации - автоматическое слияние с серверным избранным

## 📋 API Endpoints

### 🔓 **Публичные маршруты (для гостей)**

#### **POST /api/wishlist/products** - Получить товары по ID
Получение информации о товарах из гостевого избранного.

**Запрос:**
```json
{
  "product_ids": [1, 2, 3, 15, 42]
}
```

**Ответ:**
```json
{
  "success": true,
  "products": [
    {
      "id": 1,
      "name": "Товар 1",
      "slug": "tovar-1",
      "price": 1500,
      "old_price": 2000,
      "image": "/images/product1.jpg",
      "in_stock": true,
      "created_at": "2024-01-01T00:00:00.000000Z"
    }
  ],
  "count": 1
}
```

### 🔒 **Авторизованные маршруты**

#### **POST /api/wishlist/merge** - Слияние гостевого избранного
Объединение товаров из `localStorage` с серверным избранным при авторизации.

**Запрос:**
```json
{
  "guest_products": [1, 2, 3, 15, 42]
}
```

**Ответ:**
```json
{
  "success": true,
  "message": "Объединено избранное: добавлено 3 товаров, пропущено 2 товаров",
  "added_products": [1, 3, 15],
  "skipped_products": [2, 42],
  "total_count": 8
}
```

#### **Остальные маршруты** (без изменений)
- `GET /api/wishlist` - получить избранное
- `POST /api/wishlist/add` - добавить товар
- `DELETE /api/wishlist/remove` - удалить товар

## 🔄 Логика работы на фронтенде

### **1. Гостевое избранное (localStorage)**

```javascript
class GuestWishlist {
    constructor() {
        this.storageKey = 'wishlist';
    }

    // Получить избранное из localStorage
    getWishlist() {
        const wishlist = localStorage.getItem(this.storageKey);
        return wishlist ? JSON.parse(wishlist) : [];
    }

    // Добавить товар в избранное
    addProduct(productId) {
        const wishlist = this.getWishlist();
        if (!wishlist.includes(productId)) {
            wishlist.push(productId);
            localStorage.setItem(this.storageKey, JSON.stringify(wishlist));
        }
    }

    // Удалить товар из избранного
    removeProduct(productId) {
        const wishlist = this.getWishlist();
        const filtered = wishlist.filter(id => id !== productId);
        localStorage.setItem(this.storageKey, JSON.stringify(filtered));
    }

    // Получить информацию о товарах
    async getProductsInfo() {
        const productIds = this.getWishlist();
        if (productIds.length === 0) return [];

        const response = await fetch('/api/wishlist/products', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ product_ids: productIds })
        });

        const result = await response.json();
        return result.success ? result.products : [];
    }

    // Очистить localStorage после слияния
    clear() {
        localStorage.removeItem(this.storageKey);
    }
}
```

### **2. Слияние при авторизации**

```javascript
class WishlistManager {
    constructor() {
        this.guestWishlist = new GuestWishlist();
    }

    // Слияние при авторизации пользователя
    async mergeOnLogin(authToken) {
        const guestProducts = this.guestWishlist.getWishlist();
        
        if (guestProducts.length === 0) {
            return; // Нет товаров для слияния
        }

        try {
            const response = await fetch('/api/wishlist/merge', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${authToken}`
                },
                body: JSON.stringify({
                    guest_products: guestProducts
                })
            });

            const result = await response.json();
            
            if (result.success) {
                // Очищаем localStorage после успешного слияния
                this.guestWishlist.clear();
                
                console.log(`Слияние завершено: добавлено ${result.added_products.length} товаров`);
                
                // Обновляем UI с новым количеством
                this.updateWishlistCounter(result.total_count);
            }
        } catch (error) {
            console.error('Ошибка при слиянии избранного:', error);
        }
    }

    // Универсальный метод для добавления товара
    async addProduct(productId, authToken = null) {
        if (authToken) {
            // Авторизованный пользователь - отправляем на сервер
            return this.addToServerWishlist(productId, authToken);
        } else {
            // Гость - сохраняем в localStorage
            this.guestWishlist.addProduct(productId);
            return { success: true, message: 'Товар добавлен в избранное' };
        }
    }

    // Универсальный метод для удаления товара
    async removeProduct(productId, authToken = null) {
        if (authToken) {
            // Авторизованный пользователь - отправляем на сервер
            return this.removeFromServerWishlist(productId, authToken);
        } else {
            // Гость - удаляем из localStorage
            this.guestWishlist.removeProduct(productId);
            return { success: true, message: 'Товар удален из избранного' };
        }
    }

    // Получить избранное (универсально)
    async getWishlist(authToken = null) {
        if (authToken) {
            // Авторизованный пользователь - получаем с сервера
            return this.getServerWishlist(authToken);
        } else {
            // Гость - получаем из localStorage
            return this.guestWishlist.getProductsInfo();
        }
    }
}
```

### **3. Пример использования**

```javascript
const wishlistManager = new WishlistManager();

// При загрузке страницы
document.addEventListener('DOMContentLoaded', async () => {
    const authToken = getAuthToken(); // Ваша функция получения токена
    
    // Загружаем избранное
    const wishlist = await wishlistManager.getWishlist(authToken);
    renderWishlist(wishlist);
});

// При авторизации пользователя
async function onUserLogin(authToken) {
    // Сливаем гостевое избранное с пользовательским
    await wishlistManager.mergeOnLogin(authToken);
    
    // Перезагружаем избранное
    const wishlist = await wishlistManager.getWishlist(authToken);
    renderWishlist(wishlist);
}

// При клике на кнопку "Добавить в избранное"
async function onAddToWishlist(productId) {
    const authToken = getAuthToken();
    const result = await wishlistManager.addProduct(productId, authToken);
    
    if (result.success) {
        showNotification(result.message);
        updateWishlistButton(productId, true);
    }
}
```

## 🔧 Валидация и ограничения

- **Максимум товаров для слияния:** 100
- **Максимум товаров для получения информации:** 50
- **Проверка существования товаров** в базе данных
- **Автоматическое пропускание** несуществующих товаров при слиянии

## 🚀 Преимущества такого подхода

1. **Быстрая работа для гостей** - нет запросов к серверу
2. **Плавный переход** при авторизации
3. **Сохранение данных** - ничего не теряется
4. **Масштабируемость** - снижение нагрузки на сервер
5. **UX** - пользователь не теряет избранное при авторизации
