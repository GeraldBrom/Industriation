<template>
  <button 
    class="btn-wishlist-card" 
    :class="{ 'active': isActive }"
    type="button" 
    @click="handleClick"
    :aria-label="ariaLabel"
  >
    <div class="icon-container">
      <img 
        class="icon empty" 
        :class="{ 'visible': !isActive }"
        src="/assets/icons/wishlist-heart-empty.svg" 
        alt="wishlist"
      >
      <img 
        class="icon fill" 
        :class="{ 'visible': isActive }"
        src="/assets/icons/wishlist-heart-fill.svg" 
        alt="wishlist active"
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
  ariaLabel: 'Добавить в избранное',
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
}

.btn-wishlist-card:hover {
  transform: scale(1.1);
}

.btn-wishlist-card.active {
  animation: heartBeat 0.6s ease-in-out;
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
  animation: fillIn 0.4s ease-out;
}

@keyframes heartBeat {
  0% {
    transform: scale(1);
  }
  25% {
    transform: scale(1.2);
  }
  50% {
    transform: scale(1);
  }
  75% {
    transform: scale(1.1);
  }
  100% {
    transform: scale(1);
  }
}

@keyframes fillIn {
  0% {
    transform: scale(0.5);
    opacity: 0;
  }
  50% {
    transform: scale(1.2);
  }
  100% {
    transform: scale(1);
    opacity: 1;
  }
}
</style>
