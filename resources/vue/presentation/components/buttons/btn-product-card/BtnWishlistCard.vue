<template>
  <button 
    class="btn-wishlist-card" 
    :class="{ 'active': isActive, 'small': size === 'small' }"
    type="button" 
    @click="handleClick"
    :aria-label="ariaLabel"
  >
    <div class="icon-container">
      <img 
        class="icon empty" 
        :class="{ 'visible': !isActive }"
        src="/assets/icons/wishlist/wishlist-heart-empty.svg" 
        alt="wishlist"
      >
      <img 
        class="icon fill" 
        :class="{ 'visible': isActive }"
        src="/assets/icons/wishlist/wishlist-heart-fill.svg" 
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
  size?: 'normal' | 'small'
}

interface Emits {
  (e: 'click', productId: number | string | undefined, isActive: boolean): void
  (e: 'toggle', productId: number | string | undefined, isActive: boolean): void
}

const props = withDefaults(defineProps<Props>(), {
  productId: undefined,
  ariaLabel: 'Добавить в избранное',
  initialActive: false,
  size: 'normal'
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
  padding: 0;
}

.btn-wishlist-card.small {
  width: 20px;
  height: 20px;
}

.btn-wishlist-card:hover {
  transform: scale(1.1);
}

.btn-wishlist-card.active {
  animation: wishlistBoost 0.5s ease-in-out;
}

.icon-container {
  position: relative;
  width: 30px;
  height: 30px;
}

.btn-wishlist-card.small .icon-container {
  width: 20px;
  height: 20px;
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

.btn-wishlist-card.small .icon {
  width: 20px;
  height: 20px;
}

.icon.visible {
  opacity: 1;
  transform: scale(1);
}

.icon.fill.visible {
  animation: wishlistIn 0.4s ease-out;
}

/* Анимация при активации */
@keyframes wishlistBoost {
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

/* Анимация появления заполненного сердечка */
@keyframes wishlistIn {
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