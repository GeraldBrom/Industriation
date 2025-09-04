<script setup lang="ts">
import { computed, onMounted, onUnmounted } from 'vue'
import { useCompare } from '../../../composables/useCompare'

// Используем composable для управления сравнением
const { compareCount, hasItems, initCompare } = useCompare()

// Computed для отображения количества товаров
const itemsCount = computed(() => compareCount.value)
const hasCompareItems = computed(() => hasItems.value)

// Слушатель для обновления состояния сравнения
const handleCompareUpdate = async (event: Event) => {
  console.log('CompareCounter: получено событие обновления сравнения')
  // Не нужно принудительно переинициализировать - composable уже обновился
}

// Слушатель для событий добавления/удаления товаров
const handleCompareToggle = async (event: Event) => {
  const customEvent = event as CustomEvent
  console.log('CompareCounter: товар добавлен/удален из сравнения', customEvent.detail)
  // Не нужно принудительно переинициализировать - composable уже обновился
}

// Добавляем глобальные слушатели событий
if (typeof window !== 'undefined') {
  window.addEventListener('compare:state-updated', handleCompareUpdate)
  window.addEventListener('compare:toggle', handleCompareToggle)
  window.addEventListener('compare:cleared', handleCompareUpdate)
}

// Загружаем сравнение при монтировании если оно еще не загружено
onMounted(async () => {
  await initCompare()
})

// Очистка слушателей при размонтировании
onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('compare:state-updated', handleCompareUpdate)
    window.removeEventListener('compare:toggle', handleCompareToggle)
    window.removeEventListener('compare:cleared', handleCompareUpdate)
  }
})
</script>

<template>
  <div 
    v-if="hasCompareItems" 
    class="header__action-counter"
    :class="{ 'header__action-counter--visible': hasCompareItems }"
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
