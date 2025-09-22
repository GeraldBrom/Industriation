<template>
  <BaseProductActionButton
    :product-id="productId"
    :aria-label="ariaLabel"
    :initial-active="initialActive"
    :size="size"
    :show-text="showText"
    :text="text"
    empty-icon="/assets/icons/wishlist/wishlist-heart-empty.svg"
    fill-icon="/assets/icons/wishlist/wishlist-heart-fill.svg"
    icon-alt="wishlist"
    base-class="btn-wishlist-card"
    animation-class="wishlist-active"
    ref="baseButton"
    @click="handleClick"
    @toggle="handleToggle"
  />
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

const wishlistStore = useWishlistStore()
const baseButton = ref<InstanceType<typeof BaseProductActionButton>>()

// Обновляем состояние кнопки при изменении товара
watch(() => props.productId, (newId) => {
  if (newId && baseButton.value) {
    baseButton.value.setActive(wishlistStore.isInWishlist(Number(newId)))
  }
}, { immediate: true })

// Отслеживаем изменения в wishlistItems для обновления состояния
watch(() => wishlistStore.wishlistItems, () => {
  if (props.productId && baseButton.value) {
    baseButton.value.setActive(wishlistStore.isInWishlist(Number(props.productId)))
  }
}, { deep: true })

// Слушатель для обновления состояния кнопки
const handleWishlistStateUpdate = (event: Event) => {
  const customEvent = event as CustomEvent
  if (customEvent.detail && customEvent.detail.wishlistItems && props.productId && baseButton.value) {
    baseButton.value.setActive(customEvent.detail.wishlistItems.includes(Number(props.productId)))
  }
}

const handleClick = async (productId: number | string | undefined, isActive: boolean) => {
  if (!productId || !baseButton.value) return

  try {
    baseButton.value.setLoading(true)

    const success = await wishlistStore.toggleWishlist(Number(productId))

    if (success) {
      const newState = wishlistStore.isInWishlist(Number(productId))
      baseButton.value.setActive(newState)
      emit('click', productId, newState)
      emit('toggle', productId, newState)
    }
  } catch (error) {
    console.error('Ошибка переключения избранного:', error)
  } finally {
    baseButton.value.setLoading(false)
  }
}

const handleToggle = async (productId: number | string | undefined, isActive: boolean) => {
  // Логика уже обработана в handleClick
}

onMounted(() => {
  // Инициализируем store если не инициализирован
  if (!wishlistStore.isInitialized) {
    wishlistStore.initWishlist()
  }

  // Устанавливаем начальное состояние
  if (props.productId && baseButton.value) {
    baseButton.value.setActive(props.initialActive || wishlistStore.isInWishlist(Number(props.productId)))
  }

  // Добавляем слушатели событий
  if (typeof window !== 'undefined') {
    window.addEventListener('wishlist:state-updated', handleWishlistStateUpdate)
  }
})

onUnmounted(() => {
  // Удаляем слушатели событий
  if (typeof window !== 'undefined') {
    window.removeEventListener('wishlist:state-updated', handleWishlistStateUpdate)
  }
})
</script>

<style scoped>
/* Специфичные стили для wishlist кнопки */
.btn-wishlist-card.wishlist-active {
  animation: wishlistBoost 0.5s ease-in-out;
}

@keyframes wishlistBoost {
  0% {
    transform: scale(1);
  }
  30% {
    transform: scale(1.2) rotate(-5deg);
  }
  60% {
    transform: scale(1) rotate(2deg);
  }
  100% {
    transform: scale(1) rotate(0deg);
  }
}
</style>