<template>
  <BaseProductActionButton
    :product-id="productId"
    :aria-label="ariaLabel"
    :initial-active="initialActive"
    :size="size"
    :show-text="showText"
    :text="text"
    empty-icon="/assets/icons/compare/compare-empty.svg"
    fill-icon="/assets/icons/compare/compare-fill.svg"
    icon-alt="compare"
    base-class="btn-compare-card"
    animation-class="compare-active"
    ref="baseButton"
    @click="handleClick"
    @toggle="handleToggle"
  />
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useCompareStore } from '../../../../stores/compareStore'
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
  ariaLabel: 'Сравнить товар',
  initialActive: false,
  size: 'normal',
  showText: false,
  text: 'В сравнение'
})

const emit = defineEmits<Emits>()

const compareStore = useCompareStore()
const baseButton = ref<InstanceType<typeof BaseProductActionButton>>()

// Обновляем состояние кнопки при изменении товара
watch(() => props.productId, (newId) => {
  if (newId && baseButton.value) {
    baseButton.value.setActive(compareStore.isInCompare(Number(newId)))
  }
}, { immediate: true })

// Отслеживаем изменения в compareItems для обновления состояния
watch(() => compareStore.compareItems, () => {
  if (props.productId && baseButton.value) {
    baseButton.value.setActive(compareStore.isInCompare(Number(props.productId)))
  }
}, { deep: true })

// Слушатель для обновления состояния кнопки
const handleCompareStateUpdate = (event: Event) => {
  const customEvent = event as CustomEvent
  if (customEvent.detail && customEvent.detail.compareItems && props.productId && baseButton.value) {
    baseButton.value.setActive(customEvent.detail.compareItems.includes(Number(props.productId)))
  }
}

const handleClick = async (productId: number | string | undefined, isActive: boolean) => {
  if (!productId || !baseButton.value) return

  try {
    baseButton.value.setLoading(true)

    const success = await compareStore.toggleCompare(Number(productId))

    if (success) {
      const newState = compareStore.isInCompare(Number(productId))
      baseButton.value.setActive(newState)
      emit('click', productId, newState)
      emit('toggle', productId, newState)
    }
  } catch (error) {
    console.error('Ошибка переключения сравнения:', error)
  } finally {
    baseButton.value.setLoading(false)
  }
}

const handleToggle = async (productId: number | string | undefined, isActive: boolean) => {
  // Логика уже обработана в handleClick
}

onMounted(() => {
  // Инициализируем store если не инициализирован
  if (!compareStore.isInitialized) {
    compareStore.initCompare()
  }

  // Устанавливаем начальное состояние
  if (props.productId && baseButton.value) {
    baseButton.value.setActive(props.initialActive || compareStore.isInCompare(Number(props.productId)))
  }

  // Добавляем слушатели событий
  if (typeof window !== 'undefined') {
    window.addEventListener('compare:state-updated', handleCompareStateUpdate)
  }
})

onUnmounted(() => {
  // Удаляем слушатели событий
  if (typeof window !== 'undefined') {
    window.removeEventListener('compare:state-updated', handleCompareStateUpdate)
  }
})
</script>

<style scoped>
/* Специфичные стили для compare кнопки */
.btn-compare-card.compare-active {
  animation: compareBoost 0.5s ease-in-out;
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
</style>