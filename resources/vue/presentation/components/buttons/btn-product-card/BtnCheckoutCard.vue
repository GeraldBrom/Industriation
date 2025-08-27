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
  
  const success = await cartStore.addToCart(productId, props.quantity)
  
  if (success) {
    isSuccess.value = true
    emit('added', props.productId)
    
    // Сбросить состояние успеха через 2 секунды
    setTimeout(() => {
      isSuccess.value = false
    }, 2000)
  }
}

// Загружаем корзину при монтировании компонента
onMounted(async () => {
  // Загружаем корзину только если она еще не загружена
  if (!cartStore.cart) {
    await cartStore.fetchCart()
  }
})
</script>

<template>
  <button 
    class="btn-checkout-card" 
    type="button" 
    @click="handleClick"
    :aria-label="buttonLabel"
    :title="buttonLabel"
    :disabled="isLoading"
    :class="{ 'loading': isLoading, 'success': isSuccess || isInCart }"
  >
    <img v-if="!isLoading && !isSuccess && !isInCart" src="/assets/icons/plus.svg" alt="Добавить"/>
    <img v-if="!isLoading && (isSuccess || isInCart)" src="/assets/icons/cart-btn-succes.svg" alt="Перейти в корзину"/>
    <span v-if="!isLoading && !isSuccess && !isInCart" class="btn-text">В корзину</span>
    <span v-if="!isLoading && (isSuccess || isInCart)" class="btn-text">В корзину</span>
    <img v-if="isLoading" src="/assets/icons/loading-btn.svg" alt="Загрузка..." class="loading-spinner"/>
  </button>
</template>

<style scoped>
.btn-checkout-card {
  width: 44px;
  height: 44px;
  background: rgba(0, 123, 255, 0.9);
  color: white;
  border: none;
  border-radius: 16px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
  overflow: hidden;
}

img {
  width: 20px;
  height: 20px;
}

.btn-text {
  opacity: 0;
  width: 0;
  margin-left: 0;
  font-size: 16px;
  font-weight: 500;
  white-space: nowrap;
  transition: all 0.3s ease;
  overflow: hidden;
}



.btn-checkout-card:hover:not(.success) {
  background: rgba(0, 123, 255, 1);
  transform: scale(1.05);
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
}

.btn-checkout-card:active {
  transform: scale(0.95);
}

.btn-checkout-card img {
  pointer-events: none;
  display: block;
}

.btn-checkout-card.loading {
  opacity: 0.7;
  cursor: not-allowed;
}

.btn-checkout-card.success {
  background: #39C981;
}

.btn-checkout-card.success:hover {
  background: #39C981;
  transform: scale(1.05);
  box-shadow: 0 4px 8px rgba(57, 201, 129, 0.3);
}

.loading-spinner {
  animation: spin 1s linear infinite;
  width: 20px;
  height: 20px;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}
</style>
