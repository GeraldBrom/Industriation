<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed } from 'vue'
import { getProductImageUrl } from '../../../utils/images'
import { useWishlistStore } from '../../../stores/wishlistStore'

interface Product {
  id: number
  name: string
  sku: string
  price: number
  quantity: number
  main_image?: string
}

interface Props {
  products: Product[]
  clearCompare: () => void
}

const props = defineProps<Props>()

// Используем store для избранного
const wishlistStore = useWishlistStore()

const isSticky = ref(false)
const stickyPanel = ref<HTMLElement>()

// Функция форматирования цены
const formatPrice = (price: number): string => {
  return new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 0 }).format(price)
}

// Функция для получения правильного URL изображения
const getImageUrl = (imagePath?: string): string => {
  return getProductImageUrl(imagePath, '/assets/images/no-image.jpg')
}

// Функция для проверки, находится ли товар в избранном
const isInWishlist = (productId: number): boolean => {
  if (!wishlistStore || typeof wishlistStore.isInWishlist !== 'function') {
    return false
  }
  return wishlistStore.isInWishlist(productId)
}

// Функция для получения правильной иконки избранного
const getWishlistIcon = (productId: number): string => {
  return isInWishlist(productId)
    ? '/assets/icons/wishlist/wishlist-heart-fill.svg'
    : '/assets/icons/wishlist/favorite.svg'
}

// Обработчики для кнопок

const handleToggleWishlist = async (product: Product) => {
  try {
    if (!wishlistStore || typeof wishlistStore.toggleWishlist !== 'function') {
      console.warn('WishlistStore не инициализирован')
      return
    }

    const wasInWishlist = wishlistStore.isInWishlist(product.id)
    const success = await wishlistStore.toggleWishlist(product.id)

    if (success) {
      const isNowInWishlist = wishlistStore.isInWishlist(product.id)

      // События генерируются автоматически в store через notifyStateChange
    }
  } catch (error) {
    console.error('Ошибка работы с избранным:', error)
  }
}

// Обработчик прокрутки
const handleScroll = () => {
  if (!stickyPanel.value) return
  
  const scrollTop = window.pageYOffset || document.documentElement.scrollTop
  
  // Находим блок с товарами для сравнения
  const compareProductsGrid = document.querySelector('.compare-products-grid')
  if (!compareProductsGrid) return
  
  // Получаем позицию блока с товарами
  const gridRect = compareProductsGrid.getBoundingClientRect()
  const gridTop = gridRect.top + scrollTop
  
  // Панель становится sticky когда блок с товарами скрывается за header
  const headerHeight = 88 // Высота sticky header (5.5rem = 88px)
  const triggerPoint = gridTop - headerHeight
  
  isSticky.value = scrollTop > triggerPoint
}

// Слушатель для синхронизации с другими экземплярами wishlist
const handleWishlistStateUpdate = async (event: Event) => {
  try {
    // Принудительно переинициализируем wishlist для синхронизации
    if (wishlistStore && typeof wishlistStore.initWishlist === 'function') {
      await wishlistStore.initWishlist(true)
    }
  } catch (error) {
    console.error('Ошибка обновления wishlist:', error)
  }
}

onMounted(async () => {
  try {
    window.addEventListener('scroll', handleScroll)
    handleScroll() // Проверяем начальное состояние

    // Инициализируем wishlist для корректного отображения иконок
    if (wishlistStore && typeof wishlistStore.initWishlist === 'function') {
      await wishlistStore.initWishlist()
    }

    // Слушаем события обновления wishlist от других компонентов
    if (typeof window !== 'undefined') {
      window.addEventListener('wishlist:state-updated', handleWishlistStateUpdate)
      window.addEventListener('wishlist:toggle', handleWishlistStateUpdate)
      window.addEventListener('wishlist:cleared', handleWishlistStateUpdate)
    }
  } catch (error) {
    console.error('CompareStickyPanel: Ошибка инициализации:', error)
  }
})

onUnmounted(() => {
  try {
    window.removeEventListener('scroll', handleScroll)

    // Очищаем слушатели wishlist событий
    if (typeof window !== 'undefined') {
      window.removeEventListener('wishlist:state-updated', handleWishlistStateUpdate)
      window.removeEventListener('wishlist:toggle', handleWishlistStateUpdate)
      window.removeEventListener('wishlist:cleared', handleWishlistStateUpdate)
    }
  } catch (error) {
    console.error('CompareStickyPanel: Ошибка очистки:', error)
  }
})
</script>

<template>
  <div 
    ref="stickyPanel"
    class="compare-sticky-panel"
    :class="{ 'is-sticky': isSticky }"
  >
    <div class="container">
      <div class="compare-sticky-content">
        <!-- Мини-карточки товаров -->
        <div class="compare-sticky-products">
          <div 
            v-for="product in products" 
            :key="product.id"
            class="compare-sticky-product"
          >
            <!-- Верхняя часть: изображение и название -->
            <div class="compare-sticky-top">
              <!-- Изображение товара -->
              <div class="compare-sticky-image">
                <img 
                  :src="getImageUrl(product.main_image)" 
                  :alt="product.name"
                  loading="lazy"
                >
              </div>
              
              <!-- Информация о товаре -->
              <div class="compare-sticky-info">
                <h4 class="compare-sticky-name">{{ product.name }}</h4>
              </div>
            </div>
            
            <!-- Нижняя часть: цена и кнопки -->
            <div class="compare-sticky-bottom">
              <div class="compare-sticky-price">
                <template v-if="product.price && product.price > 0">
                  <span class="price-value">{{ formatPrice(product.price) }}</span>
                  <span class="price-currency">₽</span>
                </template>
                <template v-else>
                  <span class="price-order">Под заказ</span>
                </template>
              </div>
              
              <div class="compare-sticky-buttons">
                <!-- Кнопка избранного -->
                <button 
                  class="sticky-wishlist-btn"
                  :class="{ 'active': isInWishlist(product.id) }"
                  :aria-label="isInWishlist(product.id) ? `Удалить из избранного ${product.name}` : `Добавить в избранное ${product.name}`"
                  @click="handleToggleWishlist(product)"
                >
                  <img 
                    :src="getWishlistIcon(product.id)" 
                    :alt="isInWishlist(product.id) ? 'Удалить из избранного' : 'В избранное'" 
                    class="sticky-wishlist-btn-icon"
                  />
                </button>
                
                <!-- Кнопка корзины -->
                <div
                  data-add-to-cart-card
                  :data-product-id="product.id"
                  :data-aria-label="`Добавить в корзину ${product.name}`"
                  class="sticky-cart-btn-wrapper"
                ></div>
                
                <!-- Кнопка удаления из сравнения -->
                <button 
                  class="sticky-remove-btn"
                  :aria-label="`Удалить ${product.name} из сравнения`"
                  @click="$emit('removeProduct', product.id)"
                >
                  <img src="/assets/icons/ui/trash-wishlist.svg" alt="Удалить" class="sticky-remove-btn-img"></img>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.compare-sticky-panel {
  background: white;
  border-bottom: 1px solid #efefef;
  box-shadow: 0px 4px 10px 0px rgba(0, 0, 0, 0.05);
  transition: all 0.3s ease;
  z-index: 999;
  
  /* Изначально скрыта */
  position: fixed;
  top: -200px;
  left: 0;
  right: 0;
  opacity: 0;
  visibility: hidden;
}

.compare-sticky-panel.is-sticky {
  /* Позиционируем под sticky header */
  top: 88px; /* Высота sticky header */
  opacity: 1;
  visibility: visible;
  animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.compare-sticky-content {
  padding: 10px 0;
}

.compare-sticky-products {
  display: flex;
  gap: 16px;
  overflow-x: auto;
  padding-bottom: 10px;
}

.compare-sticky-product {
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 0;
  flex: 0 0 auto;
  width: 278px; /* Фиксированная ширина согласно дизайну */
}

.compare-sticky-top {
  display: flex;
  gap: 8px;
  align-items: center;
}

.compare-sticky-image {
  width: 100px;
  height: 100px;
  border-radius: 8px;
  overflow: hidden;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f8f9fa;
  padding: 16px;
}

.compare-sticky-image img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.compare-sticky-info {
  flex: 1;
  min-width: 0;
  max-width: 162px;
}

.compare-sticky-name {
  font-size: 14px;
  font-weight: 400;
  line-height: normal;
  color: #000;
  margin: 0;
  overflow: hidden;
  display: -webkit-box;
  -webkit-box-orient: vertical;
  text-overflow: ellipsis;
}

.compare-sticky-bottom {
  display: flex;
  align-items: center;
  justify-content: flex-start;
  gap: 4px;
  width: 100%;
}

.compare-sticky-price {
  display: flex;
  align-items: center;
  gap: 4px;
}

.price-value {
  font-size: 16px;
  font-weight: 600;
  color: #000;
  line-height: 1;
}

.price-currency {
  font-size: 16px;
  font-weight: 600;
  color: #000;
  line-height: 1;
}

.price-order {
  font-size: 16px;
  font-weight: 600;
  color: #000;
  line-height: 1;
}

.compare-sticky-buttons {
  display: flex;
  align-items: center;
  gap: 4px;
  flex: 1;
  justify-content: space-between;
  margin-left: 8px;
}

.sticky-wishlist-btn {
  width: 33px;
  height: 33px;
  background: #e0f3ff;
  border: none;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  cursor: pointer;
  transition: background-color 0.2s ease, transform 0.2s ease;
}

.sticky-wishlist-btn:hover {
  background: #b8e6ff;
  transform: scale(1.05);
}

.sticky-wishlist-btn.active {
  background: #ffebeb;
}

.sticky-wishlist-btn.active:hover {
  background: #ffd6d6;
}

.sticky-wishlist-btn-icon {
  width: 24px;
  height: 24px;
  flex-shrink: 0;
}

.sticky-cart-btn-wrapper {
  width: 33px;
  height: 33px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.sticky-cart-btn-wrapper .btn-checkout-card {
  width: 33px !important;
  height: 33px !important;
  background: #009afe !important;
  border: none !important;
  border-radius: 8px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  cursor: pointer !important;
  transition: background-color 0.2s ease !important;
}

.sticky-cart-btn-wrapper .btn-checkout-card:hover {
  background: #0088e6 !important;
}

.sticky-cart-btn-wrapper .btn-checkout-card img {
  width: 16px !important;
  height: 16px !important;
}

.sticky-remove-btn {
  background: none;
  border: none;
  cursor: pointer;
  padding: 2px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: opacity 0.2s ease;
  flex-shrink: 0;
}

.sticky-remove-btn:hover {
  opacity: 0.7;
}

.sticky-remove-btn-img {
  width: 20px;
  height: 20px;
}

/* Адаптивность */
@media (max-width: 768px) {
  .compare-sticky-products {
    gap: 12px;
  }
  
  .compare-sticky-product {
    width: 240px;
    gap: 8px;
  }
  
  .compare-sticky-top {
    gap: 6px;
  }
  
  .compare-sticky-image {
    width: 80px;
    height: 80px;
    padding: 12px;
  }
  
  .compare-sticky-info {
    max-width: 120px;
  }
  
  .compare-sticky-name {
    font-size: 12px;
  }
  
  .compare-sticky-bottom {
    gap: 3px;
  }
  
  .price-value,
  .price-currency,
  .price-order {
    font-size: 14px;
  }
  
  .sticky-cart-btn-wrapper {
    width: 28px;
    height: 28px;
  }

  .sticky-cart-btn-wrapper .btn-checkout-card {
    width: 28px !important;
    height: 28px !important;
  }
  
  .compare-sticky-buttons {
    margin-left: 6px;
    gap: 3px;
  }
  
  .sticky-wishlist-btn {
    width: 28px;
    height: 28px;
  }
  
  .sticky-wishlist-btn-icon {
    width: 20px;
    height: 20px;
  }
  
  .sticky-cart-btn-wrapper .btn-checkout-card img {
    width: 14px !important;
    height: 14px !important;
  }
  
  .sticky-remove-btn-img {
    width: 18px;
    height: 18px;
  }
}
</style>
