<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed } from 'vue'
import { getProductImageUrl } from '../../../utils/images'
import { useCartManagement } from '../../../composables/useCartManagement'
import { useWishlist } from '../../../composables/useWishlist'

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

// Используем композаблы для корзины и избранного
const { addToCart } = useCartManagement()
const { toggleWishlist, isInWishlist, initWishlist } = useWishlist()

const isSticky = ref(false)
const stickyPanel = ref<HTMLElement>()

// Функция форматирования цены
const formatPrice = (price: number): string => {
  return new Intl.NumberFormat('ru-RU').format(price)
}

// Функция для получения правильного URL изображения
const getImageUrl = (imagePath?: string): string => {
  return getProductImageUrl(imagePath, '/assets/images/no-image.jpg')
}

// Функция для получения правильной иконки избранного
const getWishlistIcon = (productId: number): string => {
  return isInWishlist(productId) 
    ? '/assets/icons/wishlist/wishlist-heart-fill.svg'
    : '/assets/icons/wishlist/favorite.svg'
}

// Обработчики для кнопок
const handleAddToCart = async (product: Product) => {
  try {
    await addToCart(product.id, 1)
  } catch (error) {
    console.error('Ошибка добавления в корзину:', error)
  }
}

const handleToggleWishlist = async (product: Product) => {
  try {
    const wasInWishlist = isInWishlist(product.id)
    const success = await toggleWishlist(product.id)
    
    if (success) {
      const isNowInWishlist = isInWishlist(product.id)
      
      // Генерируем глобальное событие для обновления счетчика в header
      if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent('wishlist:toggle', {
          detail: {
            productId: product.id,
            isActive: isNowInWishlist,
            wasActive: wasInWishlist
          }
        }))
        
        // Также генерируем событие обновления состояния
        window.dispatchEvent(new CustomEvent('wishlist:state-updated', {
          detail: {
            productId: product.id,
            action: isNowInWishlist ? 'added' : 'removed'
          }
        }))
      }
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
  // Принудительно переинициализируем wishlist для синхронизации
  await initWishlist(true)
}

onMounted(async () => {
  window.addEventListener('scroll', handleScroll)
  handleScroll() // Проверяем начальное состояние
  
  // Инициализируем wishlist для корректного отображения иконок
  await initWishlist()
  
  // Слушаем события обновления wishlist от других компонентов
  if (typeof window !== 'undefined') {
    window.addEventListener('wishlist:state-updated', handleWishlistStateUpdate)
    window.addEventListener('wishlist:toggle', handleWishlistStateUpdate)
    window.addEventListener('wishlist:cleared', handleWishlistStateUpdate)
  }
})

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll)
  
  // Очищаем слушатели wishlist событий
  if (typeof window !== 'undefined') {
    window.removeEventListener('wishlist:state-updated', handleWishlistStateUpdate)
    window.removeEventListener('wishlist:toggle', handleWishlistStateUpdate)
    window.removeEventListener('wishlist:cleared', handleWishlistStateUpdate)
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
                <button 
                  class="sticky-cart-btn"
                  :aria-label="`Добавить в корзину ${product.name}`"
                  @click="handleAddToCart(product)"
                >
                  <img src="/assets/icons/cart/cart-white-compare.svg" alt="В корзину" class="sticky-cart-btn-img"></img>
                  <span>В корзину</span>
                </button>
                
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
  font-family: 'Inter', sans-serif;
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
  font-family: 'Inter', sans-serif;
  font-size: 16px;
  font-weight: 600;
  color: #000;
  line-height: 1;
}

.price-currency {
  font-family: 'Inter', sans-serif;
  font-size: 16px;
  font-weight: 600;
  color: #000;
  line-height: 1;
}

.price-order {
  font-family: 'Inter', sans-serif;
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

.sticky-cart-btn {
  background: #009afe;
  border: none;
  border-radius: 8px;
  padding: 8px 16px;
  display: flex;
  align-items: center;
  gap: 8px;
  color: white;
  font-family: 'Inter', sans-serif;
  font-size: 14px;
  font-weight: 600;
  flex-shrink: 0;
  cursor: pointer;
  transition: background-color 0.2s ease;
}

.sticky-cart-btn:hover {
  background: #0088e6;
}

.sticky-cart-btn-img {
  width: 16px;
  height: 17px;
  flex-shrink: 0;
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
  
  .sticky-cart-btn {
    padding: 6px 12px;
    font-size: 12px;
    gap: 6px;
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
  
  .sticky-cart-btn-img {
    width: 14px;
    height: 15px;
  }
  
  .sticky-remove-btn-img {
    width: 18px;
    height: 18px;
  }
}
</style>
