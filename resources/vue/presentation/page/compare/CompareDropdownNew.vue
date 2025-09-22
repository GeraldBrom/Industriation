<template>
  <BaseProductDropdown
    base-class="compare-dropdown"
    title="Сравнение"
    empty-title="Сравнение пусто"
    empty-subtitle="Добавляйте товары в сравнение, чтобы найти лучший вариант"
    empty-icon="/assets/icons/compare/compare-blue.svg"
    empty-alt="Пустое сравнение"
    loading-text="Загрузка сравнения..."
    action-text="Перейти к сравнению"
    action-url="/compare"
    :products="compareStore.compareProducts"
    :item-count="compareStore.compareCount"
    :has-items="compareStore.hasItems"
    :is-loading="compareStore.isLoading"
    :unit-forms="unitForms"
  >
    <template #items="{ products }">
      <a
        v-for="product in products"
        :key="product.id"
        :href="getProductUrl(product)"
        class="compare-dropdown__item"
      >
        <!-- Изображение товара -->
        <div class="compare-dropdown__item-image">
          <img
            :src="getImageUrl(product.main_image)"
            :alt="product.name"
            loading="lazy"
          >
        </div>

        <!-- Информация о товаре -->
        <div class="compare-dropdown__item-info">
          <div class="compare-dropdown__item-name">{{ product.name }}</div>
          <div class="compare-dropdown__item-price">
            <span v-if="!isZeroPrice(product.price)">
              {{ formatPrice(product.price) }} ₽
            </span>
            <span v-else class="price-on-request">
              Цена по запросу
            </span>
          </div>
        </div>

        <!-- Кнопка удаления -->
        <button
          class="compare-dropdown__item-remove"
          @click.prevent="removeFromCompare(product.id)"
          :aria-label="`Удалить ${product.name} из сравнения`"
        >
          <img src="/assets/icons/close.svg" alt="Удалить">
        </button>
      </a>
    </template>
  </BaseProductDropdown>
</template>

<script setup lang="ts">
import { computed, onMounted, onUnmounted } from 'vue'
import { useCompareStore } from '../../../stores/compareStore'
import { getProductImageUrl } from '../../../utils/images'
import { isZeroPrice, formatPrice } from '../../../utils/priceUtils'
import BaseProductDropdown from '../../components/dropdowns/BaseProductDropdown.vue'

// Используем store для сравнения
const compareStore = useCompareStore()

// Конфигурация для склонения единиц
const unitForms = {
  one: 'товар',
  few: 'товара',
  many: 'товаров'
}

// Слушатель для обновления состояния сравнения
const handleCompareUpdate = async (event: Event) => {
  // Store автоматически обновляется через события
  if (compareStore.hasItems) {
    await compareStore.loadCompareProducts()
  }
}

// Добавляем глобальные слушатели событий
if (typeof window !== 'undefined') {
  window.addEventListener('compare:state-updated', handleCompareUpdate)
  window.addEventListener('compare:cleared', handleCompareUpdate)
}

// Функция для получения URL товара
const getProductUrl = (product: any): string => {
  return `/product/${product.slug || product.id}`
}

// Функция для получения URL изображения
const getImageUrl = (imagePath?: string): string => {
  return getProductImageUrl(imagePath, '/assets/images/no-image.jpg')
}

// Функция для удаления товара из сравнения
const removeFromCompare = async (productId: number) => {
  try {
    await compareStore.removeFromCompare(productId)
  } catch (error) {
    console.error('Ошибка удаления из сравнения:', error)
  }
}

// Инициализируем сравнение при монтировании
onMounted(async () => {
  await compareStore.initCompare()
  if (compareStore.hasItems) {
    await compareStore.loadCompareProducts()
  }
})

// Очистка слушателей при размонтировании
onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('compare:state-updated', handleCompareUpdate)
    window.removeEventListener('compare:cleared', handleCompareUpdate)
  }
})
</script>

<style scoped>
/* Специфичные стили для элементов сравнения */
.compare-dropdown__item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 20px;
  border-bottom: 1px solid #f0f0f0;
  text-decoration: none;
  color: inherit;
  transition: background-color 0.2s ease;
}

.compare-dropdown__item:hover {
  background: #f8f9fa;
}

.compare-dropdown__item:last-child {
  border-bottom: none;
}

.compare-dropdown__item-image {
  width: 40px;
  height: 40px;
  border-radius: 4px;
  overflow: hidden;
  flex-shrink: 0;
  background: #f5f5f5;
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
  color: #333;
  line-height: 1.3;
  margin-bottom: 4px;
  overflow: hidden;
  text-overflow: ellipsis;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
}

.compare-dropdown__item-price {
  font-size: 13px;
  color: #666;
  font-weight: 600;
}

.compare-dropdown__item-price .price-on-request {
  color: #28a745;
}

.compare-dropdown__item-remove {
  width: 24px;
  height: 24px;
  border: none;
  background: none;
  cursor: pointer;
  border-radius: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background-color 0.2s ease;
  flex-shrink: 0;
}

.compare-dropdown__item-remove:hover {
  background: #f5f5f5;
}

.compare-dropdown__item-remove img {
  width: 16px;
  height: 16px;
  opacity: 0.6;
}

.compare-dropdown__item-remove:hover img {
  opacity: 1;
}
</style>