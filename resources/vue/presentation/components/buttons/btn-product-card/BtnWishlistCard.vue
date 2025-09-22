<template>
  <button
    class="btn-wishlist-card"
    :class="{
      'active': isActive,
      'small': size === 'small',
      'loading': isLoading,
      'with-text': showText,
      'product-actions__button': showText
    }"
    type="button"
    @click="handleClick"
    :aria-label="ariaLabel"
    :disabled="isLoading"
  >
    <div class="icon-container" :class="{ 'product-actions__vue-btn': showText }">
      <div v-if="isLoading" class="loading-spinner"></div>
      <img
        v-else
        class="icon empty"
        :class="{ 'visible': !isActive }"
        src="/assets/icons/wishlist/wishlist-heart-empty.svg"
        alt="wishlist"
      >
      <img
        v-if="!isLoading"
        class="icon fill"
        :class="{ 'visible': isActive }"
        src="/assets/icons/wishlist/wishlist-heart-fill.svg"
        alt="wishlist active"
      >
    </div>
    <span v-if="showText" class="product-actions__text">{{ text }}</span>
  </button>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useWishlistStore } from '../../../../stores/wishlistStore'
import BaseProductActionButton from './BaseProductActionButton.vue'

interface Props {
  productId?: number | string
  ariaLabel?: string
  initialActive?: boolean
  size?: 'normal' | 'small'
  showText?: boolean
  text?: string
}

interface Emits {
  (e: 'click', productId: number | string | undefined, isActive: boolean): void
  (e: 'toggle', productId: number | string | undefined, isActive: boolean): void
}

const props = withDefaults(defineProps<Props>(), {
  productId: undefined,
  ariaLabel: 'Добавить в избранное',
  initialActive: false,
  size: 'normal',
  showText: false,
  text: 'В избранное'
})

const emit = defineEmits<Emits>()

const { 
  isInWishlist, 
  toggleWishlist, 
  isLoading: wishlistLoading,
  initWishlist 
} = useWishlist()

const isLoading = ref(false)

// Вычисляемое свойство для определения активного состояния
const isActive = computed(() => {
  if (props.productId) {
    const productIdNum = typeof props.productId === 'string' 
      ? parseInt(props.productId, 10) 
      : props.productId
    return isInWishlist(productIdNum)
  }
  return props.initialActive
})

const handleClick = async (event: Event) => {
  event.preventDefault()
  event.stopPropagation()
  
  if (!props.productId || isLoading.value) {
    return
  }

  const productIdNum = typeof props.productId === 'string' 
    ? parseInt(props.productId, 10) 
    : props.productId

  if (isNaN(productIdNum)) {
    console.error('Invalid product ID:', props.productId)
    return
  }

  isLoading.value = true

  try {
    const success = await toggleWishlist(productIdNum)
    
    if (success) {
      const newState = isInWishlist(productIdNum)
      emit('click', props.productId, newState)
      emit('toggle', props.productId, newState)
      
      // Генерируем глобальное событие для других компонентов
      if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent('wishlist:toggle', {
          detail: {
            productId: props.productId,
            isActive: newState
          }
        }))
      }
    }
  } catch (error) {
    console.error('Ошибка при переключении избранного:', error)
  } finally {
    isLoading.value = false
  }
}

// Инициализация wishlist происходит автоматически в композабле при первом использовании

// Слушатель для обновления состояния избранного
const handleWishlistStateUpdate = async (event: Event) => {
  const customEvent = event as CustomEvent
  // Состояние кнопки обновляется автоматически через computed свойство isActive
  // Не нужно принудительно переинициализировать - composable уже обновился
  const { wishlistItems } = customEvent.detail || {}
  
  if (props.productId && wishlistItems) {
    const productIdNum = typeof props.productId === 'string' 
      ? parseInt(props.productId, 10) 
      : props.productId
    
    // Проверяем, есть ли наш товар в списке избранного
    const isInWishlistNow = wishlistItems.includes(productIdNum)
    
  }
}

// Добавляем глобальные слушатели событий
if (typeof window !== 'undefined') {
  window.addEventListener('wishlist:state-updated', handleWishlistStateUpdate)
}

// Отслеживание изменений в общем состоянии загрузки wishlist
watch(wishlistLoading, (loading) => {
  if (!loading && isLoading.value) {
    isLoading.value = false
  }
})

// Очистка слушателей при размонтировании
onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('wishlist:state-updated', handleWishlistStateUpdate)
  }
})
</script>

<style scoped>
.btn-wishlist-card {
  width: 30px;
  height: 30px;
  border: none;
  background: transparent;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: transform 0.2s ease;
  position: relative;
  padding: 0;
}

.btn-wishlist-card.small {
  width: 20px;
  height: 20px;
}

.btn-wishlist-card.active {
  animation: wishlistBoost 0.5s ease-in-out;
}

.btn-wishlist-card.loading {
  pointer-events: none;
}

.loading-spinner {
  width: 16px;
  height: 16px;
  border: 2px solid #f3f3f3;
  border-top: 2px solid #007bff;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

.btn-wishlist-card.small .loading-spinner {
  width: 12px;
  height: 12px;
  border-width: 1px;
}

.icon-container {
  position: relative;
  width: 30px;
  height: 30px;
}

.btn-wishlist-card.small .icon-container {
  width: 20px;
  height: 20px;
}

.icon {
  position: absolute;
  top: 0;
  left: 0;
  width: 30px;
  height: 30px;
  transition: opacity 0.3s ease, transform 0.3s ease;
  opacity: 0;
  transform: scale(0.8);
}

.btn-wishlist-card.small .icon {
  width: 20px;
  height: 20px;
}

.icon.visible {
  opacity: 1;
  transform: scale(1);
}

.icon.fill.visible {
  animation: wishlistIn 0.4s ease-out;
}

/* Анимация при активации */
@keyframes wishlistBoost {
  0% {
    transform: scale(1);
  }
  30% {
    transform: scale(1.15) rotate(5deg);
  }
  60% {
    transform: scale(1) rotate(-2deg);
  }
  100% {
    transform: scale(1) rotate(0deg);
  }
}

/* Анимация появления заполненного сердечка */
@keyframes wishlistIn {
  0% {
    transform: scale(0.4);
    opacity: 0;
    rotate: -15deg;
  }
  50% {
    transform: scale(1.1);
    rotate: 5deg;
  }
  100% {
    transform: scale(1);
    opacity: 1;
    rotate: 0deg;
  }
}

/* Анимация спиннера */
@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Стили для кнопки с текстом */
.btn-wishlist-card.with-text {
  width: auto !important;
  height: auto !important;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 0;
  background: none;
  border: none;
}

.btn-wishlist-card.with-text .icon-container {
  width: 30px;
  height: 30px;
  flex-shrink: 0;
}

.btn-wishlist-card.with-text .product-actions__text {
  font-size: 14px;
  color: inherit;
  margin: 0;
}
</style>