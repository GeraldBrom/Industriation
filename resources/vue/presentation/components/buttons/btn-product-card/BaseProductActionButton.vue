<template>
  <button
    :class="buttonClasses"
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
        :src="emptyIcon"
        :alt="iconAlt"
      >
      <img
        v-if="!isLoading"
        class="icon fill"
        :class="{ 'visible': isActive }"
        :src="fillIcon"
        :alt="iconAlt + ' active'"
      >
    </div>
    <span v-if="showText" class="product-actions__text">{{ text }}</span>
  </button>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'

interface Props {
  productId?: number | string
  ariaLabel?: string
  initialActive?: boolean
  size?: 'normal' | 'small'
  showText?: boolean
  text?: string
  emptyIcon: string
  fillIcon: string
  iconAlt: string
  baseClass: string
  animationClass?: string
}

interface Emits {
  (e: 'click', productId: number | string | undefined, isActive: boolean): void
  (e: 'toggle', productId: number | string | undefined, isActive: boolean): void
}

const props = withDefaults(defineProps<Props>(), {
  productId: undefined,
  initialActive: false,
  size: 'normal',
  showText: false,
  animationClass: ''
})

const emit = defineEmits<Emits>()

const isActive = ref(props.initialActive)
const isLoading = ref(false)

// Computed для классов кнопки
const buttonClasses = computed(() => {
  const classes = [props.baseClass]

  if (isActive.value) classes.push('active')
  if (props.size === 'small') classes.push('small')
  if (isLoading.value) classes.push('loading')
  if (props.showText) classes.push('with-text', 'product-actions__button')
  if (props.animationClass && isActive.value) classes.push(props.animationClass)

  return classes.join(' ')
})

// Методы для управления состоянием
const setActive = (active: boolean) => {
  isActive.value = active
}

const setLoading = (loading: boolean) => {
  isLoading.value = loading
}

const handleClick = async (event: Event) => {
  event.preventDefault()
  event.stopPropagation()

  if (!props.productId || isLoading.value) return

  emit('click', props.productId, isActive.value)
  emit('toggle', props.productId, isActive.value)
}

// Добавляем слушатели для внешних обновлений состояния
const updateFromExternalEvent = (event: CustomEvent, eventPrefix: string) => {
  if (event.detail && event.detail.productId && props.productId) {
    if (Number(event.detail.productId) === Number(props.productId)) {
      if (event.detail.isActive !== undefined) {
        isActive.value = event.detail.isActive
      }
    }
  }

  // Обновление из массива items
  if (event.detail && event.detail[`${eventPrefix}Items`] && props.productId) {
    isActive.value = event.detail[`${eventPrefix}Items`].includes(Number(props.productId))
  }
}

// Экспонируем методы для родительского компонента
defineExpose({
  setActive,
  setLoading,
  isActive: computed(() => isActive.value),
  isLoading: computed(() => isLoading.value)
})

onMounted(() => {
  // Устанавливаем начальное состояние
  isActive.value = props.initialActive
})
</script>

<style scoped>
/* Базовые стили для всех кнопок */
.btn-wishlist-card,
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

.btn-wishlist-card.active,
.btn-compare-card.active {
  animation: actionBoost 0.5s ease-in-out;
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
  animation: actionIn 0.4s ease-out;
}

.loading-spinner {
  width: 20px;
  height: 20px;
  border: 2px solid #f3f3f3;
  border-top: 2px solid #3498db;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes actionBoost {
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

@keyframes actionIn {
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

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Стили для кнопки с текстом */
.with-text {
  width: auto !important;
  height: auto !important;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 0;
  background: none;
  border: none;
}

.with-text .icon-container {
  width: 30px;
  height: 30px;
  flex-shrink: 0;
}

.with-text .product-actions__text {
  font-size: 14px;
  color: inherit;
  margin: 0;
}

/* Специфичные стили для размеров */
.small {
  width: 24px;
  height: 24px;
}

.small .icon-container {
  width: 24px;
  height: 24px;
}

.small .icon {
  width: 24px;
  height: 24px;
}
</style>