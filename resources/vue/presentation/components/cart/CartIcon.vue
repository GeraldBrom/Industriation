<script setup lang="ts">
import { computed } from 'vue'
import { useCartStore } from '../../../stores/cartStore'

interface Props {
  showCount?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  showCount: true
})

const cartStore = useCartStore()

const itemsCount = computed(() => cartStore.itemsCount)
const hasItems = computed(() => !cartStore.isEmpty)
</script>

<template>
  <div class="cart-icon">
    <img src="/assets/icons/cart.svg" alt="Корзина" class="cart-icon__image" />
    <span 
      v-if="showCount && hasItems" 
      class="cart-icon__count"
      :class="{ 'has-items': hasItems }"
    >
      {{ itemsCount }}
    </span>
  </div>
</template>

<style scoped>
.cart-icon {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.cart-icon__image {
  width: 24px;
  height: 24px;
  filter: var(--icon-filter, none);
}

.cart-icon__count {
  position: absolute;
  top: -8px;
  right: -8px;
  background: #ff4757;
  color: white;
  border-radius: 50%;
  width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 600;
  line-height: 1;
  border: 2px solid white;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
  animation: pulse 0.3s ease-in-out;
}

.cart-icon__count.has-items {
  animation: bounce 0.5s ease-in-out;
}

@keyframes pulse {
  0% { transform: scale(1); }
  50% { transform: scale(1.1); }
  100% { transform: scale(1); }
}

@keyframes bounce {
  0% { transform: scale(1); }
  25% { transform: scale(1.2); }
  50% { transform: scale(0.9); }
  100% { transform: scale(1); }
}
</style>