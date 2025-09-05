<script setup lang="ts">
import { onMounted, ref, computed } from "vue";
import { useCartManagement } from "../../../composables/useCartManagement.ts";
import { useOrderProcessing } from "../../../composables/useOrderProcessing.ts";
import { useToast } from "../../../composables/useToast.ts";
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

const props = defineProps<Props>();

// Composables
const cartManagement = useCartManagement();
const orderProcessing = useOrderProcessing();
const toast = useToast();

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

// Состояние для выбранных товаров
const selectedItems = ref<Set<number>>(new Set());

// Computed properties
const cartItems = computed(() => cartManagement.cartItems.value);
const totalAmount = computed(() => cartManagement.totalAmount.value);
const isLoading = computed(() => cartManagement.isLoading.value);
const successOrder = computed(() => orderProcessing.successOrder.value);
const isProcessingOrder = computed(() => orderProcessing.isProcessing.value);

// Methods
const getUnitForm = (quantity: number): string => {
  if (quantity % 10 === 1 && quantity % 100 !== 11) return 'штука';
  if ([2, 3, 4].includes(quantity % 10) && ![12, 13, 14].includes(quantity % 100)) return 'штуки';
  return 'штук';
};

const getProductUrl = (item: CartItem): string => {
  if (!item.productId) {
    console.warn('ProductsCart: нет ID для товара');
    return '#';
  }
  
  // Формируем URL на основе slug, sku или id
  const product = item.product as any;
  if (product?.slug) {
    return `/${product.slug}`;
  } else if (product?.sku) {
    return `/${product.sku}`;
  } else {
    return `/${item.productId}`;
  }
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

// Методы для работы с выбором товаров
const toggleItemSelection = (productId: number) => {
  if (selectedItems.value.has(productId)) {
    selectedItems.value.delete(productId);
  } else {
    selectedItems.value.add(productId);
  }
};

const isItemSelected = (productId: number): boolean => {
  return selectedItems.value.has(productId);
};

// Методы для кнопок действий
const downloadCart = () => {
  console.log('Скачать корзину');
  // Здесь будет логика скачивания корзины
};

const printCart = () => {
  console.log('Распечатать корзину');
  // Здесь будет логика печати корзины
  window.print();
};

const shareCart = () => {
  console.log('Поделиться корзиной');
  // Здесь будет логика создания ссылки для поделиться
  if (navigator.share) {
    navigator.share({
      title: 'Моя корзина',
      text: 'Посмотрите мою корзину товаров',
      url: window.location.href
    });
  } else {
    // Fallback - копировать ссылку в буфер обмена
    navigator.clipboard.writeText(window.location.href);
    toast.success('Ссылка скопирована в буфер обмена', 'Поделиться');
  }
};

// Функция проверки авторизации пользователя
const isUserAuthenticated = computed(() => {
  // Проверяем различные способы авторизации
  const authToken = localStorage.getItem('auth_token') || 
                    sessionStorage.getItem('auth_token') ||
                    document.cookie.includes('auth_token=');
  
  if (authToken) {
    return true;
  }
  
  // Проверка через мета-тег
  const metaAuth = document.querySelector('meta[name="user-authenticated"]');
  const hasMetaAuth = metaAuth && metaAuth.getAttribute('content') === 'true';
  if (hasMetaAuth) {
    return true;
  }
  
  // Проверяем глобальную переменную Laravel
  const hasLaravelUser = typeof window !== 'undefined' && (window as any).Laravel && (window as any).Laravel.user;
  if (hasLaravelUser) {
    return true;
  }
  
  return false;
});

const processOrder = async () => {
  // Переменная для отслеживания успешности авторизации
  let wasAuthenticationSuccessful = false;
  
  if (!checkoutForm.value) {
    console.error('Ссылка на форму checkout не найдена');
    return;
  }

  // Валидация данных формы
  const shippingValidation = checkoutForm.value.validateShippingForm();
  const customerValidation = checkoutForm.value.validateCustomerForm();

  if (!shippingValidation.valid) {
    toast.error(shippingValidation.message, 'Данные доставки');
    return;
  }

  if (!customerValidation.valid) {
    toast.error(customerValidation.message, 'Данные клиента');
    return;
  }

  // Дополнительная валидация для неавторизованных пользователей
  if (checkoutForm.value.authState && !isUserAuthenticated.value) {
    // Проверяем, что SMS-код введен
    if (checkoutForm.value.authState.currentStep === 'phone') {
      toast.warning('Нажмите "Получить код" и введите код из SMS', 'Подтверждение телефона');
      return;
    }
    
    if (checkoutForm.value.authState.currentStep === 'code') {
      if (!checkoutForm.value.isCodeValid) {
        toast.warning('Введите все 4 цифры из SMS', 'Код подтверждения');
        return;
      }
      
      // Если checkbox включен, сразу выполняем авторизацию (которая включает проверку кода)
      if (checkoutForm.value.enableAuth) {
        const authSuccess = await checkoutForm.value.performAuthenticationIfNeeded();
        
        // Сохраняем результат авторизации для использования после оформления заказа
        wasAuthenticationSuccessful = authSuccess;
        
        if (!authSuccess) {
          // Если авторизация не удалась, но код был проверен ранее, 
          // продолжаем оформление заказа без авторизации
          toast.warning('Не удалось выполнить авторизацию, но заказ будет оформлен', 'Авторизация пропущена');
          
          // НЕ возвращаемся, продолжаем оформление заказа
        }
        
        // Даем время на обновление реактивных данных после синхронизации
        await new Promise(resolve => setTimeout(resolve, 500));
      } else {
        // Если checkbox не включен, просто проверяем код без авторизации
        const isCodeValidOnServer = await checkoutForm.value.verifyCodeWithoutAuth();
        
        if (!isCodeValidOnServer) {
          toast.error('Проверьте код из SMS или запросите новый', 'Неверный код');
          return;
        }
      }
    }
  }

  if (!cartItems.value.length) {
    toast.info('Добавьте товары для оформления заказа', 'Корзина пуста');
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
      // Показываем уведомление об успехе
      toast.success('Ваш заказ успешно оформлен! Мы свяжемся с вами в ближайшее время.', 'Заказ оформлен');
      
      // Переключаемся на страницу успеха
      showCheckoutForm.value = false;
      showOrderSuccess.value = true;
      
      // Если была выполнена авторизация успешно, сохраняем флаг для страницы успеха
      if (wasAuthenticationSuccessful) {
        localStorage.setItem('needPageReload', 'true');
      }
    } else {
      const errorMessage = orderProcessing.error.value || 'Произошла ошибка при оформлении заказа';
      toast.error(errorMessage, 'Ошибка оформления');
    }
  } catch (error) {
    console.error('Ошибка при оформлении заказа:', error);
    const errorMessage = error instanceof Error ? error.message : 'Произошла ошибка при оформлении заказа';
    toast.error(errorMessage, 'Системная ошибка');
  }
};

// Lifecycle
onMounted(async () => {
  // Сбрасываем состояние при загрузке компонента корзины
  showCheckoutForm.value = false;
  showOrderSuccess.value = false;
  
  await loadCartItems();
  
  // Инициализируем все товары как выбранные
  cartItems.value.forEach(item => {
    selectedItems.value.add(item.productId);
  });
});
</script>

<template>
    
    <!-- Страница успешного оформления заказа -->
    <OrderSuccess v-if="showOrderSuccess && successOrder && successOrder.increment_id" :order="successOrder" />
    
    <!-- Основная страница корзины -->
    <div v-if="!showOrderSuccess" class="cart-page">
        <!-- Левая колонка: поиск и товары -->
        <div class="cart-page__main">
            <!-- Поиск и кнопки действий -->
            <div class="cart-page__header">
                <!-- Поиск -->
                <div class="cart-search">
                    <input
                        class="cart-search__input"
                        placeholder="Быстрое добавление: введите наименование или артикул товара"
                    />
                    <div class="cart-search__icon">
                        <img src="/assets/icons/cart/SearchIcon.svg" alt="Поиск" />
                    </div>
                </div>

                <!-- Кнопки действий -->
                <div class="cart-actions">
                    <button class="cart-actions__btn" @click="downloadCart">
                        <img src="/assets/icons/cart/Dowland.svg" alt="Скачать" class="cart-actions__icon">
                        <span class="cart-actions__text">Скачать</span>
                    </button>
                    
                    <button class="cart-actions__btn" @click="printCart">
                        <img src="/assets/icons/cart/Paste.svg" alt="Распечатать" class="cart-actions__icon">
                        <span class="cart-actions__text">Распечатать</span>
                    </button>
                    
                    <button class="cart-actions__btn" @click="shareCart">
                        <img src="/assets/icons/cart/link-cart.svg" alt="Поделиться" class="cart-actions__icon">
                        <span class="cart-actions__text">Поделиться</span>
                    </button>
                </div>
            </div>
            
            <!-- Блок товаров корзины -->
            <div v-if="cartItems && cartItems.length" class="cart-page__products">
                <div
                    class="cart-item"
                    v-for="item in cartItems"
                    :key="item.productId"
                >
                    <!-- Левая часть: изображение с чекбоксом и артикулом -->
                    <div class="cart-item__left">
                        <div class="cart-item__image-container">
                            <!-- Чекбокс для выбора товара -->
                            <div class="cart-item__checkbox">
                                <input 
                                    type="checkbox" 
                                    :id="`cart-item-${item.productId}`"
                                    class="cart-item__checkbox-input"
                                    :checked="isItemSelected(item.productId)"
                                    @change="toggleItemSelection(item.productId)"
                                />
                                <label 
                                    :for="`cart-item-${item.productId}`"
                                    class="cart-item__checkbox-label"
                                ></label>
                            </div>
                            
                            <!-- Изображение товара -->
                            <div class="cart-item__image">
                                <a :href="getProductUrl(item)">
                                    <img
                                        :src="getProductImageUrl(item.product?.mainImage)"
                                        :alt="item.product?.name || 'Товар'"
                                        class="cart-item__image-img"
                                    />
                                </a>
                            </div>
                        </div>
                        
                        <!-- Артикул под изображением -->
                        <div class="cart-item__sku">
                            {{ item.product?.sku || 'N/A' }}
                        </div>
                    </div>

                    <!-- Правая часть: информация о товаре -->
                    <div class="cart-item__right">
                        <div class="cart-item__content">
                            <!-- Название товара -->
                            <div class="cart-item__name">
                                <a :href="getProductUrl(item)" class="cart-item__name-link">
                                    {{ item.product?.name || 'Товар' }}
                                </a>
                            </div>
                            
                            <!-- Описание -->
                            <div class="cart-item__description">
                                После оформления заказа мы пришлем вам актуальную стоимость и сроки доставки
                            </div>
                        </div>

                        <!-- Правая секция: статус и количество -->
                        <div class="cart-item__controls">
                            <!-- Статус товара -->
                            <div class="cart-item__status">
                                <span v-if="isZeroPrice(item.unitPrice)" class="cart-item__status-text">
                                    Под заказ
                                </span>
                                <span v-else class="cart-item__price-text">
                                    {{ (item.unitPrice * item.quantity).toLocaleString() }} ₽
                                </span>
                            </div>

                            <!-- Счетчик количества -->
                            <div class="cart-item__quantity">
                                <button
                                    @click="decrement(item)"
                                    class="cart-item__quantity-btn cart-item__quantity-btn--minus"
                                    :disabled="isLoading || item.quantity <= 1"
                                >
                                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                                        <path d="M5 10H15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                    </svg>
                                </button>
                                
                                <span class="cart-item__quantity-value">{{ item.quantity }}</span>
                                
                                <button
                                    @click="increment(item)"
                                    class="cart-item__quantity-btn cart-item__quantity-btn--plus"
                                    :disabled="isLoading"
                                >
                                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                                        <path d="M10 5V15M5 10H15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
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


