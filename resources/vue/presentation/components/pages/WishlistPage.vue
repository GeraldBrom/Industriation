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
              :href="`/products/${product.id}`" 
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
                  <meta itemprop="url" :content="`/products/${product.id}`">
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
  await initWishlist()
  if (hasItems.value) {
    await loadWishlistProducts()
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
  
  // Импортируем ButtonInitializer динамически
  try {
    const { ButtonInitializer } = await import('../../services/ButtonInitializer')
    const initializer = new ButtonInitializer()
    
    // Инициализируем каждую кнопку
    for (const button of buttons) {
      const element = button as HTMLElement
      
      // Для кнопки избранного устанавливаем активное состояние
      if (element.getAttribute('data-vue-component') === 'BtnWishlistCard') {
        element.setAttribute('data-initial-active', 'true')
      }
      
      await initializer.initializeVueComponent(element)
    }
  } catch (error) {
    console.error('Ошибка инициализации кнопок:', error)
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

<style scoped>
.wishlist-page-content {
  min-height: 400px;
}

.wishlist-loading {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
  text-align: center;
}

.loading-spinner {
  width: 40px;
  height: 40px;
  border: 3px solid #f3f3f3;
  border-top: 3px solid #007bff;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin-bottom: 20px;
}

.wishlist-error {
  text-align: center;
  padding: 60px 20px;
}

.error-icon {
  font-size: 3rem;
  margin-bottom: 20px;
}

.wishlist-error h3 {
  color: #dc3545;
  margin-bottom: 10px;
}

.wishlist-error p {
  color: #666;
  margin-bottom: 20px;
}

.btn-retry {
  padding: 10px 20px;
  background-color: #007bff;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 1rem;
}

.btn-retry:hover {
  background-color: #0056b3;
}

.wishlist-empty {
  text-align: center;
  padding: 60px 20px;
}

.wishlist-empty-icon {
  font-size: 4rem;
  margin-bottom: 20px;
}

.wishlist-empty-title {
  font-size: 1.5rem;
  font-weight: 600;
  color: #333;
  margin-bottom: 10px;
}

.wishlist-empty-text {
  color: #666;
  margin-bottom: 30px;
  font-size: 1.1rem;
}

.btn-catalog {
  display: inline-flex;
  align-items: center;
  padding: 12px 24px;
  background-color: #007bff;
  color: white;
  text-decoration: none;
  border-radius: 6px;
  font-weight: 500;
  transition: background-color 0.2s ease;
}

.btn-catalog:hover {
  background-color: #0056b3;
  color: white;
  text-decoration: none;
}

.wishlist-content-loaded {
  animation: fadeIn 0.3s ease-in;
}



.wishlist-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}

.wishlist-item {
  animation: slideInUp 0.3s ease-out;
}

/* Дополнительные стили для Vue компонента */
.visually-hidden {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

/* Fallback стили для простых карточек */
.simple-product-card {
  background: white;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  padding: 15px;
  text-align: center;
}

.simple-product-card img {
  width: 100%;
  height: 150px;
  object-fit: contain;
  margin-bottom: 10px;
}

.simple-product-card h3 {
  font-size: 1rem;
  margin: 10px 0;
  color: #333;
}

.simple-product-card p {
  margin: 5px 0;
  color: #666;
  font-size: 0.9rem;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

@keyframes fadeIn {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

@keyframes slideInUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@media (max-width: 768px) {
  .wishlist-grid {
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 15px;
  }
  
  .wishlist-empty-title {
    font-size: 1.3rem;
  }
  
  .wishlist-info {
    margin-bottom: 15px;
    padding: 12px;
  }
}
</style>
