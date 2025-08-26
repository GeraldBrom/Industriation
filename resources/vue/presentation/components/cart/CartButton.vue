<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useCartStore } from '../../../stores/cartStore'
import CartModal from './CartModal.vue'
import CartIcon from './CartIcon.vue'

const cartStore = useCartStore()
const showModal = ref(false)

const itemsCount = computed(() => cartStore.itemsCount)
const isEmpty = computed(() => cartStore.isEmpty)

onMounted(() => {
  // Загрузим корзину при монтировании компонента
  cartStore.fetchCart()
})

const handleOpenModal = () => {
  showModal.value = true
  if (!cartStore.cart) {
    cartStore.fetchCart()
  }
}

const handleCloseModal = () => {
  showModal.value = false
}

const handleCheckout = () => {
  // Здесь будет логика перехода к оформлению заказа
  console.log('Переход к оформлению заказа')
  showModal.value = false
  // Например: router.push('/checkout')
}
</script>

<template>
  <div class="cart-button">
    <button 
      class="cart-button__trigger"
      @click="handleOpenModal"
      :class="{ 'has-items': !isEmpty }"
      aria-label="Открыть корзину"
      title="Корзина"
    >
      <cart-icon :show-count="true" />
    </button>

    <cart-modal
      :is-open="showModal"
      @close="handleCloseModal"
      @checkout="handleCheckout"
    />
  </div>
</template>

<style scoped>
.cart-button {
  position: relative;
}

.cart-button__trigger {
  background: none;
  border: none;
  cursor: pointer;
  padding: 8px;
  border-radius: 8px;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
}

.cart-button__trigger:hover {
  background: rgba(0, 0, 0, 0.05);
}

.cart-button__trigger.has-items {
  animation: subtle-bounce 0.5s ease-in-out;
}

@keyframes subtle-bounce {
  0% { transform: scale(1); }
  50% { transform: scale(1.05); }
  100% { transform: scale(1); }
}
</style>