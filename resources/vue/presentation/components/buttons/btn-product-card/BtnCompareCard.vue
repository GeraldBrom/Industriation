<template>
  <button 
    class="btn-compare-card" 
    :class="{ 'active': isActive }"
    type="button" 
    @click="handleClick"
    :aria-label="ariaLabel"
  >
    <div class="icon-container">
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
  </button>
</template>

<script setup lang="ts">
import { ref } from 'vue'

interface Props {
  productId?: number | string
  ariaLabel?: string
  initialActive?: boolean
}

interface Emits {
  (e: 'click', productId: number | string | undefined, isActive: boolean): void
  (e: 'toggle', productId: number | string | undefined, isActive: boolean): void
}

const props = withDefaults(defineProps<Props>(), {
  productId: undefined,
  ariaLabel: 'Сравнить товар',
  initialActive: false
})

const emit = defineEmits<Emits>()

const isActive = ref(props.initialActive)

const handleClick = (event: Event) => {
  event.preventDefault()
  event.stopPropagation()
  
  isActive.value = !isActive.value
  
  emit('click', props.productId, isActive.value)
  emit('toggle', props.productId, isActive.value)
}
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

.btn-compare-card:hover {
  transform: scale(1.1);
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
</style>
