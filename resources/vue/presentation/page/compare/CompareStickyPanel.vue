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
                  <img src="/assets/icons/ui/trash-blank-alt.svg" alt="Удалить из сравнения" class="sticky-remove-btn-img"></img>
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

</style>
