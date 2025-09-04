<script setup lang="ts">
import { computed, onMounted, onUnmounted } from 'vue'
import { useWishlist } from '../../../composables/useWishlist'
import { getProductImageUrl } from '../../../utils/images'
import { isZeroPrice, formatPrice } from '../../../utils/priceUtils'

// Используем composable для избранного
const { wishlistProducts, wishlistCount, hasItems, isLoading, initWishlist, loadWishlistProducts } = useWishlist()

// Слушатель для обновления состояния избранного
const handleWishlistUpdate = async (event: Event) => {
  console.log('WishlistDropdown: получено событие обновления избранного')
  // Не нужно принудительно переинициализировать - composable уже обновился
  if (hasItems.value) {
    await loadWishlistProducts()
  }
}

// Слушатель для событий добавления/удаления товаров
const handleWishlistToggle = async (event: Event) => {
  const customEvent = event as CustomEvent
  console.log('WishlistDropdown: товар добавлен/удален из избранного', customEvent.detail)
  // Не нужно принудительно переинициализировать - composable уже обновился
  if (hasItems.value) {
    await loadWishlistProducts()
  }
}

// Добавляем глобальные слушатели событий
if (typeof window !== 'undefined') {
  window.addEventListener('wishlist:state-updated', handleWishlistUpdate)
  window.addEventListener('wishlist:toggle', handleWishlistToggle)
  window.addEventListener('wishlist:cleared', handleWishlistUpdate)
}

// Инициализируем избранное при монтировании
onMounted(async () => {
  await initWishlist()
  if (hasItems.value) {
    await loadWishlistProducts()
  }
})

// Очистка слушателей при размонтировании
onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('wishlist:state-updated', handleWishlistUpdate)
    window.removeEventListener('wishlist:toggle', handleWishlistToggle)
    window.removeEventListener('wishlist:cleared', handleWishlistUpdate)
  }
})

// Computed properties
const isEmpty = computed(() => !hasItems.value)

// Методы

const getProductUrl = (productId: number): string => {
  return `/product/${productId}`
}

const getUnitForm = (quantity: number): string => {
  if (quantity % 10 === 1 && quantity % 100 !== 11) return 'товар'
  if ([2, 3, 4].includes(quantity % 10) && ![12, 13, 14].includes(quantity % 100)) return 'товара'
  return 'товаров'
}
</script>

<template>
  <div class="wishlist-dropdown">
    <!-- Загрузка -->
    <div v-if="isLoading" class="wishlist-dropdown__loading">
      <div class="wishlist-dropdown__spinner"></div>
      <span>Загрузка избранного...</span>
    </div>

    <!-- Пустое избранное -->
    <div v-else-if="isEmpty" class="wishlist-dropdown__empty">
      <div class="wishlist-dropdown__empty-icon">
        <img src="/assets/icons/favorite.svg" alt="Пустое избранное">
      </div>
      <div class="wishlist-dropdown__empty-text">
        Избранное пусто
      </div>
      <div class="wishlist-dropdown__empty-subtitle">
        Добавляйте товары в избранное, чтобы не потерять их из виду
      </div>
    </div>

    <!-- Содержимое избранного -->
    <div v-else class="wishlist-dropdown__content">
      <!-- Заголовок -->
      <div class="wishlist-dropdown__header">
        <h3 class="wishlist-dropdown__title">Избранное</h3>
        <span class="wishlist-dropdown__count">{{ wishlistCount }} {{ getUnitForm(wishlistCount) }}</span>
      </div>

      <!-- Список товаров -->
      <div class="wishlist-dropdown__items">
        <a 
          v-for="product in wishlistProducts" 
          :key="product.id"
          :href="getProductUrl(product.id)"
          class="wishlist-dropdown__item"
        >
          <!-- Изображение товара -->
          <div class="wishlist-dropdown__item-image">
            <img
              :src="getProductImageUrl(product.main_image)"
              :alt="product.name"
              loading="lazy"
            />
          </div>

          <!-- Информация о товаре -->
          <div class="wishlist-dropdown__item-info">
            <div class="wishlist-dropdown__item-name">
              {{ product.name }}
            </div>
            <div class="wishlist-dropdown__item-sku">
              Артикул: {{ product.sku }}
            </div>
            <div class="wishlist-dropdown__item-meta">
              <span class="wishlist-dropdown__item-stock">
                <span v-if="product.quantity > 0">{{ product.quantity }} шт. в наличии</span>
                <span v-else>Под заказ</span>
              </span>
              <span class="wishlist-dropdown__item-price">
                <span v-if="isZeroPrice(product.price)">Под заказ</span>
                <span v-else>{{ formatPrice(product.price) }}</span>
              </span>
            </div>
          </div>
        </a>
      </div>

      <!-- Футер без итоговой суммы -->
      <div class="wishlist-dropdown__footer">
        <a href="/wishlist" class="wishlist-dropdown__view-all-btn">
          Перейти в избранное
        </a>
      </div>
    </div>
  </div>
</template>

<style scoped>
.wishlist-dropdown {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  width: 400px;
  max-height: 500px;
  background: white;
  border-radius: 12px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
  border: 1px solid #e5e7eb;
  z-index: 1000;
  opacity: 0;
  visibility: hidden;
  transform: translateY(-10px);
  transition: all 0.3s ease;
  pointer-events: none;
}

.wishlist-dropdown.visible {
  opacity: 1;
  visibility: visible;
  transform: translateY(0);
  pointer-events: auto;
}

/* Загрузка */
.wishlist-dropdown__loading {
  padding: 40px 20px;
  text-align: center;
  color: #6b7280;
}

.wishlist-dropdown__spinner {
  width: 24px;
  height: 24px;
  border: 2px solid #e5e7eb;
  border-top: 2px solid #e91e63;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin: 0 auto 12px;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Пустое избранное */
.wishlist-dropdown__empty {
  padding: 40px 20px;
  text-align: center;
}

.wishlist-dropdown__empty-icon {
  margin-bottom: 16px;
}

.wishlist-dropdown__empty-icon img {
  width: 48px;
  height: 48px;
  opacity: 0.5;
}

.wishlist-dropdown__empty-text {
  font-size: 16px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 4px;
}

.wishlist-dropdown__empty-subtitle {
  font-size: 14px;
  color: #6b7280;
}

/* Содержимое */
.wishlist-dropdown__content {
  display: flex;
  flex-direction: column;
  max-height: 500px;
}

.wishlist-dropdown__header {
  padding: 20px 20px 16px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.wishlist-dropdown__title {
  font-size: 18px;
  font-weight: 600;
  color: #111827;
  margin: 0;
}

.wishlist-dropdown__count {
  font-size: 14px;
  color: #6b7280;
}

/* Список товаров */
.wishlist-dropdown__items {
  flex: 1;
  overflow-y: auto;
  max-height: 300px;
}

.wishlist-dropdown__item {
  display: flex;
  padding: 16px 20px;
  border-bottom: 1px solid #f3f4f6;
  text-decoration: none;
  color: inherit;
  transition: background-color 0.2s ease;
}

.wishlist-dropdown__item:hover {
  background-color: #f9fafb;
}

.wishlist-dropdown__item:last-child {
  border-bottom: none;
}

.wishlist-dropdown__item-image {
  flex-shrink: 0;
  width: 60px;
  height: 60px;
  margin-right: 12px;
  border-radius: 8px;
  overflow: hidden;
  background: #f3f4f6;
}

.wishlist-dropdown__item-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.wishlist-dropdown__item-info {
  flex: 1;
  min-width: 0;
}

.wishlist-dropdown__item-name {
  font-size: 14px;
  font-weight: 500;
  color: #111827;
  line-height: 1.4;
  margin-bottom: 4px;
  display: -webkit-box;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.wishlist-dropdown__item-sku {
  font-size: 12px;
  color: #6b7280;
  margin-bottom: 8px;
}

.wishlist-dropdown__item-meta {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.wishlist-dropdown__item-stock {
  font-size: 12px;
  color: #6b7280;
}

.wishlist-dropdown__item-price {
  font-size: 14px;
  font-weight: 600;
  color: #111827;
}

/* Футер */
.wishlist-dropdown__footer {
  padding: 16px 20px 20px;
  border-top: 1px solid #e5e7eb;
  background: #f9fafb;
  border-radius: 0 0 12px 12px;
}

.wishlist-dropdown__view-all-btn {
  display: block;
  width: 100%;
  padding: 12px;
  background: #3b82f6;
  color: white;
  text-align: center;
  text-decoration: none;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  transition: background-color 0.2s ease;
}

.wishlist-dropdown__view-all-btn:hover {
  background: #c2185b;
}

/* Скроллбар */
.wishlist-dropdown__items::-webkit-scrollbar {
  width: 4px;
}

.wishlist-dropdown__items::-webkit-scrollbar-track {
  background: #f3f4f6;
}

.wishlist-dropdown__items::-webkit-scrollbar-thumb {
  background: #d1d5db;
  border-radius: 2px;
}

.wishlist-dropdown__items::-webkit-scrollbar-thumb:hover {
  background: #9ca3af;
}
</style>
