<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { useCartStore } from '../../../stores/cartStore'

// Используем Pinia store для управления корзиной (тот же что и в кнопках)
const cartStore = useCartStore()

// Computed для отображения количества товаров
const itemsCount = computed(() => cartStore.itemsCount)
const hasItems = computed(() => itemsCount.value > 0)

// Загружаем корзину при монтировании если она еще не загружена
onMounted(async () => {
  if (!cartStore.cart) {
    await cartStore.fetchCart()
  }
})
</script>

<template>
  <div 
    v-if="hasItems" 
    class="header__action-counter"
    :class="{ 'header__action-counter--visible': hasItems }"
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
