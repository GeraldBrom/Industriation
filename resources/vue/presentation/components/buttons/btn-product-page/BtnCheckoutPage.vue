<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useCartStore } from '../../../../stores/cartStore'

interface Props {
  productId?: number | string
  quantity?: number
  ariaLabel?: string
}

interface Emits {
  (e: 'click', productId?: number | string): void
  (e: 'added', productId?: number | string): void
}

const props = withDefaults(defineProps<Props>(), {
  productId: undefined,
  quantity: 1,
  ariaLabel: 'Добавить в корзину'
})

const emit = defineEmits<Emits>()

const cartStore = useCartStore()
const isSuccess = ref(false)

const isLoading = computed(() => cartStore.isLoading)
const isInCart = computed(() => {
  if (!props.productId) return false
  const productId = typeof props.productId === 'string' ? parseInt(props.productId) : props.productId
  return cartStore.hasItem(productId)
})

const buttonLabel = computed(() => {
  if (isSuccess.value) {
    return 'Перейти в корзину'
  }
  if (isInCart.value) {
    return 'Перейти в корзину'
  }
  return props.ariaLabel
})

// Функция для получения текущего количества из счетчика
const getCurrentQuantity = (): number => {
  const quantityInput = document.querySelector('.quantity__input') as HTMLInputElement
  if (quantityInput) {
    return parseInt(quantityInput.value) || 1
  }
  return props.quantity || 1
}

const handleClick = async (event: Event) => {
  event.preventDefault()
  event.stopPropagation()
  
  if (isLoading.value || !props.productId) return
  
  // Если кнопка в состоянии успеха (зеленая) или товар уже в корзине, переходим в корзину
  if (isSuccess.value || isInCart.value) {
    window.location.href = '/cart'
    return
  }
  
  emit('click', props.productId)
  
  const productId = typeof props.productId === 'string' ? parseInt(props.productId) : props.productId
  const currentQuantity = getCurrentQuantity()
  
  const success = await cartStore.addToCart(productId, currentQuantity)
  
  if (success) {
    isSuccess.value = true
    emit('added', props.productId)
    
    // Сбросить состояние успеха через 3 секунды
    setTimeout(() => {
      isSuccess.value = false
    }, 3000)
  }
}

// Инициализация при монтировании компонента
onMounted(() => {
  // Загружаем корзину если она пустая
  if (cartStore.isEmpty) {
    cartStore.fetchCart()
  }
})
</script>

<template>
  <button 
    class="btn btn--primary btn--full-width btn-checkout-page" 
    type="button" 
    @click="handleClick"
    :aria-label="buttonLabel"
    :title="buttonLabel"
    :disabled="isLoading"
    :class="{ 
      'btn--loading': isLoading, 
      'btn--success': isSuccess || isInCart,
      'btn--in-cart': isInCart && !isSuccess
    }"
  >
    <span v-if="isLoading" class="btn__spinner">
      <svg class="btn__spinner-icon" viewBox="0 0 24 24">
        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" fill="none" stroke-dasharray="31.416" stroke-dashoffset="31.416">
          <animate attributeName="stroke-dasharray" dur="2s" values="0 31.416;15.708 15.708;0 31.416" repeatCount="indefinite"/>
          <animate attributeName="stroke-dashoffset" dur="2s" values="0;-15.708;-31.416" repeatCount="indefinite"/>
        </circle>
      </svg>
      Добавление...
    </span>
    <span v-else-if="isSuccess">
      ✓ Товар добавлен
    </span>
    <span v-else-if="isInCart">
      Перейти в корзину
    </span>
    <span v-else>
      {{ buttonLabel }}
    </span>
  </button>
</template>

<style scoped>
.btn-checkout-page {
  position: relative;
  overflow: hidden;
  transition: all 0.3s ease;
}

.btn--loading {
  cursor: not-allowed;
  opacity: 0.8;
}

.btn--success {
  background: #28a745 !important;
  border-color: #28a745 !important;
  
  &:hover {
    background: #218838 !important;
    border-color: #218838 !important;
  }
}

.btn--in-cart {
  background: #17a2b8 !important;
  border-color: #17a2b8 !important;
  
  &:hover {
    background: #138496 !important;
    border-color: #138496 !important;
  }
}

.btn__spinner {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.btn__spinner-icon {
  width: 20px;
  height: 20px;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from { 
    transform: rotate(0deg); 
  }
  to { 
    transform: rotate(360deg); 
  }
}

/* Анимация успешного добавления */
.btn--success {
  animation: successPulse 0.6s ease-out;
}

@keyframes successPulse {
  0% {
    transform: scale(1);
  }
  50% {
    transform: scale(1.05);
  }
  100% {
    transform: scale(1);
  }
}
</style>