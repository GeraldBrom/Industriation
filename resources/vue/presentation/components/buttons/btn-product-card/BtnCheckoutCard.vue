<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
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
const isCardHovered = ref(false)

const isLoading = computed(() => cartStore.isLoading)
const isInCart = computed(() => {
  if (!props.productId) return false
  const productId = typeof props.productId === 'string' ? parseInt(props.productId) : props.productId
  return cartStore.hasItem(productId)
})

const buttonLabel = computed(() => {
  if (isSuccess.value) {
    return 'В корзине'
  }
  if (isInCart.value) {
    return 'В корзине'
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
  
  try {
    const success = await cartStore.addToCart(productId, props.quantity)
    
    if (success) {
      isSuccess.value = true
      emit('added', props.productId)
      
      // Сбросить состояние успеха через 2 секунды
      setTimeout(() => {
        isSuccess.value = false
      }, 2000)
    }
  } catch (error) {
    console.error('Ошибка при добавлении в корзину:', error)
    // В случае ошибки не показываем состояние успеха
  }
}

// Отслеживание наведения на карточку продукта
let cardHoverHandlers: { enter: () => void; leave: () => void } | null = null

onMounted(() => {
  const productCard = document.querySelector(`[data-product-gallery="${props.productId}"]`)?.closest('.product-card') as HTMLElement
  if (productCard) {
    const handleCardMouseEnter = () => {
      isCardHovered.value = true
    }
    const handleCardMouseLeave = () => {
      isCardHovered.value = false
    }
    
    productCard.addEventListener('mouseenter', handleCardMouseEnter)
    productCard.addEventListener('mouseleave', handleCardMouseLeave)
    
    // Сохраняем ссылки для очистки
    cardHoverHandlers = {
      enter: handleCardMouseEnter,
      leave: handleCardMouseLeave
    }
  }
})

onUnmounted(() => {
  const productCard = document.querySelector(`[data-product-gallery="${props.productId}"]`)?.closest('.product-card') as HTMLElement
  if (productCard && cardHoverHandlers) {
    productCard.removeEventListener('mouseenter', cardHoverHandlers.enter)
    productCard.removeEventListener('mouseleave', cardHoverHandlers.leave)
    cardHoverHandlers = null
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
    :class="{ 
      'loading': isLoading, 
      'success': isSuccess || isInCart,
      'card-hovered': isCardHovered && !isLoading
    }"
  >
    <img v-if="!isLoading && !isSuccess && !isInCart" src="/assets/icons/ui/plus.svg" alt="Добавить"/>
    <img v-if="!isLoading && (isSuccess || isInCart)" src="/assets/icons/cart/cart-btn-succes.svg" alt="Перейти в корзину"/>
    <span v-if="!isLoading && !isSuccess && !isInCart" class="btn-text">В корзину</span>
    <span v-if="!isLoading && (isSuccess || isInCart)" class="btn-text">В корзине</span>
    <img v-if="isLoading" src="/assets/icons/ui/loading-btn.svg" alt="Загрузка..." class="loading-spinner"/>
  </button>
</template>

<style scoped>
.btn-checkout-card {
  width: 44px;
  height: 44px;
  background: #009afe;
  color: white;
  border: none;
  border-radius: 16px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 12px;
  box-sizing: border-box;
  overflow: hidden;
  font-weight: 500;
  font-size: 16px;
}

img {
  width: 20px;
  height: 20px;
  flex-shrink: 0;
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
  display: none; /* Полностью скрываем в компактном состоянии */
}

/* Hover эффект - расширение кнопки с текстом */
.btn-checkout-card:hover:not(.success):not(.loading),
.btn-checkout-card.card-hovered {
  width: 130px;
  background: #46b6ff;
  box-shadow: 0px 4px 10px 0px rgba(23, 151, 234, 0.5);
  gap: 10px; /* Gap согласно дизайну Figma */
}

.btn-checkout-card:hover:not(.success):not(.loading) .btn-text,
.btn-checkout-card.card-hovered .btn-text {
  display: block; /* Показываем текст */
  opacity: 1;
  width: auto;
  margin-left: 0; /* Убираем margin, используем gap */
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

/* Состояние успеха - зеленая кнопка (компактная) */
.btn-checkout-card.success {
  width: 44px; /* Остается компактной */
  background: #39c981;
}

/* Состояние успеха при hover на карточку - расширяется */
.btn-checkout-card.success.card-hovered {
  width: 130px;
  background: #39c981;
  gap: 10px; /* Gap согласно дизайну Figma */
}

.btn-checkout-card.success.card-hovered .btn-text {
  display: block; /* Показываем текст */
  opacity: 1;
  width: auto;
  margin-left: 0; /* Убираем margin, используем gap */
}

.btn-checkout-card.success:hover {
  background: #39c981;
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
