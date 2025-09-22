<template>
  <div :class="dropdownClass">
    <!-- Загрузка -->
    <div v-if="isLoading" :class="`${baseClass}__loading`">
      <div :class="`${baseClass}__spinner`"></div>
      <span>{{ loadingText }}</span>
    </div>

    <!-- Пустое состояние -->
    <div v-else-if="!hasItems" :class="`${baseClass}__empty`">
      <div :class="`${baseClass}__empty-icon`">
        <img :src="emptyIcon" :alt="emptyAlt">
      </div>
      <div :class="`${baseClass}__empty-text`">
        {{ emptyTitle }}
      </div>
      <div :class="`${baseClass}__empty-subtitle`">
        {{ emptySubtitle }}
      </div>
    </div>

    <!-- Содержимое -->
    <div v-else :class="`${baseClass}__content`">
      <!-- Заголовок -->
      <div :class="`${baseClass}__header`">
        <h3 :class="`${baseClass}__title`">{{ title }}</h3>
        <span :class="`${baseClass}__count`">{{ itemCount }} {{ getUnitForm(itemCount) }}</span>
      </div>

      <!-- Список товаров -->
      <div :class="`${baseClass}__items`">
        <slot name="items" :products="products"></slot>
      </div>

      <!-- Футер с кнопкой -->
      <div :class="`${baseClass}__footer`">
        <slot name="footer">
          <a
            :href="actionUrl"
            :class="`${baseClass}__action-btn`"
          >
            {{ actionText }}
          </a>
        </slot>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

interface Product {
  id: number
  name: string
  sku: string
  price: number
  main_image?: string
  [key: string]: any
}

interface Props {
  baseClass: string
  title: string
  emptyTitle: string
  emptySubtitle: string
  emptyIcon: string
  emptyAlt: string
  loadingText: string
  actionText: string
  actionUrl: string
  products: Product[]
  itemCount: number
  hasItems: boolean
  isLoading: boolean
  unitForms: {
    one: string
    few: string
    many: string
  }
}

const props = defineProps<Props>()

// Computed для класса dropdown
const dropdownClass = computed(() => props.baseClass)

// Функция для склонения единиц измерения
const getUnitForm = (count: number): string => {
  const { one, few, many } = props.unitForms

  if (count % 10 === 1 && count % 100 !== 11) {
    return one
  } else if (count % 10 >= 2 && count % 10 <= 4 && (count % 100 < 10 || count % 100 >= 20)) {
    return few
  } else {
    return many
  }
}
</script>

<style scoped>
/* Базовые стили для dropdown */
.compare-dropdown,
.wishlist-dropdown {
  max-width: 400px;
  background: white;
  border-radius: 8px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
  overflow: hidden;
}

/* Состояние загрузки */
.compare-dropdown__loading,
.wishlist-dropdown__loading {
  padding: 20px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
}

.compare-dropdown__spinner,
.wishlist-dropdown__spinner {
  width: 20px;
  height: 20px;
  border: 2px solid #f3f3f3;
  border-top: 2px solid #3498db;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

/* Пустое состояние */
.compare-dropdown__empty,
.wishlist-dropdown__empty {
  padding: 30px 20px;
  text-align: center;
}

.compare-dropdown__empty-icon,
.wishlist-dropdown__empty-icon {
  margin-bottom: 12px;
}

.compare-dropdown__empty-icon img,
.wishlist-dropdown__empty-icon img {
  width: 40px;
  height: 40px;
}

.compare-dropdown__empty-text,
.wishlist-dropdown__empty-text {
  font-size: 16px;
  font-weight: 600;
  color: #333;
  margin-bottom: 4px;
}

.compare-dropdown__empty-subtitle,
.wishlist-dropdown__empty-subtitle {
  font-size: 14px;
  color: #666;
  line-height: 1.4;
}

/* Заголовок */
.compare-dropdown__header,
.wishlist-dropdown__header {
  padding: 16px 20px;
  border-bottom: 1px solid #eee;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.compare-dropdown__title,
.wishlist-dropdown__title {
  font-size: 16px;
  font-weight: 600;
  color: #333;
  margin: 0;
}

.compare-dropdown__count,
.wishlist-dropdown__count {
  font-size: 14px;
  color: #666;
  background: #f5f5f5;
  padding: 4px 8px;
  border-radius: 12px;
}

/* Список товаров */
.compare-dropdown__items,
.wishlist-dropdown__items {
  max-height: 300px;
  overflow-y: auto;
}

/* Футер */
.compare-dropdown__footer,
.wishlist-dropdown__footer {
  padding: 16px 20px;
  border-top: 1px solid #eee;
}

.compare-dropdown__action-btn,
.wishlist-dropdown__action-btn {
  display: block;
  width: 100%;
  padding: 12px;
  background: var(--color-brand, #007bff);
  color: white;
  text-decoration: none;
  border-radius: 6px;
  text-align: center;
  font-weight: 500;
  transition: background-color 0.2s ease;
}

.compare-dropdown__action-btn:hover,
.wishlist-dropdown__action-btn:hover {
  background: var(--color-brand-dark, #0056b3);
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
</style>