<script setup lang="ts">
import { computed } from 'vue'
import { useCartStore } from '../../../stores/cartStore'
import { getProductImageUrl } from '../../../utils/images'
import { isZeroPrice } from '../../../utils/priceUtils'

// Используем тот же store что и счетчик
const cartStore = useCartStore()

// Computed properties
const cartItems = computed(() => cartStore.cart?.items || [])
const isEmpty = computed(() => cartStore.isEmpty)
const totalAmount = computed(() => cartStore.totalAmount)
const isLoading = computed(() => cartStore.isLoading)

// Методы
const formatPrice = (price: number): string => {
  return price.toLocaleString('ru-RU') + ' ₽'
}

const getProductUrl = (item: any): string => {
  if (!item.productId) {
    console.warn('CartDropdown: нет ID для товара')
    return '#'
  }
  
  // Формируем URL на основе slug, sku или id
  const product = item.product;
  if (product?.slug) {
    return `/${product.slug}`;
  } else if (product?.sku) {
    return `/${product.sku}`;
  } else {
    return `/${item.productId}`;
  }
}

const getUnitForm = (quantity: number): string => {
  if (quantity % 10 === 1 && quantity % 100 !== 11) return 'штука'
  if ([2, 3, 4].includes(quantity % 10) && ![12, 13, 14].includes(quantity % 100)) return 'штуки'
  return 'штук'
}
</script>

<template>
  <div class="cart-dropdown">
    <!-- Загрузка -->
    <div v-if="isLoading" class="cart-dropdown__loading">
      <div class="cart-dropdown__spinner"></div>
      <span>Загрузка корзины...</span>
    </div>

    <!-- Пустая корзина -->
    <div v-else-if="isEmpty" class="cart-dropdown__empty">
      <div class="cart-dropdown__empty-icon">
        <img src="/assets/icons/cart/cart.svg" alt="Пустая корзина">
      </div>
      <div class="cart-dropdown__empty-text">
        Корзина пуста
      </div>
      <div class="cart-dropdown__empty-subtitle">
        Добавьте товары для оформления заказа
      </div>
    </div>

    <!-- Содержимое корзины -->
    <div v-else class="cart-dropdown__content">
      <!-- Заголовок -->
      <div class="cart-dropdown__header">
        <h3 class="cart-dropdown__title">Корзина</h3>
        <span class="cart-dropdown__count">{{ cartItems.length }} {{ getUnitForm(cartItems.length) }}</span>
      </div>

      <!-- Список товаров -->
      <div class="cart-dropdown__items">
        <a 
          v-for="item in cartItems" 
          :key="item.productId"
          :href="getProductUrl(item)"
          class="cart-dropdown__item"
        >
          <!-- Изображение товара -->
          <div class="cart-dropdown__item-image">
            <img
              :src="getProductImageUrl(item.product?.mainImage)"
              :alt="item.product?.name || 'Товар'"
              loading="lazy"
            />
          </div>

          <!-- Информация о товаре -->
          <div class="cart-dropdown__item-info">
            <div class="cart-dropdown__item-name">
              {{ item.product?.name || 'Товар' }}
            </div>
            <div class="cart-dropdown__item-sku">
              Артикул: {{ item.product?.sku || 'N/A' }}
            </div>
            <div class="cart-dropdown__item-meta">
              <span class="cart-dropdown__item-quantity">
                {{ item.quantity }} {{ getUnitForm(item.quantity) }}
              </span>
              <span class="cart-dropdown__item-price">
                <span v-if="isZeroPrice(item.unitPrice)">Под заказ</span>
                <span v-else>{{ formatPrice(item.unitPrice * item.quantity) }}</span>
              </span>
            </div>
          </div>
        </a>
      </div>

      <!-- Итоговая сумма -->
      <div class="cart-dropdown__footer">
        <div class="cart-dropdown__total">
          <span class="cart-dropdown__total-label">Итого:</span>
          <span class="cart-dropdown__total-amount">
            <span v-if="isZeroPrice(totalAmount)">Под заказ</span>
            <span v-else>{{ formatPrice(totalAmount) }}</span>
          </span>
        </div>
        <a href="/cart" class="cart-dropdown__checkout-btn">
          Перейти в корзину
        </a>
      </div>
    </div>
  </div>
</template>

<style scoped>
.cart-dropdown {
  position: absolute;
  top: 100%;
  right: 0;
  width: 400px;
  max-height: 500px;
  background: white;
  border-radius: 12px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
  border: 1px solid #e5e7eb;
  z-index: 1002;
  opacity: 0;
  visibility: hidden;
  transform: translateY(-10px);
  transition: all 0.15s ease;
}

.cart-dropdown.visible {
  opacity: 1;
  visibility: visible;
  transform: translateY(0);
}

/* Загрузка */
.cart-dropdown__loading {
  padding: 40px 20px;
  text-align: center;
  color: #6b7280;
}

.cart-dropdown__spinner {
  width: 24px;
  height: 24px;
  border: 2px solid #e5e7eb;
  border-top: 2px solid #009afe;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 12px;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Пустая корзина */
.cart-dropdown__empty {
  padding: 40px 20px;
  text-align: center;
}

.cart-dropdown__empty-icon {
  margin-bottom: 16px;
}

.cart-dropdown__empty-icon img {
  width: 48px;
  height: 48px;
  opacity: 0.5;
}

.cart-dropdown__empty-text {
  font-size: 16px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 4px;
}

.cart-dropdown__empty-subtitle {
  font-size: 14px;
  color: #6b7280;
}

/* Содержимое */
.cart-dropdown__content {
  display: flex;
  flex-direction: column;
  max-height: 500px;
}

.cart-dropdown__header {
  padding: 20px 20px 16px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.cart-dropdown__title {
  font-size: 18px;
  font-weight: 600;
  color: #111827;
  margin: 0;
}

.cart-dropdown__count {
  font-size: 14px;
  color: #6b7280;
}

/* Список товаров */
.cart-dropdown__items {
  flex: 1;
  overflow-y: auto;
  max-height: 300px;
}

.cart-dropdown__item {
  display: flex;
  padding: 16px 20px;
  border-bottom: 1px solid #f3f4f6;
  text-decoration: none;
  color: inherit;
  transition: background-color 0.2s ease;
}

.cart-dropdown__item:hover {
  background-color: #f9fafb;
}

.cart-dropdown__item:last-child {
  border-bottom: none;
}

.cart-dropdown__item-image {
  flex-shrink: 0;
  width: 60px;
  height: 60px;
  margin-right: 12px;
  border-radius: 8px;
  overflow: hidden;
  background: #f3f4f6;
}

.cart-dropdown__item-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.cart-dropdown__item-info {
  flex: 1;
  min-width: 0;
}

.cart-dropdown__item-name {
  font-size: 14px;
  font-weight: 500;
  color: #111827;
  line-height: 1.4;
  margin-bottom: 4px;
  display: -webkit-box;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.cart-dropdown__item-sku {
  font-size: 12px;
  color: #6b7280;
  margin-bottom: 8px;
}

.cart-dropdown__item-meta {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.cart-dropdown__item-quantity {
  font-size: 12px;
  color: #6b7280;
}

.cart-dropdown__item-price {
  font-size: 14px;
  font-weight: 600;
  color: #111827;
}

/* Футер */
.cart-dropdown__footer {
  padding: 16px 20px 20px;
  border-top: 1px solid #e5e7eb;
  background: #f9fafb;
  border-radius: 0 0 12px 12px;
}

.cart-dropdown__total {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.cart-dropdown__total-label {
  font-size: 16px;
  font-weight: 500;
  color: #374151;
}

.cart-dropdown__total-amount {
  font-size: 18px;
  font-weight: 700;
  color: #111827;
}

.cart-dropdown__checkout-btn {
  display: block;
  width: 100%;
  padding: 12px;
  background: #009AFE;
  color: white;
  text-align: center;
  text-decoration: none;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  transition: background-color 0.2s ease;
}

.cart-dropdown__checkout-btn:hover {
  background: #0088e6;
}

/* Скроллбар */
.cart-dropdown__items::-webkit-scrollbar {
  width: 4px;
}

.cart-dropdown__items::-webkit-scrollbar-track {
  background: #f3f4f6;
}

.cart-dropdown__items::-webkit-scrollbar-thumb {
  background: #d1d5db;
  border-radius: 2px;
}

.cart-dropdown__items::-webkit-scrollbar-thumb:hover {
  background: #9ca3af;
}
</style>
