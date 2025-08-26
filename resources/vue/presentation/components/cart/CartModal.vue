<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useCartStore } from '../../../stores/cartStore'
import CartItem from './CartItem.vue'

interface Props {
  isOpen: boolean
}

interface Emits {
  (e: 'close'): void
  (e: 'checkout'): void
}

const props = defineProps<Props>()
const emit = defineEmits<Emits>()

const cartStore = useCartStore()

const isLoading = ref(false)

const cart = computed(() => cartStore.cart)
const isEmpty = computed(() => cartStore.isEmpty)
const totalAmount = computed(() => cartStore.totalAmount)
const itemsCount = computed(() => cartStore.itemsCount)

onMounted(() => {
  if (props.isOpen && !cart.value) {
    cartStore.fetchCart()
  }
})

const handleClose = () => {
  emit('close')
}

const handleCheckout = () => {
  emit('checkout')
}

const handleClearCart = async () => {
  if (confirm('Вы уверены, что хотите очистить корзину?')) {
    await cartStore.clearCart()
  }
}

const handleBackdropClick = (event: Event) => {
  if (event.target === event.currentTarget) {
    handleClose()
  }
}

const formatPrice = (price: number): string => {
  return new Intl.NumberFormat('ru-RU', {
    style: 'currency',
    currency: 'RUB',
    minimumFractionDigits: 0,
    maximumFractionDigits: 2
  }).format(price)
}
</script>

<template>
  <div 
    v-if="isOpen" 
    class="cart-modal-backdrop"
    @click="handleBackdropClick"
  >
    <div class="cart-modal">
      <div class="cart-modal__header">
        <h2 class="cart-modal__title">Корзина</h2>
        <button 
          class="cart-modal__close"
          @click="handleClose"
          aria-label="Закрыть корзину"
        >
          ×
        </button>
      </div>

      <div class="cart-modal__body">
        <div v-if="cartStore.isLoading" class="cart-modal__loading">
          <div class="spinner"></div>
          <span>Загрузка корзины...</span>
        </div>

        <div v-else-if="isEmpty" class="cart-modal__empty">
          <img src="/assets/icons/cart.svg" alt="Пустая корзина" class="cart-modal__empty-icon">
          <h3>Ваша корзина пуста</h3>
          <p>Добавьте товары из каталога</p>
        </div>

        <div v-else class="cart-modal__content">
          <div class="cart-modal__items">
            <cart-item
              v-for="item in cart?.items"
              :key="item.product_id"
              :item="item"
            />
          </div>

          <div class="cart-modal__summary">
            <div class="cart-summary">
              <div class="cart-summary__row">
                <span class="cart-summary__label">Товаров:</span>
                <span class="cart-summary__value">{{ itemsCount }}</span>
              </div>
              <div class="cart-summary__row cart-summary__total">
                <span class="cart-summary__label">Итого:</span>
                <span class="cart-summary__value">{{ formatPrice(totalAmount) }}</span>
              </div>
            </div>
          </div>
        </div>

        <div v-if="cartStore.error" class="cart-modal__error">
          {{ cartStore.error }}
        </div>
      </div>

      <div v-if="!isEmpty && !cartStore.isLoading" class="cart-modal__footer">
        <button 
          class="btn btn--secondary"
          @click="handleClearCart"
          :disabled="isLoading"
        >
          Очистить корзину
        </button>
        <button 
          class="btn btn--primary"
          @click="handleCheckout"
          :disabled="isLoading"
        >
          Оформить заказ
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.cart-modal-backdrop {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  backdrop-filter: blur(4px);
}

.cart-modal {
  background: white;
  border-radius: 16px;
  width: 90%;
  max-width: 600px;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}

.cart-modal__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 24px;
  border-bottom: 1px solid #e5e7eb;
}

.cart-modal__title {
  font-size: 24px;
  font-weight: 600;
  margin: 0;
  color: #111827;
}

.cart-modal__close {
  background: none;
  border: none;
  font-size: 32px;
  cursor: pointer;
  color: #6b7280;
  width: 40px;
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  transition: all 0.2s;
}

.cart-modal__close:hover {
  background: #f3f4f6;
  color: #111827;
}

.cart-modal__body {
  flex: 1;
  padding: 24px;
  overflow-y: auto;
}

.cart-modal__loading {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 40px;
  gap: 16px;
  color: #6b7280;
}

.spinner {
  width: 32px;
  height: 32px;
  border: 3px solid #f3f4f6;
  border-top: 3px solid #3b82f6;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.cart-modal__empty {
  text-align: center;
  padding: 40px;
  color: #6b7280;
}

.cart-modal__empty-icon {
  width: 64px;
  height: 64px;
  margin-bottom: 16px;
  opacity: 0.5;
}

.cart-modal__empty h3 {
  font-size: 20px;
  margin: 0 0 8px 0;
  color: #111827;
}

.cart-modal__empty p {
  margin: 0;
  font-size: 16px;
}

.cart-modal__content {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.cart-modal__items {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.cart-modal__summary {
  border-top: 1px solid #e5e7eb;
  padding-top: 16px;
}

.cart-summary__row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
  font-size: 16px;
}

.cart-summary__total {
  font-size: 20px;
  font-weight: 600;
  color: #111827;
  margin-bottom: 0;
  padding-top: 8px;
  border-top: 1px solid #e5e7eb;
}

.cart-summary__label {
  color: #6b7280;
}

.cart-summary__value {
  color: #111827;
  font-weight: 500;
}

.cart-modal__error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #dc2626;
  padding: 12px 16px;
  border-radius: 8px;
  margin-top: 16px;
  font-size: 14px;
}

.cart-modal__footer {
  display: flex;
  gap: 12px;
  padding: 24px;
  border-top: 1px solid #e5e7eb;
}

.btn {
  padding: 12px 24px;
  border-radius: 8px;
  font-size: 16px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
  border: none;
  flex: 1;
}

.btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn--secondary {
  background: #f3f4f6;
  color: #374151;
}

.btn--secondary:hover:not(:disabled) {
  background: #e5e7eb;
}

.btn--primary {
  background: #3b82f6;
  color: white;
}

.btn--primary:hover:not(:disabled) {
  background: #2563eb;
}
</style>