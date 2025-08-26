<script setup lang="ts">
import { ref, computed } from 'vue'
import { useCartStore, type CartItem as CartItemType } from '../../../stores/cartStore'

interface Props {
  item: CartItemType
}

const props = defineProps<Props>()

const cartStore = useCartStore()
const isUpdating = ref(false)

const quantity = ref(props.item.quantity)

const totalPrice = computed(() => props.item.total_price)
const product = computed(() => props.item.product)

const handleQuantityChange = async (newQuantity: number) => {
  if (newQuantity < 1 || newQuantity > 999) return
  
  if (newQuantity === quantity.value) return

  isUpdating.value = true
  
  try {
    const success = await cartStore.updateQuantity(props.item.product_id, newQuantity)
    if (success) {
      quantity.value = newQuantity
    }
  } finally {
    isUpdating.value = false
  }
}

const handleIncrement = () => {
  if (quantity.value < 999) {
    handleQuantityChange(quantity.value + 1)
  }
}

const handleDecrement = () => {
  if (quantity.value > 1) {
    handleQuantityChange(quantity.value - 1)
  }
}

const handleRemove = async () => {
  isUpdating.value = true
  try {
    await cartStore.removeFromCart(props.item.product_id)
  } finally {
    isUpdating.value = false
  }
}

const handleQuantityInput = (event: Event) => {
  const target = event.target as HTMLInputElement
  const newQuantity = parseInt(target.value) || 1
  handleQuantityChange(Math.max(1, Math.min(999, newQuantity)))
}

const formatPrice = (price: number): string => {
  return new Intl.NumberFormat('ru-RU', {
    style: 'currency',
    currency: 'RUB',
    minimumFractionDigits: 0,
    maximumFractionDigits: 2
  }).format(price)
}

const getImageUrl = (imagePath: string | undefined): string => {
  if (!imagePath) return '/assets/images/no-product-image.png'
  if (imagePath.startsWith('http')) return imagePath
  return imagePath.startsWith('/') ? imagePath : `/${imagePath}`
}
</script>

<template>
  <div class="cart-item" :class="{ 'updating': isUpdating }">
    <div class="cart-item__image">
      <img 
        :src="getImageUrl(product?.main_image)" 
        :alt="product?.name || 'Товар'"
        @error="($event.target as HTMLImageElement).src = '/assets/images/no-product-image.png'"
      />
    </div>

    <div class="cart-item__content">
      <div class="cart-item__info">
        <h4 class="cart-item__name">{{ product?.name || product?.sku || 'Товар' }}</h4>
        <p class="cart-item__sku">Артикул: {{ product?.sku }}</p>
        <p class="cart-item__price">{{ formatPrice(item.unit_price) }} за шт.</p>
      </div>

      <div class="cart-item__actions">
        <div class="quantity-controls">
          <button 
            class="quantity-btn"
            @click="handleDecrement"
            :disabled="quantity <= 1 || isUpdating"
            aria-label="Уменьшить количество"
          >
            −
          </button>
          <input 
            type="number"
            class="quantity-input"
            v-model="quantity"
            @blur="handleQuantityInput"
            @keyup.enter="handleQuantityInput"
            :disabled="isUpdating"
            min="1"
            max="999"
          />
          <button 
            class="quantity-btn"
            @click="handleIncrement"
            :disabled="quantity >= 999 || isUpdating"
            aria-label="Увеличить количество"
          >
            +
          </button>
        </div>

        <button 
          class="remove-btn"
          @click="handleRemove"
          :disabled="isUpdating"
          aria-label="Удалить из корзины"
          title="Удалить из корзины"
        >
          <span class="remove-btn__icon">×</span>
        </button>
      </div>
    </div>

    <div class="cart-item__total">
      <span class="cart-item__total-price">{{ formatPrice(totalPrice) }}</span>
    </div>

    <div v-if="isUpdating" class="cart-item__loading">
      <div class="spinner-small"></div>
    </div>
  </div>
</template>

<style scoped>
.cart-item {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  padding: 16px;
  background: #f9fafb;
  border-radius: 12px;
  position: relative;
  transition: opacity 0.2s;
}

.cart-item.updating {
  opacity: 0.7;
}

.cart-item__image {
  flex-shrink: 0;
  width: 80px;
  height: 80px;
  background: white;
  border-radius: 8px;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
}

.cart-item__image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.cart-item__content {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.cart-item__info {
  flex: 1;
}

.cart-item__name {
  font-size: 16px;
  font-weight: 500;
  margin: 0 0 4px 0;
  color: #111827;
  line-height: 1.4;
}

.cart-item__sku {
  font-size: 14px;
  color: #6b7280;
  margin: 0 0 4px 0;
}

.cart-item__price {
  font-size: 14px;
  color: #6b7280;
  margin: 0;
}

.cart-item__actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.quantity-controls {
  display: flex;
  align-items: center;
  gap: 0;
  background: white;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
}

.quantity-btn {
  width: 32px;
  height: 32px;
  border: none;
  background: none;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  font-weight: 500;
  color: #6b7280;
  transition: all 0.2s;
}

.quantity-btn:hover:not(:disabled) {
  background: #f3f4f6;
  color: #111827;
}

.quantity-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.quantity-input {
  width: 50px;
  height: 32px;
  border: none;
  text-align: center;
  font-size: 14px;
  font-weight: 500;
  color: #111827;
  background: none;
  outline: none;
}

.quantity-input::-webkit-outer-spin-button,
.quantity-input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

.quantity-input[type=number] {
  -moz-appearance: textfield;
}

.remove-btn {
  width: 32px;
  height: 32px;
  border: none;
  background: #fef2f2;
  color: #dc2626;
  border-radius: 8px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
  border: 1px solid transparent;
}

.remove-btn:hover:not(:disabled) {
  background: #dc2626;
  color: white;
}

.remove-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.remove-btn__icon {
  font-size: 20px;
  line-height: 1;
}

.cart-item__total {
  flex-shrink: 0;
  text-align: right;
}

.cart-item__total-price {
  font-size: 18px;
  font-weight: 600;
  color: #111827;
}

.cart-item__loading {
  position: absolute;
  top: 50%;
  right: 16px;
  transform: translateY(-50%);
}

.spinner-small {
  width: 20px;
  height: 20px;
  border: 2px solid #f3f4f6;
  border-top: 2px solid #3b82f6;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

@media (max-width: 640px) {
  .cart-item {
    flex-direction: column;
    gap: 12px;
  }
  
  .cart-item__content {
    width: 100%;
  }
  
  .cart-item__actions {
    justify-content: space-between;
  }
  
  .cart-item__total {
    text-align: left;
  }
}
</style>