<script setup lang="ts">
import { onMounted, ref, computed } from "vue";
import { useCartStore } from "../../../stores/cartStore.ts";
import { CartItem } from "../../../domain/entities/CartItem.ts";
import { getProductImageUrl } from "../../../utils/images.ts";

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
        image: getProductImageUrl(item.product?.mainImage)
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
                                :src="getProductImageUrl(item.product?.mainImage)"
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


