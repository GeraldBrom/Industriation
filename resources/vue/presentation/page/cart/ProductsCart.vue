<script setup lang="ts">
import { onMounted, ref, computed } from "vue";
import { useCartManagement } from "../../../composables/useCartManagement.ts";
import { useOrderProcessing } from "../../../composables/useOrderProcessing.ts";
import { CartItem } from "../../../domain/entities/CartItem.ts";
import { getProductImageUrl } from "../../../utils/images.ts";
import type { Order } from "../../../domain/services/OrderDomainService.ts";
import { isZeroPrice } from "../../../utils/priceUtils.ts";

// Импорты компонентов
import CheckoutForm from './CheckoutForm.vue';
import OrderSuccess from './OrderSuccess.vue';
import CartSummary from './CartSummary.vue';

// Props
interface Props {
  customerId?: string;
}

const props = withDefaults(defineProps<Props>(), {
  customerId: undefined
});

// Composables
const cartManagement = useCartManagement();
const orderProcessing = useOrderProcessing();

// Reactive state
const showCheckoutForm = ref(false);
const showOrderSuccess = ref(false);
const checkoutForm = ref<any>(null);

// Добавляем состояние для данных доставки
const shippingData = ref({
  method: 'pickup.pickup',
  city: '',
  address: ''
});

// Computed properties
const cartItems = computed(() => cartManagement.cartItems.value);
const isLoading = computed(() => cartManagement.isLoading.value);
const successOrder = computed(() => orderProcessing.successOrder.value);
const isProcessingOrder = computed(() => orderProcessing.isProcessing.value);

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
  await cartManagement.loadCart();
};

const decrement = async (item: CartItem) => {
  if (item.quantity > 1) {
    await cartManagement.updateQuantity(item.productId, item.quantity - 1);
  }
};

const increment = async (item: CartItem) => {
  await cartManagement.updateQuantity(item.productId, item.quantity + 1);
};

const onInputQuantity = (item: CartItem, event: Event) => {
  const target = event.target as HTMLInputElement;
  const newQuantity = Math.max(1, parseInt(target.value) || 1);
  target.value = newQuantity.toString();
};

const updateQuantity = async (item: CartItem, newQuantity: number) => {
  await cartManagement.updateQuantity(item.productId, newQuantity);
};

const removeItem = async (productId: number) => {
  await cartManagement.removeFromCart(productId);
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
    // Получаем данные формы
    const formData = checkoutForm.value.getFormData();

    // Обрабатываем заказ через use case
    const success = await orderProcessing.processOrder(
      formData.customer,
      formData.shipping,
      formData.payment
    );

    if (success) {
      console.log('✅ Заказ успешно обработан');
      
      // Переключаемся на страницу успеха
      showCheckoutForm.value = false;
      showOrderSuccess.value = true;
    } else {
      const errorMessage = orderProcessing.error.value || 'Произошла ошибка при оформлении заказа';
      console.error('❌ Ошибка при обработке заказа:', errorMessage);
      alert(`Ошибка: ${errorMessage}`);
    }
  } catch (error) {
    console.error('Ошибка при оформлении заказа:', error);
    const errorMessage = error instanceof Error ? error.message : 'Произошла ошибка при оформлении заказа';
    alert(`Ошибка: ${errorMessage}`);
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
    <OrderSuccess v-if="showOrderSuccess && successOrder && successOrder.increment_id" :order="successOrder" />
    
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
                        <span v-if="isZeroPrice(item.unitPrice)">Под заказ</span>
                        <span v-else>{{ (item.unitPrice * item.quantity).toLocaleString() }} ₽</span>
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


