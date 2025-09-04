<script setup lang="ts">
import { computed, onMounted, onUnmounted } from 'vue'
import { useCompare } from '../../../composables/useCompare'
import { getProductImageUrl } from '../../../utils/images'
import { isZeroPrice, formatPrice } from '../../../utils/priceUtils'

// Используем composable для сравнения
const { compareProducts, compareCount, hasItems, isLoading, initCompare, loadCompareProducts } = useCompare()

// Слушатель для обновления состояния сравнения
const handleCompareUpdate = async (event: Event) => {
  console.log('CompareDropdown: получено событие обновления сравнения')
  // Не нужно принудительно переинициализировать - composable уже обновился
  if (hasItems.value) {
    await loadCompareProducts()
  }
}

// Слушатель для событий добавления/удаления товаров
const handleCompareToggle = async (event: Event) => {
  const customEvent = event as CustomEvent
  console.log('CompareDropdown: товар добавлен/удален из сравнения', customEvent.detail)
  // Не нужно принудительно переинициализировать - composable уже обновился
  if (hasItems.value) {
    await loadCompareProducts()
  }
}

// Добавляем глобальные слушатели событий
if (typeof window !== 'undefined') {
  window.addEventListener('compare:state-updated', handleCompareUpdate)
  window.addEventListener('compare:toggle', handleCompareToggle)
  window.addEventListener('compare:cleared', handleCompareUpdate)
}

// Инициализируем сравнение при монтировании
onMounted(async () => {
  await initCompare()
  if (hasItems.value) {
    await loadCompareProducts()
  }
})

// Очистка слушателей при размонтировании
onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('compare:state-updated', handleCompareUpdate)
    window.removeEventListener('compare:toggle', handleCompareToggle)
    window.removeEventListener('compare:cleared', handleCompareUpdate)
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
  <div class="compare-dropdown">
    <!-- Загрузка -->
    <div v-if="isLoading" class="compare-dropdown__loading">
      <div class="compare-dropdown__spinner"></div>
      <span>Загрузка сравнения...</span>
    </div>

    <!-- Пустое сравнение -->
    <div v-else-if="!hasItems" class="compare-dropdown__empty">
      <div class="compare-dropdown__empty-icon">
        <img src="/assets/icons/compare/compare-blue.svg" alt="Пустое сравнение">
      </div>
      <div class="compare-dropdown__empty-text">
        Сравнение пусто
      </div>
      <div class="compare-dropdown__empty-subtitle">
        Добавляйте товары в сравнение, чтобы найти лучший вариант
      </div>
    </div>

    <!-- Содержимое сравнения -->
    <div v-else class="compare-dropdown__content">
      <!-- Заголовок -->
      <div class="compare-dropdown__header">
        <h3 class="compare-dropdown__title">Сравнение</h3>
        <span class="compare-dropdown__count">{{ compareCount }} {{ getUnitForm(compareCount) }}</span>
      </div>

      <!-- Список товаров -->
      <div class="compare-dropdown__items">
        <a 
          v-for="product in compareProducts" 
          :key="product.id"
          :href="getProductUrl(product.id)"
          class="compare-dropdown__item"
        >
          <!-- Изображение товара -->
          <div class="compare-dropdown__item-image">
            <img
              :src="getProductImageUrl(product.main_image)"
              :alt="product.name"
              loading="lazy"
            />
          </div>

          <!-- Информация о товаре -->
          <div class="compare-dropdown__item-info">
            <div class="compare-dropdown__item-name">
              {{ product.name }}
            </div>
            <div class="compare-dropdown__item-sku">
              Артикул: {{ product.sku }}
            </div>
            <div class="compare-dropdown__item-meta">
              <span class="compare-dropdown__item-stock">
                <span v-if="product.quantity > 0">{{ product.quantity }} шт. в наличии</span>
                <span v-else>Под заказ</span>
              </span>
              <span class="compare-dropdown__item-price">
                <span v-if="isZeroPrice(product.price)">Под заказ</span>
                <span v-else>{{ formatPrice(product.price) }}</span>
              </span>
            </div>
          </div>
        </a>
      </div>

      <!-- Футер -->
      <div class="compare-dropdown__footer">
        <a href="/compare" class="compare-dropdown__view-all-btn">
          Сравнить товары
        </a>
      </div>
    </div>
  </div>
</template>

<style scoped>
.compare-dropdown {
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

.compare-dropdown.visible {
  opacity: 1;
  visibility: visible;
  transform: translateY(0);
  pointer-events: auto;
}

/* Загрузка */
.compare-dropdown__loading {
  padding: 40px 20px;
  text-align: center;
  color: #6b7280;
}

.compare-dropdown__spinner {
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

/* Пустое сравнение */
.compare-dropdown__empty {
  padding: 40px 20px;
  text-align: center;
}

.compare-dropdown__empty-icon {
  margin-bottom: 16px;
}

.compare-dropdown__empty-icon img {
  width: 48px;
  height: 48px;
  opacity: 0.5;
}

.compare-dropdown__empty-text {
  font-size: 16px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 4px;
}

.compare-dropdown__empty-subtitle {
  font-size: 14px;
  color: #6b7280;
}

/* Содержимое */
.compare-dropdown__content {
  display: flex;
  flex-direction: column;
  max-height: 500px;
}

.compare-dropdown__header {
  padding: 20px 20px 16px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.compare-dropdown__title {
  font-size: 18px;
  font-weight: 600;
  color: #111827;
  margin: 0;
}

.compare-dropdown__count {
  font-size: 14px;
  color: #6b7280;
}

/* Список товаров */
.compare-dropdown__items {
  flex: 1;
  overflow-y: auto;
  max-height: 300px;
}

.compare-dropdown__item {
  display: flex;
  padding: 16px 20px;
  border-bottom: 1px solid #f3f4f6;
  text-decoration: none;
  color: inherit;
  transition: background-color 0.2s ease;
}

.compare-dropdown__item:hover {
  background-color: #f9fafb;
}

.compare-dropdown__item:last-child {
  border-bottom: none;
}

.compare-dropdown__item-image {
  flex-shrink: 0;
  width: 60px;
  height: 60px;
  margin-right: 12px;
  border-radius: 8px;
  overflow: hidden;
  background: #f3f4f6;
}

.compare-dropdown__item-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.compare-dropdown__item-info {
  flex: 1;
  min-width: 0;
}

.compare-dropdown__item-name {
  font-size: 14px;
  font-weight: 500;
  color: #111827;
  line-height: 1.4;
  margin-bottom: 4px;
  display: -webkit-box;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.compare-dropdown__item-sku {
  font-size: 12px;
  color: #6b7280;
  margin-bottom: 8px;
}

.compare-dropdown__item-meta {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.compare-dropdown__item-stock {
  font-size: 12px;
  color: #6b7280;
}

.compare-dropdown__item-price {
  font-size: 14px;
  font-weight: 600;
  color: #111827;
}

/* Футер */
.compare-dropdown__footer {
  padding: 16px 20px 20px;
  border-top: 1px solid #e5e7eb;
  background: #f9fafb;
  border-radius: 0 0 12px 12px;
}

.compare-dropdown__view-all-btn {
  display: block;
  width: 100%;
  padding: 12px;
  background: #009afe;
  color: white;
  text-align: center;
  text-decoration: none;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  transition: background-color 0.2s ease;
}

.compare-dropdown__view-all-btn:hover {
  background: #007ad6;
}

/* Скроллбар */
.compare-dropdown__items::-webkit-scrollbar {
  width: 4px;
}

.compare-dropdown__items::-webkit-scrollbar-track {
  background: #f3f4f6;
}

.compare-dropdown__items::-webkit-scrollbar-thumb {
  background: #d1d5db;
  border-radius: 2px;
}

.compare-dropdown__items::-webkit-scrollbar-thumb:hover {
  background: #9ca3af;
}
</style>
