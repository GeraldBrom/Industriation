<template>
  <button
    class="btn-compare-card"
    :class="{
      'active': isActive,
      'with-text': showText,
      'product-actions__button': showText
    }"
    type="button"
    @click="handleClick"
    :aria-label="ariaLabel"
  >
    <div class="icon-container" :class="{ 'product-actions__vue-btn': showText }">
      <img
        class="icon empty"
        :class="{ 'visible': !isActive }"
        src="/assets/icons/compare/compare-empty.svg"
        alt="compare"
      >
      <img
        class="icon fill"
        :class="{ 'visible': isActive }"
        src="/assets/icons/compare/compare-fill.svg"
        alt="compare active"
      >
    </div>
    <span v-if="showText" class="product-actions__text">{{ text }}</span>
  </button>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted, watch, nextTick } from 'vue'
import { useCompareStore } from '@stores/compareStore'

interface Props {
  productId?: number | string
  ariaLabel?: string
  initialActive?: boolean
  showText?: boolean
  text?: string
}

interface Emits {
  (e: 'click', productId: number | string | undefined, isActive: boolean): void
  (e: 'toggle', productId: number | string | undefined, isActive: boolean): void
}

const props = withDefaults(defineProps<Props>(), {
  productId: undefined,
  ariaLabel: 'Сравнить товар',
  initialActive: false,
  showText: false,
  text: 'В сравнение'
})

const emit = defineEmits<Emits>()

const compareStore = useCompareStore()
const isActive = ref(props.initialActive)

// Обновляем состояние кнопки при изменении товара
watch(() => props.productId, (newId) => {
  if (newId) {
    // Если есть начальное состояние от сервера, используем его, иначе проверяем store
    const initialState = props.initialActive !== undefined ? props.initialActive : compareStore.isInCompare(Number(newId))
    isActive.value = initialState
  }
}, { immediate: true })

// Отслеживаем изменения в compareItems для обновления состояния
watch(() => compareStore.compareItems, () => {
  if (props.productId) {
    isActive.value = compareStore.isInCompare(Number(props.productId))
  }
}, { deep: true })

// Слушатель для обновления состояния кнопки
const handleCompareStateUpdate = (event: Event) => {
  const customEvent = event as CustomEvent
  if (customEvent.detail && customEvent.detail.compareItems && props.productId) {
    isActive.value = customEvent.detail.compareItems.includes(Number(props.productId))
  }
}

const handleClick = async (event: Event) => {
  event.preventDefault()
  event.stopPropagation()

  if (!props.productId) return

  try {
    const success = await compareStore.toggleCompare(Number(props.productId))

    if (success) {
      // Обновляем состояние на основе текущего состояния в store
      const newState = compareStore.isInCompare(Number(props.productId))
      isActive.value = newState
      emit('click', props.productId, isActive.value)
      emit('toggle', props.productId, isActive.value)
    }
  } catch (error) {
    console.error('Ошибка переключения сравнения:', error)
  }
}

onMounted(() => {
  // Инициализируем store если не инициализирован
  if (!compareStore.isInitialized) {
    compareStore.initCompare()
  }

  // Устанавливаем начальное состояние
  if (props.productId) {
    // Используем переданное начальное состояние или проверяем store
    if (props.initialActive !== undefined) {
      isActive.value = props.initialActive
    } else {
      isActive.value = compareStore.isInCompare(Number(props.productId))
    }
  }

  // Добавляем слушатели событий
  if (typeof window !== 'undefined') {
    window.addEventListener('compare:state-updated', handleCompareStateUpdate)
  }

  // Помечаем компонент как инициализированный для скрытия статичного контента
  nextTick(() => {
    const element = document.querySelector(`[data-vue-component="BtnCompareCard"][data-product-id="${props.productId}"]`)
    if (element) {
      element.classList.add('vue-initialized')
    }
  })
})

onUnmounted(() => {
  // Удаляем слушатели событий
  if (typeof window !== 'undefined') {
    window.removeEventListener('compare:state-updated', handleCompareStateUpdate)
  }
})
</script>

<style scoped>
.btn-compare-card {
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
}

.btn-compare-card.active {
  animation: compareBoost 0.5s ease-in-out;
}

.icon-container {
  position: relative;
  width: 30px;
  height: 30px;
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

.icon.visible {
  opacity: 1;
  transform: scale(1);
}

.icon.fill.visible {
  animation: compareIn 0.4s ease-out;
}

.icon.fill {
  /* Убираем корректировку размера - используем стандартный размер */
  width: 30px;
  height: 30px;
  top: 0;
  left: 0;
}

@keyframes compareBoost {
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

@keyframes compareIn {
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

/* Стили для кнопки с текстом */
.btn-compare-card.with-text {
  width: auto !important;
  height: auto !important;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 0;
  background: none;
  border: none;
}

.btn-compare-card.with-text .icon-container {
  width: 30px;
  height: 30px;
  flex-shrink: 0;
}

.btn-compare-card.with-text .product-actions__text {
  font-size: 14px;
  color: inherit;
  margin: 0;
}
</style>