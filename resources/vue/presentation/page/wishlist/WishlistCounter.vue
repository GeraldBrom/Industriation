<script setup lang="ts">
import { computed, onMounted, onUnmounted } from 'vue'
import { useWishlistStore } from '../../../stores/wishlistStore'

// Используем store напрямую для лучшей реактивности
const wishlistStore = useWishlistStore()

// Computed для отображения количества товаров
const itemsCount = computed(() => wishlistStore.wishlistCount)
const hasWishlistItems = computed(() => wishlistStore.hasItems)

// Слушатель для обновления состояния избранного
const handleWishlistUpdate = async (event: Event) => {
  // Store автоматически обновляется, но для надежности переинициализируем
  await wishlistStore.initWishlist(true)
}

// Слушатель для событий добавления/удаления товаров
const handleWishlistToggle = async (event: Event) => {
  // Store уже обновлен через события
  // Ничего дополнительного делать не нужно, состояние автоматически обновится
}

// Добавляем глобальные слушатели событий
if (typeof window !== 'undefined') {
  window.addEventListener('wishlist:state-updated', handleWishlistUpdate)
  window.addEventListener('wishlist:toggle', handleWishlistToggle)
  window.addEventListener('wishlist:cleared', handleWishlistUpdate)
}

// Загружаем избранное при монтировании если оно еще не загружено
onMounted(async () => {
  await wishlistStore.initWishlist()
})

// Очистка слушателей при размонтировании
onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('wishlist:state-updated', handleWishlistUpdate)
    window.removeEventListener('wishlist:toggle', handleWishlistToggle)
    window.removeEventListener('wishlist:cleared', handleWishlistUpdate)
  }
})
</script>

<template>
  <div 
    v-if="hasWishlistItems" 
    class="header__action-counter"
    :class="{ 'header__action-counter--visible': hasWishlistItems }"
  >
    {{ itemsCount }}
  </div>
</template>

<style scoped>
.header__action-counter {
  position: absolute;
  top: -8px;
  right: -8px;
  background: var(--color-brand);
  color: white;
  border-radius: 50%;
  min-width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 600;
  line-height: 1;
  opacity: 0;
  transform: scale(0.8);
  transition: all 0.2s ease;
  z-index: 1;
}

.header__action-counter--visible {
  opacity: 1;
  transform: scale(1);
}

/* Анимация при изменении числа */
@keyframes bounce {
  0%, 20%, 53%, 80%, 100% {
    transform: scale(1);
  }
  40%, 43% {
    transform: scale(1.1);
  }
}

.header__action-counter--visible {
  animation: bounce 0.6s ease;
}
</style>
