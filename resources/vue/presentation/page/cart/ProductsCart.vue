<script setup lang="ts">
import { onMounted, ref, computed } from "vue";
import { useCartStore } from "../../../stores/cartStore.ts";
import { CartItem } from "../../../domain/entities/CartItem.ts";

// Импорты компонентов
import CheckoutForm from './CheckoutForm.vue';
import OrderSuccess from './OrderSuccess.vue';
import CartSummary from './CartSummary.vue';

// Типы данных
interface OrderItem {
  id: number;
  name: string;
  sku: string;
  price: number;
  quantity: number;
  image?: string;
}

interface Order {
  increment_id: string;
  customer_name: string;
  customer_phone: string;
  customer_email: string;
  total_amount: number;
  shipping_title: string;
  payment_title: string;
  order_items: OrderItem[];
}

// Props
interface Props {
  customerId?: string;
}

const props = withDefaults(defineProps<Props>(), {
  customerId: undefined
});

// Cart store
const cartStore = useCartStore();

// Reactive state
const showCheckoutForm = ref(false);
const showOrderSuccess = ref(false);
const successOrder = ref<Order | null>(null);
const checkoutForm = ref<any>(null);

// Добавляем состояние для данных доставки
const shippingData = ref({
  method: 'pickup.pickup',
  city: '',
  address: ''
});

// Состояния операций
const isProcessingOrder = ref(false);

// Computed properties
const cartItems = computed(() => {
  if (!cartStore.cart) return [];
  return cartStore.cart.items;
});

const isLoading = computed(() => cartStore.isLoading);

// Methods
const getUnitForm = (quantity: number): string => {
  if (quantity % 10 === 1 && quantity % 100 !== 11) return 'штука';
  if ([2, 3, 4].includes(quantity % 10) && ![12, 13, 14].includes(quantity % 100)) return 'штуки';
  return 'штук';
};

const getProductUrl = (productSku: string): string => {
  if (!productSku) {
    console.warn('ProductsCart: нет SKU для товара');
    return '#';
  }
  
  // Формируем URL на основе SKU
  return `/catalog/product/${productSku}`;
};

const goBackToCart = () => {
  showCheckoutForm.value = false;
  showOrderSuccess.value = false;
};

const goBackToCheckout = () => {
  showOrderSuccess.value = false;
  showCheckoutForm.value = true;
};

const toggleCheckoutForm = () => {
  showCheckoutForm.value = !showCheckoutForm.value;
};

// Обработчик изменения данных доставки
const handleShippingDataChange = (data: { method: string; city: string; address: string }) => {
  shippingData.value = { ...data };
};

const loadCartItems = async () => {
  try {
    await cartStore.fetchCart();
  } catch (error) {
    console.error('Ошибка загрузки товаров корзины:', error);
  }
};

const decrement = async (item: CartItem) => {
  if (item.quantity > 1) {
    await updateQuantity(item, item.quantity - 1);
  }
};

const increment = async (item: CartItem) => {
  await updateQuantity(item, item.quantity + 1);
};

const onInputQuantity = (item: CartItem, event: Event) => {
  const target = event.target as HTMLInputElement;
  const newQuantity = Math.max(1, parseInt(target.value) || 1);
  target.value = newQuantity.toString();
};

const updateQuantity = async (item: CartItem, newQuantity: number) => {
  try {
    await cartStore.updateQuantity(item.productId, newQuantity);
  } catch (error) {
    console.error('Ошибка обновления количества:', error);
  }
};

const removeItem = async (productId: number) => {
  try {
    await cartStore.removeFromCart(productId);
  } catch (error) {
    console.error('Ошибка удаления товара:', error);
  }
};

const addToWishlist = async (item: CartItem) => {
  try {
    // Здесь должна быть логика добавления в избранное
    console.log('Добавление в избранное:', item);
    // Пока что просто логируем
  } catch (error) {
    console.error('Ошибка добавления в избранное:', error);
  }
};

const processOrder = async () => {
  if (!checkoutForm.value) {
    console.error('Ссылка на форму checkout не найдена');
    return;
  }

  // Валидация данных формы
  const shippingValidation = checkoutForm.value.validateShippingForm();
  const customerValidation = checkoutForm.value.validateCustomerForm();

  if (!shippingValidation.valid) {
    alert(shippingValidation.message);
    return;
  }

  if (!customerValidation.valid) {
    alert(customerValidation.message);
    return;
  }

  if (!cartItems.value.length) {
    alert('Корзина пуста');
    return;
  }

  try {
    isProcessingOrder.value = true;

    // Получаем данные формы
    const formData = checkoutForm.value.getFormData();

    // Здесь должна быть логика отправки заказа на сервер
    // Пока что создаем mock данные
    const mockOrderResult = {
      order: {
        increment_id: `ORD-${Date.now()}`,
        customer_name: `${formData.customer.firstname} ${formData.customer.lastname}`,
        total_amount: cartStore.totalAmount
      }
    };

    // Показываем страницу успеха
    successOrder.value = {
      increment_id: mockOrderResult.order.increment_id,
      customer_name: mockOrderResult.order.customer_name,
      customer_phone: formData.customer.phone,
      customer_email: formData.customer.email,
      total_amount: mockOrderResult.order.total_amount,
      shipping_title: formData.shipping.method === 'pickup.pickup' ? 'Самовывоз' : 'Доставка',
      payment_title: 'Безналичный расчет',
      order_items: cartItems.value.map(item => ({
        id: item.productId,
        name: item.product?.name || 'Товар',
        sku: item.product?.sku || 'N/A',
        price: item.unitPrice,
        quantity: item.quantity,
        image: item.product?.mainImage
      }))
    };

    // Переключаемся на страницу успеха
    showCheckoutForm.value = false;
    showOrderSuccess.value = true;

    // Очищаем корзину после успешного заказа
    await cartStore.clearCart();

  } catch (error) {
    console.error('Ошибка при оформлении заказа:', error);
    const errorMessage = error instanceof Error ? error.message : 'Произошла ошибка при оформлении заказа';
    alert(`Ошибка: ${errorMessage}`);
  } finally {
    isProcessingOrder.value = false;
  }
};

// Lifecycle
onMounted(async () => {
  // Сбрасываем состояние при загрузке компонента корзины
  showCheckoutForm.value = false;
  showOrderSuccess.value = false;
  
  await loadCartItems();
});
</script>

<template>
    <!-- Динамические хлебные крошки -->
    <nav class="breadcrumbs" aria-label="breadcrumb">
        <ol class="breadcrumbs__list">
            <li class="breadcrumbs__item">
                <a href="/" class="breadcrumbs__link">Главная</a>
                <span class="breadcrumbs__icon"></span>
            </li>
            <li class="breadcrumbs__item" :class="{ 'breadcrumbs__item--active': !showCheckoutForm && !showOrderSuccess }">
                <a v-if="showCheckoutForm || showOrderSuccess" href="#" @click.prevent="goBackToCart" class="breadcrumbs__link">Корзина</a>
                <span v-else>Корзина</span>
                <span v-if="showCheckoutForm || showOrderSuccess" class="breadcrumbs__icon"></span>
            </li>
            <li v-if="showCheckoutForm" class="breadcrumbs__item" :class="{ 'breadcrumbs__item--active': !showOrderSuccess }">
                <a v-if="showOrderSuccess" href="#" @click.prevent="goBackToCheckout" class="breadcrumbs__link">Оформление заказа</a>
                <span v-else>Оформление заказа</span>
                <span v-if="showOrderSuccess" class="breadcrumbs__icon"></span>
            </li>
            <li v-if="showOrderSuccess" class="breadcrumbs__item breadcrumbs__item--active">
                Заказ оформлен
            </li>
        </ol>
    </nav>

    <h1 class="checkout-steps">
        <span class="checkout-steps__step" :class="{ 'checkout-steps__step--active': !showCheckoutForm && !showOrderSuccess }">Корзина</span>
        <span class="checkout-steps__separator"></span>
        <span class="checkout-steps__step" :class="{ 'checkout-steps__step--active': showCheckoutForm && !showOrderSuccess }">Оформление заказа</span>
        <span class="checkout-steps__separator"></span>
        <span class="checkout-steps__step" :class="{ 'checkout-steps__step--active': showOrderSuccess }">Заказ оформлен</span>
    </h1>
    
    <!-- Страница успешного оформления заказа -->
    <OrderSuccess v-if="showOrderSuccess && successOrder" :order="successOrder" />
    
    <!-- Основная страница корзины -->
    <div v-if="!showOrderSuccess" class="cart-page">
        <!-- Левая колонка: поиск и товары -->
        <div class="cart-page__main">
            <input
                class="cart-page__search"
                placeholder="Введите точное название товара или артикул"
            />
            
            <!-- Блок товаров корзины -->
            <div v-if="cartItems && cartItems.length" class="cart-page__products">
                <div
                    class="cart-item"
                    v-for="item in cartItems"
                    :key="item.productId"
                >
                    <div class="cart-item__image">
                        <a :href="getProductUrl(item.product?.sku || '')">
                            <img
                                :src="item.product?.mainImage || '/images/default-product.jpg'"
                                :alt="item.product?.name || 'Товар'"
                            />
                        </a>
                    </div>
                    <div class="cart-item__info">
                        <div class="cart-item__name">
                            <a :href="getProductUrl(item.product?.sku || '')">{{ item.product?.name || 'Товар' }}</a>
                        </div>
                        <div class="cart-item__sku">
                            Артикул: {{ item.product?.sku || 'N/A' }}
                        </div>
                        <div class="cart-item__meta">
                            Под заказ: {{ item.quantity }}
                            {{ getUnitForm(item.quantity) }}
                        </div>
                    </div>
                    <div class="cart-item__quantity">
                        <div class="cart-item__quantity-controls">
                            <div class="cart-item__quantity-row">
                                <button
                                    @click="decrement(item)"
                                    class="cart-item__quantity-btn"
                                    :disabled="isLoading"
                                >
                                    -
                                </button>
                                <input
                                    class="cart-item__quantity-input"
                                    min="1"
                                    :value="item.quantity"
                                    @input="onInputQuantity(item, $event)"
                                    @keyup.enter="updateQuantity(item, parseInt(($event.target as HTMLInputElement).value))"
                                    :disabled="isLoading"
                                />
                                <button
                                    @click="increment(item)"
                                    class="cart-item__quantity-btn"
                                    :disabled="isLoading"
                                >
                                    +
                                </button>
                            </div>
                            <div class="cart-item__quantity-unit">
                                <span class="cart-item__quantity-text">{{
                                    getUnitForm(item.quantity)
                                }}</span>
                            </div>
                        </div>
                        <div class="cart-item__actions">
                            <button
                                @click="addToWishlist(item)"
                                class="cart-item__action"
                                :disabled="isLoading"
                            >
                                <span v-if="!isLoading">В избранное</span>
                                <span v-else class="cart-item__spinner"></span>
                            </button>
                            <button
                                @click="removeItem(item.productId)"
                                class="cart-item__action"
                                :disabled="isLoading"
                            >
                                <span v-if="!isLoading">Удалить</span>
                                <span v-else class="cart-item__spinner"></span>
                            </button>
                        </div>
                    </div>
                    <div class="cart-item__price">
                        {{ (item.unitPrice * item.quantity).toLocaleString() }} ₽
                    </div>
                </div>
            </div>

            <!-- Блок оформления заказа -->
            <CheckoutForm v-if="showCheckoutForm" ref="checkoutForm" @shippingDataChange="handleShippingDataChange" />
        </div>

        <!-- Правая колонка: сводка корзины -->
        <CartSummary 
            :showCheckoutForm="showCheckoutForm"
            :isProcessingOrder="isProcessingOrder"
            :shippingData="shippingData"
            @toggleCheckoutForm="toggleCheckoutForm"
            @processOrder="processOrder"
        />
    </div>
</template>

<style scoped>
/**
 * Стили компонента корзины товаров
 * 
 * Структура:
 * 1. Основной контейнер (flex-контейнер с двумя колонками)
 * 2. Левая колонка (товары)
 * 3. Карточка товара и ее элементы
 * 4. Правая колонка (сводка и авторизация)
 * 5. Уведомления (глобальные стили)
 */

/* Хлебные крошки */
.breadcrumbs {
    margin-bottom: 20px;
}

.breadcrumbs__list {
    display: flex;
    align-items: center;
    list-style: none;
    margin: 0;
    padding: 0;
    gap: 8px;
}

.breadcrumbs__item {
    display: flex;
    align-items: center;
    font-size: 1.4rem;
    color: #666;
}

.breadcrumbs__item--active {
    color: #111;
    font-weight: 500;
}

.breadcrumbs__link {
    color: #0099ff;
    text-decoration: none;
    transition: color 0.2s;
}

.breadcrumbs__link:hover {
    color: #007acc;
}

.breadcrumbs__separator {
    margin-left: 8px;
    color: #ccc;
}

/* Шаги оформления заказа */
.checkout-steps {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 30px;
    font-size: 1.6rem;
    font-weight: 500;
}

.checkout-steps__step {
    color: #999;
    transition: color 0.2s;
}

.checkout-steps__step--active {
    color: #0099ff;
}

.checkout-steps__separator {
    width: 20px;
    height: 2px;
    background: #e0e0e0;
}

/* Основной контейнер страницы корзины: две колонки, товары слева, сводка и авторизация справа */
.cart-page {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 40px; /* Отступ между левой и правой колонкой */
}

/* Левая колонка: список товаров и поиск */
.cart-page__main {
    flex: 1 1 0;
    max-width: 1000px; /* Максимальная ширина левой колонки */
}

/* Поисковая строка над товарами */
.cart-page__search {
    display: block;
    width: 100%;
    margin-bottom: 24px;
    font-size: 1.2rem;
    padding: 15px 16px;
    border: 1px solid #0099ff;
    border-radius: 6px;
    box-sizing: border-box;
}

/* Карточка товара в корзине */
.cart-item {
    display: flex;
    align-items: center;
    padding: 2rem 0;
    border-bottom: 1px solid #f3f3f3;
    gap: 24px; /* Расстояние между изображением и информацией */
}

/* Картинка товара */
.cart-item__image img {
    width: 7.8rem;
    height: 7.8rem;
    object-fit: contain;
}

/* Информационный блок товара */
.cart-item__info {
    flex: 1;
    min-width: 200px;
}

/* Название товара */
.cart-item__name {
    font-size: 1.5rem;
    font-weight: 600;
    color: #111;
    margin-bottom: 3px;
}

/* Артикул товара */
.cart-item__sku {
    color: #8b8b8b;
    font-size: 14px;
    margin-bottom: 2rem;
}

/* Дополнительная информация о товаре */
.cart-item__meta {
    color: #333;
    font-size: 14px;
}

/* Количество и действия с товаром */
.cart-item__quantity {
    display: flex;
    flex-direction: column;
    align-self: flex-start;
    align-items: center;
    gap: 12px;
    position: relative;
}

/* Блок управления количеством */
.cart-item__quantity-controls {
    display: flex;
    justify-content: center;
    align-items: center;
}

/* Ряд с кнопками +/- и инпутом количества */
.cart-item__quantity-row {
    display: flex;
    align-items: center;
    border: 1px solid #e0e0e0;
    border-radius: 4px;
    overflow: hidden;
    width: fit-content;
    background: #fff;
}

/* Кнопки изменения количества */
.cart-item__quantity-btn {
    width: 2.5rem;
    height: 2.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    border: none;
    background: transparent;
    font-size: 2rem;
    color: #222;
    cursor: pointer;
    transition: background 0.15s;
    padding: 0;
}

/* Эффект наведения на кнопку +/- */
.cart-item__quantity-btn:hover {
    background: #f3f3f3;
}

/* Инпут количества */
.cart-item__quantity-input {
    width: 38px;
    text-align: center;
    font-size: 1.2rem;
    font-weight: 500;
    color: #222;
    background: transparent;
    border: none;
    line-height: 2.4rem;
    outline: none;
}

/* Разделительная линия между кнопками +/- */
.cart-item__quantity-btn:first-child {
    border-right: 1px solid #e0e0e0;
}

/* Разделительная линия между кнопками +/- */
.cart-item__quantity-btn:last-child {
    border-left: 1px solid #e0e0e0;
}

/* Единица измерения */
.cart-item__quantity-unit {
    font-size: 1.4rem;
    margin-left: 1rem;
}

/* Действия с товаром (удалить, в избранное) */
.cart-item__actions {
    display: flex;
    gap: 24px;
    margin-top: 12px;
    opacity: 0; /* Скрыты по умолчанию */
    pointer-events: none;
    transition: opacity 0.2s;
}

/* Кнопки действий */
.cart-item__action {
    background: none;
    border: none;
    color: #b0b0b0;
    font-size: 16px;
    cursor: pointer;
    border-bottom: 1px dashed #b0b0b0;
    padding: 0;
    transition: color 0.15s, border-color 0.15s;
}

/* Эффект наведения на действие */
.cart-item__action:hover {
    color: #2196f3;
    border-color: #2196f3;
}

/* Показывать действия при наведении на карточку товара */
.cart-item:hover .cart-item__actions {
    opacity: 1;
    pointer-events: auto;
}

/* Цена товара */
.cart-item__price {
    align-self: flex-start;
    font-weight: 700;
    font-size: 22px;
    color: #153c2b;
    min-width: 110px;
    text-align: right;
}

/* Стили для спиннера удаления */
.cart-item__spinner {
    display: inline-block;
    width: 16px;
    height: 16px;
    border: 2px solid transparent;
    border-top-color: currentColor;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

/* Стили для отключенной кнопки */
.cart-item__action:disabled {
    opacity: 0.7;
    cursor: not-allowed;
}

/* Стили для отключенных кнопок количества */
.cart-item__quantity-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    background: #f5f5f5;
}

/* Стили для отключенного input количества */
.cart-item__quantity-input:disabled {
    opacity: 0.7;
    cursor: not-allowed;
    background: #f9f9f9;
}
</style>
