<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useCartStore } from '../../../../stores/cartStore'
import FormCallUs from '../../modal/FormCallUs.vue'

interface Props {
  productId?: number | string
  quantity?: number
  ariaLabel?: string
  inStock?: boolean
  hasAnalogue?: boolean
  price?: number | null
}

interface Emits {
  (e: 'click', productId?: number | string): void
  (e: 'added', productId?: number | string): void
  (e: 'quantity-change', productId: number | string, quantity: number): void
}

const props = withDefaults(defineProps<Props>(), {
  productId: undefined,
  quantity: 1,
  ariaLabel: 'Добавить в корзину',
  inStock: true,
  hasAnalogue: false,
  price: null
})

const emit = defineEmits<Emits>()

const cartStore = useCartStore()
const isSuccess = ref(false)
const currentQuantity = ref(1)
const formCallUsRef = ref<InstanceType<typeof FormCallUs> | null>(null)

const isLoading = computed(() => cartStore.isLoading)
const isInCart = computed(() => {
  if (!props.productId) return false
  const productId = typeof props.productId === 'string' ? parseInt(props.productId) : props.productId
  return cartStore.hasItem(productId)
})

const cartItemQuantity = computed(() => {
  if (!props.productId) return 0
  const productId = typeof props.productId === 'string' ? parseInt(props.productId) : props.productId
  return cartStore.getItemQuantity(productId)
})

const buttonState = computed(() => {
  // Если цена null, undefined или 0 - показываем "Оставить заявку"
  if (props.price === null || props.price === undefined || props.price === 0) return 'NoStock'
  if (!props.inStock && props.hasAnalogue) return 'GoToAnalogue'
  if (isLoading.value) return 'Loading'
  if (isInCart.value) return 'OnCart'
  return 'AddToCart'
})

// Функция для получения текущего количества из счетчика
const getCurrentQuantity = (): number => {
  const quantityInput = document.querySelector('.quantity__input') as HTMLInputElement
  if (quantityInput) {
    return parseInt(quantityInput.value) || 1
  }
  return props.quantity || 1
}

const handleMainButtonClick = async (event: Event) => {
  event.preventDefault()
  event.stopPropagation()
  
  if (isLoading.value || !props.productId) return
  
  const state = buttonState.value
  
  if (state === 'OnCart') {
    window.location.href = '/cart'
    return
  }
  
  if (state === 'NoStock') {
    // Открываем модальное окно для оставления заявки
    if (formCallUsRef.value) {
      formCallUsRef.value.open()
    }
    return
  }
  
  if (state === 'GoToAnalogue') {
    // Логика для перехода на страницу аналога
    console.log('Перейти на страницу аналога для товара:', props.productId)
    return
  }
  
  // Добавление в корзину
  emit('click', props.productId)
  
  const productId = typeof props.productId === 'string' ? parseInt(props.productId) : props.productId
  const quantity = getCurrentQuantity()
  
  const success = await cartStore.addToCart(productId, quantity)
  
  if (success) {
    isSuccess.value = true
    emit('added', props.productId)
    
    // Сбросить состояние успеха через 3 секунды
    setTimeout(() => {
      isSuccess.value = false
    }, 3000)
  }
}

const incrementQuantity = async () => {
  if (!props.productId) return
  const productId = typeof props.productId === 'string' ? parseInt(props.productId) : props.productId
  const newQuantity = cartItemQuantity.value + 1
  await cartStore.updateQuantity(productId, newQuantity)
  emit('quantity-change', props.productId, newQuantity)
}

const decrementQuantity = async () => {
  if (!props.productId) return
  const productId = typeof props.productId === 'string' ? parseInt(props.productId) : props.productId
  const newQuantity = Math.max(1, cartItemQuantity.value - 1)
  if (newQuantity === 1 && cartItemQuantity.value === 1) {
    // Удалить из корзины если количество становится 0
    await cartStore.removeFromCart(productId)
  } else {
    await cartStore.updateQuantity(productId, newQuantity)
  }
  emit('quantity-change', props.productId, newQuantity)
}

// Инициализация при монтировании компонента
onMounted(() => {
  // Загружаем корзину если она пустая
  if (cartStore.isEmpty) {
    cartStore.fetchCart()
  }
  currentQuantity.value = getCurrentQuantity()
})
</script>

<template>
  <!-- Состояние "OnCart" - товар в корзине -->
  <div v-if="buttonState === 'OnCart'" class="btn-checkout-page btn-checkout-page--on-cart">
    <button 
      class="btn-cart-status"
      @click="handleMainButtonClick"
      :disabled="isLoading"
    >
      <div class="btn-cart-status__text">
        <div class="btn-cart-status__title">В корзине</div>
        <div class="btn-cart-status__subtitle">перейти</div>
      </div>
    </button>
    
    <div class="quantity-controls">
      <button 
        class="quantity-controls__btn quantity-controls__btn--minus"
        @click="decrementQuantity"
        :disabled="isLoading"
        aria-label="Уменьшить количество"
      >
        <svg class="quantity-controls__icon" viewBox="0 0 20 20" fill="none">
          <path d="M4 10h12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        </svg>
      </button>
      
      <span class="quantity-controls__value">{{ cartItemQuantity }}</span>
      
      <button 
        class="quantity-controls__btn quantity-controls__btn--plus"
        @click="incrementQuantity"
        :disabled="isLoading"
        aria-label="Увеличить количество"
      >
        <svg class="quantity-controls__icon" viewBox="0 0 20 20" fill="none">
          <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        </svg>
      </button>
    </div>
  </div>

  <!-- Все остальные состояния -->
  <button 
    v-else
    class="btn-checkout-page" 
    type="button" 
    @click="handleMainButtonClick"
    :disabled="isLoading"
    :class="[
      `btn-checkout-page--${buttonState.toLowerCase()}`,
      { 'btn-checkout-page--hover': buttonState === 'AddToCart' }
    ]"
  >
    <!-- Состояние загрузки -->
    <div v-if="buttonState === 'Loading'" class="btn-checkout-page__spinner">
      <svg class="btn-checkout-page__spinner-icon" viewBox="0 0 20 20" fill="none">
        <path d="M10 2a8 8 0 018 8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
      </svg>
    </div>
    
    <!-- Текст кнопки -->
    <span v-else class="btn-checkout-page__text">
      <template v-if="buttonState === 'AddToCart'">Добавить в корзину</template>
      <template v-else-if="buttonState === 'NoStock'">Оставить заявку</template>
      <template v-else-if="buttonState === 'GoToAnalogue'">Перейти на страницу аналога</template>
    </span>
  </button>

  <!-- Модальное окно для заявки -->
  <FormCallUs ref="formCallUsRef" />
</template>

<style scoped>
/* Базовые стили кнопки */
.btn-checkout-page {
  width: 100%;
  height: 50px;
  border: none;
  border-radius: 8px;
  font-family: 'Inter', sans-serif;
  font-weight: 700;
  font-size: 16px;
  line-height: 1;
  color: white;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  box-sizing: border-box;
}

/* Состояние "Добавить в корзину" */
.btn-checkout-page--addtocart {
  background-color: #009afe;
}

.btn-checkout-page--addtocart:hover {
  background-color: #46b6ff;
  box-shadow: 0px 4px 6px 0px rgba(93, 158, 200, 0.25);
}

/* Состояние загрузки */
.btn-checkout-page--loading {
  background-color: #009afe;
  cursor: not-allowed;
}

/* Состояние "Нет в наличии" */
.btn-checkout-page--nostock {
  background-color: #009afe;
}

/* Состояние "Перейти на аналог" */
.btn-checkout-page--gotoanalogue {
  background-color: #009afe;
}

/* Контейнер для состояния "В корзине" */
.btn-checkout-page--on-cart {
  display: flex;
  gap: 8px;
  align-items: center;
  width: 100%;
  height: 50px;
}

/* Кнопка статуса корзины */
.btn-cart-status {
  flex: 1;
  height: 50px;
  background-color: #3ed370;
  border: none;
  border-radius: 8px;
  color: white;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 12px 28px;
  min-width: 0;
}

.btn-cart-status:hover {
  background-color: #2bc55a;
}

.btn-cart-status__text {
  display: flex;
  flex-direction: column;
  align-items: center;
  line-height: 1;
}

.btn-cart-status__title {
  font-family: 'Inter', sans-serif;
  font-weight: 700;
  font-size: 14px;
  margin-bottom: 2px;
}

.btn-cart-status__subtitle {
  font-family: 'Inter', sans-serif;
  font-weight: 500;
  font-size: 12px;
}

/* Контролы количества */
.quantity-controls {
  display: flex;
  align-items: center;
  gap: 16px;
  height: 50px;
}

.quantity-controls__btn {
  width: 50px;
  height: 50px;
  background-color: #e0f3ff;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 6px;
}

.quantity-controls__btn:hover {
  background-color: #cceeff;
}

.quantity-controls__btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.quantity-controls__icon {
  width: 20px;
  height: 20px;
  color: #009afe;
}

.quantity-controls__value {
  font-family: 'Inter', sans-serif;
  font-weight: 700;
  font-size: 14px;
  color: #222222;
  min-width: 20px;
  text-align: center;
}

/* Спиннер загрузки */
.btn-checkout-page__spinner {
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-checkout-page__spinner-icon {
  width: 20px;
  height: 20px;
  animation: spin 1s linear infinite;
}

/* Текст кнопки */
.btn-checkout-page__text {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Анимации */
@keyframes spin {
  from { 
    transform: rotate(0deg); 
  }
  to { 
    transform: rotate(360deg); 
  }
}

/* Адаптивность */
@media (max-width: 768px) {
  .btn-checkout-page {
    font-size: 14px;
    padding: 12px 20px;
  }
  
  .quantity-controls {
    gap: 12px;
  }
  
  .quantity-controls__btn {
    width: 44px;
    height: 44px;
  }
  
  .btn-cart-status__title {
    font-size: 13px;
  }
  
  .btn-cart-status__subtitle {
    font-size: 11px;
  }
}
</style>