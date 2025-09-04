<script setup lang="ts">
import { onMounted, watch, nextTick, onUnmounted, ref } from 'vue'
import { useCompare } from '@composables/useCompare'
import { useAuthStore } from '../../../stores/authStore'
import { getProductImageUrl } from '../../../utils/images'
import { ButtonInitializer } from '../../services/ButtonInitializer'
import CompareStickyPanel from './CompareStickyPanel.vue'
import Toast from '../../components/ui/Toast.vue'

const isGuest = ref(true)
const userId = ref<string | null>(null)

// Состояние для Toast уведомлений
const showConfirmToast = ref(false)
const toastMessage = ref('')
const toastType = ref<'success' | 'error' | 'warning' | 'info'>('warning')

// Инициализируем authStore
const authStore = useAuthStore()

const {
  compareProducts,
  compareData,
  filteredCompareData,
  compareCount,
  hasItems,
  canCompare,
  isLoading,
  error,
  showOnlyDifferent,
  initCompare,
  loadCompareProducts,
  clearCompare: clearCompareAction,
  setShowOnlyDifferent,
  addToCompare,
  toggleCompare
} = useCompare()

// Функция форматирования цены
const formatPrice = (price: number): string => {
  return new Intl.NumberFormat('ru-RU').format(price)
}

// Функция для получения правильного URL изображения
const getImageUrl = (imagePath?: string): string => {
  return getProductImageUrl(imagePath, '/assets/images/no-image.jpg')
}

// Функция для получения значения атрибута для конкретного товара
const getAttributeValue = (attribute: any, productId: number): string => {
  const value = attribute.values.find((v: any) => v.product_id === productId)
  return value ? value.value : '—'
}

// Переключение режима "только различающиеся"
const toggleDifferentOnly = () => {
  setShowOnlyDifferent(!showOnlyDifferent.value)
}


const loadCompare = async () => {
  await initCompare() // Обычная инициализация без принудительной перезагрузки
  if (hasItems.value) {
    await loadCompareProducts()
    // Обновляем состояние кнопок после загрузки товаров
    await updateCompareButtonsState()
  }
}

// Функции для управления Toast
const showConfirmClearToast = () => {
  toastMessage.value = 'Вы уверены, что хотите очистить список сравнения?'
  toastType.value = 'warning'
  showConfirmToast.value = true
}

const confirmClear = async () => {
  showConfirmToast.value = false
  await clearCompareAction()
  
  // Показываем уведомление об успешной очистке
  setTimeout(() => {
    toastMessage.value = 'Список сравнения очищен'
    toastType.value = 'success'
    showConfirmToast.value = true
  }, 300)
}

const cancelClear = () => {
  showConfirmToast.value = false
}

// Очистка сравнения с подтверждением
const clearCompare = () => {
  showConfirmClearToast()
}

// Функция для инициализации кнопок сравнения в динамических карточках
const initDynamicCompareButtons = async () => {
  // Ждем следующий тик, чтобы DOM обновился
  await nextTick()
  
  // Ищем все кнопки в динамических сетках сравнения
  const dynamicGrids = [
    document.getElementById('dynamic-compare-grid'),
    document.getElementById('dynamic-compare-products-grid')
  ].filter(Boolean)
  
  for (const grid of dynamicGrids) {
    if (!grid) continue
    
    const buttons = grid.querySelectorAll('[data-vue-component]:not([data-vue-initialized])')
    
    // Используем статический импорт ButtonInitializer
    try {
      const initializer = new ButtonInitializer()
      
      // Инициализируем каждую кнопку
      for (const button of buttons) {
        const element = button as HTMLElement
        
        // Для кнопки сравнения устанавливаем активное состояние
        if (element.getAttribute('data-vue-component') === 'BtnCompareCard') {
          // Все товары на странице сравнения должны быть активными
          element.setAttribute('data-initial-active', 'true')
        }
        
        await initializer.initializeVueComponent(element)
      }
      
      // После инициализации принудительно обновляем состояние всех кнопок сравнения
      await updateCompareButtonsState()
    } catch (error) {
      console.error('Ошибка инициализации кнопок:', error)
    }
  }
}

// Функция для обновления состояния кнопок сравнения
const updateCompareButtonsState = async () => {
  await nextTick()
  
  // Генерируем событие обновления состояния сравнения для всех кнопок
  if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('compare:state-updated', {
      detail: {
        compareItems: compareProducts.value.map(p => p.id)
      }
    }))
  }
}

// Функция для удаления товара из DOM
const removeProductFromDOM = (productId: number) => {
  const productCard = document.querySelector(`[data-testid="product-card-${productId}"]`)
  if (productCard) {
    const compareItem = productCard.closest('.compare-item, .compare-product-item') as HTMLElement
    if (compareItem) {
      compareItem.style.opacity = '0'
      compareItem.style.transform = 'translateY(-20px)'
      setTimeout(() => {
        compareItem.remove()
      }, 300)
    }
  }
}

// Функция для удаления товара из сравнения (для sticky панели)
const handleRemoveProduct = async (productId: number) => {
  try {
    // Используем toggleCompare для удаления товара из сравнения
    const success = await toggleCompare(productId)
    
    if (success) {
      console.log('ComparePage: товар успешно удален из сравнения:', productId)
      
      // Показываем уведомление об удалении
      toastMessage.value = 'Товар удален из сравнения'
      toastType.value = 'info'
      showConfirmToast.value = true
      
      // Скрываем уведомление через 3 секунды
      setTimeout(() => {
        showConfirmToast.value = false
      }, 3000)
    }
  } catch (error) {
    console.error('ComparePage: ошибка при удалении товара из сравнения:', error)
    
    // Показываем уведомление об ошибке
    toastMessage.value = 'Ошибка при удалении товара из сравнения'
    toastType.value = 'error'
    showConfirmToast.value = true
    
    // Скрываем уведомление через 3 секунды
    setTimeout(() => {
      showConfirmToast.value = false
    }, 3000)
  }
}

// Слушаем события удаления товаров из сравнения
const handleCompareToggle = (event: CustomEvent) => {
  const { productId, isActive } = event.detail
  if (!isActive) {
    // Товар удален из сравнения
    removeProductFromDOM(parseInt(productId))
  }
}

// Добавляем глобальный слушатель событий
if (typeof window !== 'undefined') {
  window.addEventListener('compare:toggle', handleCompareToggle as EventListener)
}

// Отслеживаем изменения в списке товаров
watch(() => compareProducts.value.length, (newLength, oldLength) => {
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
  
  // Загружаем сравнение
  await loadCompare()
  
  // Логируем данные каждого продукта
  if (compareProducts.value.length > 0) {
    console.log('ComparePage: данные продуктов:')
    compareProducts.value.forEach((product, index) => {
      console.log(`Продукт ${index + 1}:`, {
        id: product.id,
        name: product.name,
        sku: product.sku,
        price: product.price,
        quantity: product.quantity,
        main_image: product.main_image,
        attributes: (product as any).attributes,
        fullData: product
      })
    })
  }
  
  await initDynamicCompareButtons()
  
  // Обновляем состояние всех кнопок после полной инициализации
  await updateCompareButtonsState()
})

// Отслеживаем изменения в списке товаров для переинициализации кнопок
watch(() => compareProducts.value.length, async () => {
  await initDynamicCompareButtons()
})

// Очистка слушателей при размонтировании
onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('compare:toggle', handleCompareToggle as EventListener)
  }
})
</script>

<template>
  <div class="compare-page-content">
    <!-- Toast для подтверждения действий -->
    <div v-if="showConfirmToast && toastType === 'warning'" class="confirmation-toast">
      <div class="toast-overlay" @click="cancelClear"></div>
      <div class="toast-confirm">
        <div class="toast-confirm__icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 9V13M12 17H12.01M21 12C21 16.9706 16.9706 21 12 21C7.02944 21 3 16.9706 3 12C3 7.02944 7.02944 3 12 3C16.9706 3 21 7.02944 21 12Z" stroke="#f59e0b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
        <div class="toast-confirm__content">
          <h3 class="toast-confirm__title">Подтверждение действия</h3>
          <p class="toast-confirm__message">{{ toastMessage }}</p>
        </div>
        <div class="toast-confirm__actions">
          <button @click="cancelClear" class="btn-cancel">Отмена</button>
          <button @click="confirmClear" class="btn-confirm">Очистить</button>
        </div>
      </div>
    </div>

    <!-- Toast для обычных уведомлений -->
    <Toast 
      v-if="showConfirmToast && toastType !== 'warning'"
      :type="toastType"
      :message="toastMessage"
      :duration="3000"
      @close="showConfirmToast = false"
    />
    <!-- Sticky панель с мини-карточками товаров -->
    <CompareStickyPanel 
      v-if="hasItems && compareProducts.length > 0"
      :products="compareProducts"
      :clear-compare="clearCompare"
      @remove-product="handleRemoveProduct"
    />

    <!-- Состояние загрузки -->
    <div v-if="isLoading" class="compare-loading">
      <div class="loading-spinner"></div>
      <p>Загрузка товаров для сравнения...</p>
    </div>

    <!-- Ошибка -->
    <div v-else-if="error" class="compare-error">
      <div class="error-icon">⚠️</div>
      <h3>Ошибка загрузки</h3>
      <p>{{ error }}</p>
      <button @click="loadCompare" class="btn-retry">
        Попробовать снова
      </button>
    </div>

    <!-- Пустое сравнение -->
    <div v-else-if="!hasItems" class="compare-empty">
      <div class="compare-empty-icon">⚖️</div>
      <h2 class="compare-empty-title">Список сравнения пуст</h2>
      <p class="compare-empty-text">
        Добавляйте товары в сравнение, чтобы найти лучший вариант
      </p>
      
      
      <a href="http://127.0.0.1:8000/catalog" class="btn-catalog">
        Перейти в каталог
      </a>
    </div>

    <!-- Недостаточно товаров для сравнения -->
    <div v-else-if="!canCompare" class="compare-insufficient">
      <div class="compare-insufficient-icon">📊</div>
      <h2 class="compare-insufficient-title">Добавьте еще товары</h2>
      <p class="compare-insufficient-text">
        Для сравнения необходимо минимум 2 товара. У вас: {{ compareCount }}
      </p>
      
      <!-- Показываем товары в сравнении -->
      <div class="compare-grid" id="dynamic-compare-grid">
        <div 
          v-for="product in compareProducts" 
          :key="product.id"
          class="compare-item"
        >
          <article 
            class="product-card" 
            itemscope 
            itemtype="https://schema.org/Product"
            :aria-label="`Товар ${product.name} за ${formatPrice(product.price)} ₽`"
            :data-testid="`product-card-${product.id}`"
          >
            <a 
              :href="`/product/${product.id}`" 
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
                    data-initial-active="true"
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
                  <meta itemprop="url" :content="`/product/${product.id}`">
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
      
      <a href="http://127.0.0.1:8000/catalog" class="btn-catalog">
        Добавить товары из каталога
      </a>
    </div>

    <!-- Полное сравнение товаров -->
    <div v-else class="compare-content-loaded">
      <!-- Заголовок сравнения с кнопкой очистки -->
      <div class="compare-header">
        <h1 class="compare-title">Сравнение товаров</h1>
        <button @click="clearCompare" class="btn-clear-all">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 4L11.466 12.0086C11.4193 12.71 11.3959 13.0607 11.2444 13.3267C11.111 13.5608 10.9098 13.749 10.6674 13.8665C10.392 14 10.0404 14 9.33743 14H6.66247C5.95947 14 5.60797 14 5.33255 13.8665C5.09007 13.749 4.88889 13.5608 4.75551 13.3267C4.60401 13.0607 4.58063 12.71 4.53387 12.0086L3.99996 4M2.66663 4H13.3333M10.6666 4L10.4862 3.45871C10.3114 2.93417 10.2239 2.67189 10.0618 2.47799C9.91856 2.30675 9.73469 2.17421 9.52696 2.09252C9.29169 2 9.01529 2 8.46236 2H7.53756C6.98463 2 6.70823 2 6.47297 2.09252C6.26524 2.17421 6.08135 2.30675 5.93815 2.47799C5.77599 2.67189 5.68857 2.93417 5.51372 3.45871L5.33329 4" stroke="#595959" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          <span>Удалить все</span>
        </button>
      </div>

      <!-- Товары для сравнения -->
      <div class="compare-products-grid" id="dynamic-compare-products-grid">
        <div 
          v-for="product in compareProducts" 
          :key="product.id"
          class="compare-product-item"
        >
          <article 
            class="product-card product-card--compare" 
            itemscope 
            itemtype="https://schema.org/Product"
            :aria-label="`Товар ${product.name} за ${formatPrice(product.price)} ₽`"
            :data-testid="`product-card-${product.id}`"
          >
            <a 
              :href="`/product/${product.id}`" 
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
                    :data-aria-label="`Удалить из сравнения ${product.name}`"
                    data-initial-active="true"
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
                  <meta itemprop="url" :content="`/product/${product.id}`">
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

    <!-- Блок сравнения характеристик (вне контейнера) -->
    <div v-if="filteredCompareData.length > 0" class="compare-characteristics">
      <div class="container">
        <!-- Заголовок с переключателем -->
        <div class="compare-characteristics-header">
          <h2 class="compare-characteristics-title">Сравнение характеристик</h2>
          <div class="compare-filter-controls">
            <div class="compare-filter-toggle">
              <div class="compare-filter-icon">
                <img src="/assets/icons/compare/CompareToggle.svg" alt="Только различающиеся"></img>
              </div>
              <span class="compare-filter-label">Только различающиеся</span>
            </div>
            <button 
              class="compare-toggle-switch"
              :class="{ 'active': showOnlyDifferent }"
              @click="toggleDifferentOnly"
              :aria-label="showOnlyDifferent ? 'Показать все характеристики' : 'Показать только различающиеся'"
            >
              <div class="switch-track">
                <div class="switch-thumb"></div>
              </div>
            </button>
          </div>
        </div>

        <!-- Категории характеристик -->
        <div 
          v-for="category in filteredCompareData" 
          :key="category.id"
          class="compare-category"
        >
          <h3 class="compare-category-title">{{ category.name }}</h3>
          
          <div class="compare-attributes">
            <div 
              v-for="attribute in category.attributes" 
              :key="attribute.id"
              class="compare-attribute-row"
              :class="{ 'different': attribute.is_different }"
            >
              <div class="compare-attribute-values">
                <div 
                  v-for="(product, index) in compareProducts" 
                  :key="product.id"
                  class="compare-attribute-value"
                >
                  <div class="compare-attribute-header">
                    <div 
                      v-if="attribute.is_different" 
                      class="compare-different-icon"
                      title="Различающееся значение"
                    >
                      <img src="/assets/icons/compare/CompareAttribute.svg" alt="Различающееся значение"></img>
                    </div>
                    <span class="compare-attribute-name">{{ attribute.name }}</span>
                  </div>
                  <div class="compare-attribute-text">
                    {{ getAttributeValue(attribute, product.id) }}
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped lang="scss">
// Стили для Toast подтверждения
.confirmation-toast {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 10000;
  display: flex;
  align-items: center;
  justify-content: center;
}

.toast-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  backdrop-filter: blur(4px);
}

.toast-confirm {
  position: relative;
  background: white;
  border-radius: 12px;
  padding: 24px;
  max-width: 400px;
  width: 90%;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
  animation: slideIn 0.3s ease-out;

  &__icon {
    display: flex;
    justify-content: center;
    margin-bottom: 16px;
  }

  &__content {
    text-align: center;
    margin-bottom: 24px;
  }

  &__title {
    font-size: 18px;
    font-weight: 600;
    color: #111827;
    margin-bottom: 8px;
  }

  &__message {
    font-size: 14px;
    color: #6b7280;
    line-height: 1.5;
  }

  &__actions {
    display: flex;
    gap: 12px;
    justify-content: center;
  }
}

.btn-cancel,
.btn-confirm {
  padding: 10px 20px;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
  border: 1px solid;
  min-width: 100px;

  &:focus {
    outline: 2px solid;
    outline-offset: 2px;
  }
}

.btn-cancel {
  background: white;
  color: #6b7280;
  border-color: #d1d5db;

  &:hover {
    background: #f9fafb;
    border-color: #9ca3af;
  }

  &:focus {
    outline-color: #6b7280;
  }
}

.btn-confirm {
  background: #ef4444;
  color: white;
  border-color: #ef4444;

  &:hover {
    background: #dc2626;
    border-color: #dc2626;
  }

  &:focus {
    outline-color: #ef4444;
  }
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: scale(0.95) translateY(-20px);
  }
  to {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
}
</style>
