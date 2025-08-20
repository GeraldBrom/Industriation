<script setup lang="ts">
import { ref, onMounted } from 'vue'

interface Props {
  productId?: number | string
  ariaLabel?: string
}

interface Emits {
  (e: 'click', productId?: number | string): void
}

const props = withDefaults(defineProps<Props>(), {
  productId: undefined,
  ariaLabel: 'Добавить в корзину'
})

const emit = defineEmits<Emits>()

const isLoading = ref(false)

onMounted(() => {
  console.log('BtnCheckoutCard mounted with props:', props)
})

const handleClick = (event: Event) => {
  event.preventDefault()
  event.stopPropagation()
  
  if (isLoading.value) return
  
  isLoading.value = true
  console.log('BtnCheckoutCard clicked for product:', props.productId)
  
  emit('click', props.productId)
  
  // Имитация загрузки
  setTimeout(() => {
    isLoading.value = false
  }, 1000)
}
</script>

<template>
  <button 
    class="btn-checkout-card" 
    type="button" 
    @click="handleClick"
    :aria-label="ariaLabel"
    :title="ariaLabel"
    :disabled="isLoading"
    :class="{ 'loading': isLoading }"
  >
    <img v-if="!isLoading" src="/assets/icons/plus.svg" alt="Добавить"/>
    <span v-else class="loading-spinner">⟳</span>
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
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

img {
  width: 20px;
  height: 20px;
}

.btn-checkout-card:hover {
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

.loading-spinner {
  animation: spin 1s linear infinite;
  font-size: 16px;
  line-height: 1;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}
</style>
