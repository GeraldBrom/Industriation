<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'
import ProductCard from './ProductCard.vue'

interface Product {
  id: number
  name: string
  price: number
  sku: string
  quantity: number
  main_image?: string
  slug?: string
}

interface Props {
  product: Product
}

const props = defineProps<Props>()

// Импортируем модуль синхронизации высоты карточек
let productCardHeightSync: any = null

// Обработчик клика по кнопке "В корзину"
const handleAddToCart = (event: Event) => {
  event.preventDefault()
  // Здесь можно добавить логику добавления в корзину
  console.log('Добавить в корзину:', props.product.id)
}

onMounted(async () => {
  try {
    // Динамический импорт модуля синхронизации высоты
    const module = await import('../../../../js/components/product-card-height-sync')
    productCardHeightSync = module.default

    // Принудительно запускаем синхронизацию для сравнения
    setTimeout(() => {
      if (productCardHeightSync) {
        productCardHeightSync.forceSynchronize()
      }
    }, 100)
  } catch (error) {
    console.warn('Не удалось загрузить модуль синхронизации высоты карточек:', error)
  }
})

onUnmounted(() => {
  // При размонтировании компонента принудительно запускаем синхронизацию
  // чтобы пересчитать высоты оставшихся карточек
  setTimeout(() => {
    if (productCardHeightSync) {
      productCardHeightSync.forceSynchronize()
    }
  }, 100)
})
</script>

<template>
  <div class="compare-product-wrapper">
    <!-- Используем стандартный компонент ProductCard -->
    <ProductCard
      :product="product"
      :show-cart-button="true"
      :compare-active="true"
      class=""
    />

  </div>
</template>

<style scoped lang="scss">
.compare-product-wrapper {
  display: flex;
  flex-direction: column;
}

// Действия под карточками товаров
.product-actions {
  margin-top: 16px;
  padding-top: 16px;
  border-top: 1px solid #E5E5E5;
}

.product-actions-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.product-action-btn {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 6px;
  background: #F8F9FA;
  border: 1px solid #E5E5E5;
  cursor: pointer;
  transition: all 0.2s ease;

  &:hover {
    background: #E9ECEF;
    border-color: #DEE2E6;
  }
}

.btn-cart {
  flex: 1;
  background: #2196F3;
  color: white;
  border: none;
  border-radius: 6px;
  padding: 8px 12px;
  font-size: 12px;
  font-weight: 500;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  transition: background-color 0.2s ease;

  &:hover {
    background: #1976D2;
  }

  svg {
    width: 14px;
    height: 14px;
  }
}

// Адаптивность
@media (max-width: 768px) {
  .product-actions-row {
    flex-direction: column;
    gap: 12px;
  }

  .btn-cart {
    order: -1;
    width: 100%;
  }

  .product-action-btn {
    display: none; // На мобильных скрываем иконки действий
  }
}
</style>