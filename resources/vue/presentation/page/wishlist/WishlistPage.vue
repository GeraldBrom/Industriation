<template>
  <div class="wishlist-page-content">
    <!-- Состояние загрузки -->
    <div v-if="isLoading" class="wishlist-loading">
      <div class="loading-spinner"></div>
      <p>Загрузка избранных товаров...</p>
    </div>

    <!-- Ошибка -->
    <div v-else-if="error" class="wishlist-error">
      <div class="error-icon">⚠️</div>
      <h3>Ошибка загрузки</h3>
      <p>{{ error }}</p>
      <button @click="loadWishlist" class="btn-retry">
        Попробовать снова
      </button>
    </div>

    <!-- Пустое избранное -->
    <div v-else-if="!hasItems" class="wishlist-empty">
      <div class="wishlist-empty-icon">💝</div>
      <h2 class="wishlist-empty-title">Ваше избранное пусто</h2>
      <p class="wishlist-empty-text">
        Добавляйте товары в избранное, чтобы не потерять их из виду
      </p>
      <a href="http://127.0.0.1:8000/catalog" class="btn-catalog">
        Перейти в каталог
      </a>
    </div>

    <!-- Список товаров -->
    <div v-else class="wishlist-content-loaded">

      
      <div class="wishlist-grid" id="dynamic-wishlist-grid">
        <!-- Товары будут отображены динамически для гостей -->
        <div 
          v-for="product in wishlistProducts" 
          :key="product.id"
          class="wishlist-item"
        >
          <article 
            class="product-card" 
            itemscope 
            itemtype="https://schema.org/Product"
            :aria-label="`Товар ${product.name} за ${formatPrice(product.price)} ₽`"
            :data-testid="`product-card-${product.id}`"
          >
            <a 
              :href="`/product/${product.slug || product.sku || product.id}`" 
              class="product-card__link" 
              :aria-label="`Перейти к товару ${product.name} цена ${formatPrice(product.price)} ₽`"
              itemprop="url"
            >
              <figure class="product-card__image" :data-product-gallery="product.id">
                <!-- Основное изображение -->
                <img 
                  :src="getImageUrl(product.main_image)" 
                  :alt="product.name" 
                  class="product-card__img" 
                  itemprop="image" 
                  loading="lazy"
                  decoding="async"
                  width="300"
                  height="300"
                  fetchpriority="auto"
                  data-current-image="0"
                >
                
                <!-- Кнопки действий в правом верхнем углу -->
                <div class="product-action__top">
                  <div 
                    data-vue-component="BtnWishlistCard" 
                    :data-product-id="product.id"
                    :data-aria-label="`Добавить в избранное ${product.name}`"
                  ></div>
                  <div 
                    data-vue-component="BtnCompareCard" 
                    :data-product-id="product.id"
                    :data-aria-label="`Добавить в сравнение ${product.name}`"
                  ></div>
                </div>
                
                <!-- Кнопка добавления в корзину снизу справа -->
                <div class="product-action__cart">
                  <div 
                    data-vue-component="BtnCheckoutCard" 
                    :data-product-id="product.id"
                    :data-aria-label="`Добавить в корзину ${product.name}`"
                  ></div>
                </div>
              </figure>
              
              <div class="product-card__content">
                <div v-if="product.price > 0" class="product-price" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
                  <div class="product-price-container">
                    <div class="product-price-group">
                      <span class="product-price-prefix">от</span>
                      <span class="product-price-value" itemprop="price" :content="product.price.toString()">
                        {{ formatPrice(product.price) }} ₽
                      </span>
                    </div>
                    <div class="product-code" itemprop="sku">{{ product.sku }}</div>
                  </div>
                  
                  <div class="product-status" itemprop="offers" itemscope itemtype="https://schema.org/Offer">
                    <link itemprop="availability" :href="product.quantity > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'">
                    <div v-if="product.quantity > 0" class="product-stock">
                      <span class="product-stock-text">
                        {{ product.quantity }} шт. 
                        <span class="product-stock-text__in-stock">в наличии</span>
                      </span>
                    </div>
                    <div v-else class="product-delivery">Под заказ</div>
                  </div>
                  
                  <meta itemprop="priceCurrency" content="RUB">
                  <meta itemprop="url" :content="`/product/${product.slug || product.sku || product.id}`">
                  <meta itemprop="priceValidUntil" :content="new Date(Date.now() + 365*24*60*60*1000).toISOString().split('T')[0]">
                  <meta itemprop="itemCondition" content="https://schema.org/NewCondition">
                  <link itemprop="availability" :href="product.quantity > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'">
                  
                  <!-- Скрытые данные продавца -->
                  <div itemprop="seller" itemscope itemtype="https://schema.org/Organization" class="visually-hidden">
                    <span itemprop="name">Промышленная Автоматизация</span>
                    <meta itemprop="url" content="http://127.0.0.1:8000">
                  </div>
                </div>
                
                <div v-else class="product-price">
                  <!-- Если нет цены, показываем "Под заказ" и SKU -->
                  <div class="product-price-container">
                    <div class="product-price-group">
                      <span class="product-price-value">Под заказ</span>
                    </div>
                    <div class="product-code" itemprop="sku">{{ product.sku }}</div>
                  </div>
                  
                  <div class="product-status">
                    <div v-if="product.quantity > 0" class="product-stock">
                      <span class="product-stock-text">
                        {{ product.quantity }} шт. 
                        <span class="product-stock-text__in-stock">в наличии</span>
                      </span>
                    </div>
                    <div v-else class="product-delivery">Под заказ</div>
                  </div>
                </div>
                
                <div class="product-info">
                  <h3 class="product-name" itemprop="name">{{ product.name }}</h3>
                  
                  <!-- Скрытые данные для голосового поиска и SEO -->
                  <div class="visually-hidden" aria-hidden="true">
                    <span itemprop="description">{{ product.name }} - промышленное оборудование по цене {{ formatPrice(product.price) }} рублей</span>
                    <span itemprop="category">Промышленная автоматизация</span>
                    <span itemprop="brand" itemscope itemtype="https://schema.org/Brand">
                      <span itemprop="name">Промышленная автоматизация</span>
                    </span>
                    <meta itemprop="productID" :content="product.id.toString()">
                    <meta itemprop="mpn" :content="product.sku">
                    <meta itemprop="gtin" :content="product.sku">
                  </div>
                </div>
              </div>
            </a>
          </article>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, watch, nextTick, onUnmounted, ref } from 'vue'
import { useWishlist } from '@composables/useWishlist'
import { useAuthStore } from '../../../stores/authStore'
import { getProductImageUrl } from '../../../utils/images'
import { ButtonInitializer } from '../../services/ButtonInitializer'

const isGuest = ref(true)
const userId = ref<string | null>(null)

// Инициализируем authStore
const authStore = useAuthStore()

const {
  wishlistProducts,
  wishlistCount,
  hasItems,
  isLoading,
  error,
  initWishlist,
  loadWishlistProducts
} = useWishlist()

// Функция форматирования цены
const formatPrice = (price: number): string => {
  return new Intl.NumberFormat('ru-RU').format(price)
}

// Функция для получения правильного URL изображения
const getImageUrl = (imagePath?: string): string => {
  return getProductImageUrl(imagePath, '/assets/images/no-image.jpg')
}

const loadWishlist = async () => {
  await initWishlist(true) // Принудительная инициализация для получения актуального состояния
  if (hasItems.value) {
    await loadWishlistProducts()
    // Обновляем состояние кнопок после загрузки товаров
    await updateWishlistButtonsState()
  }
}

// Функция для инициализации кнопок избранного в динамических карточках
const initDynamicWishlistButtons = async () => {
  // Ждем следующий тик, чтобы DOM обновился
  await nextTick()
  
  // Ищем все кнопки в динамической сетке избранного
  const dynamicGrid = document.getElementById('dynamic-wishlist-grid')
  if (!dynamicGrid) return
  
  const buttons = dynamicGrid.querySelectorAll('[data-vue-component]:not([data-vue-initialized])')
  
  // Используем статический импорт ButtonInitializer
  try {
    const initializer = new ButtonInitializer()
    
    // Инициализируем каждую кнопку
    for (const button of buttons) {
      const element = button as HTMLElement
      
      // Для кнопки избранного устанавливаем активное состояние
      if (element.getAttribute('data-vue-component') === 'BtnWishlistCard') {
        // Все товары на странице избранного должны быть активными
        element.setAttribute('data-initial-active', 'true')
      }
      
      await initializer.initializeVueComponent(element)
    }
    
    // После инициализации принудительно обновляем состояние всех кнопок избранного
    await updateWishlistButtonsState()
  } catch (error) {
    console.error('Ошибка инициализации кнопок:', error)
  }
}

// Функция для обновления состояния кнопок избранного
const updateWishlistButtonsState = async () => {
  await nextTick()
  
  // Генерируем событие обновления состояния избранного для всех кнопок
  if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('wishlist:state-updated', {
      detail: {
        wishlistItems: wishlistProducts.value.map(p => p.id)
      }
    }))
  }
}

// Функция для удаления товара из DOM
const removeProductFromDOM = (productId: number) => {
  const productCard = document.querySelector(`[data-testid="product-card-${productId}"]`)
  if (productCard) {
    const wishlistItem = productCard.closest('.wishlist-item') as HTMLElement
    if (wishlistItem) {
      wishlistItem.style.opacity = '0'
      wishlistItem.style.transform = 'translateY(-20px)'
      setTimeout(() => {
        wishlistItem.remove()
      }, 300)
    }
  }
}

// Слушаем события удаления товаров из избранного
const handleWishlistToggle = (event: CustomEvent) => {
  const { productId, isActive } = event.detail
  if (!isActive) {
    // Товар удален из избранного
    removeProductFromDOM(parseInt(productId))
  }
}

// Добавляем глобальный слушатель событий
if (typeof window !== 'undefined') {
  window.addEventListener('wishlist:toggle', handleWishlistToggle as EventListener)
}

// Отслеживаем изменения в списке товаров
watch(() => wishlistProducts.value.length, (newLength, oldLength) => {
  // Если товары закончились, показываем пустое состояние
  if (newLength === 0 && oldLength > 0) {
    setTimeout(() => {
      window.location.reload() // Только при полной очистке
    }, 1000)
  }
})

onMounted(async () => {
  // Определяем авторизацию по токену
  if (authStore.token) {
    // Если есть токен, но пользователь не загружен - загружаем
    if (!authStore.isAuthenticated) {
      await authStore.fetchUser()
    }
    
    // Если после загрузки пользователь авторизован - устанавливаем правильные значения
    if (authStore.isAuthenticated && authStore.user) {
      isGuest.value = false
      userId.value = authStore.user.id?.toString() || null
    } else {
      isGuest.value = true
      userId.value = null
    }
  } else {
    isGuest.value = true
    userId.value = null
  }
  
  // Загружаем избранное
  await loadWishlist()
  await initDynamicWishlistButtons()
  
  // Обновляем состояние всех кнопок после полной инициализации
  await updateWishlistButtonsState()
})

// Отслеживаем изменения в списке товаров для переинициализации кнопок
watch(() => wishlistProducts.value.length, async () => {
  await initDynamicWishlistButtons()
})

// Очистка слушателей при размонтировании
onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('wishlist:toggle', handleWishlistToggle as EventListener)
  }
})
</script>

