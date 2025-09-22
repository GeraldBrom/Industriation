
<script setup lang="ts">
import { onMounted, watch, nextTick, onUnmounted, ref } from 'vue'
import { useWishlist } from '@composables/useWishlist'
import { useAuthStore } from '../../../stores/authStore'
import { ButtonInitializer } from '../../services/ButtonInitializer'
import ProductCard from '../../components/card/ProductCard.vue'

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


const loadWishlist = async () => {
  await initWishlist() // Обычная инициализация без принудительной перезагрузки
  if (hasItems) {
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
  if (typeof window !== 'undefined' && wishlistProducts) {
    window.dispatchEvent(new CustomEvent('wishlist:state-updated', {
      detail: {
        wishlistItems: wishlistProducts.map(p => p.id)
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
watch(() => wishlistProducts?.length || 0, (newLength, oldLength) => {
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
watch(() => wishlistProducts?.length || 0, async () => {
  await initDynamicWishlistButtons()
})

// Очистка слушателей при размонтировании
onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('wishlist:toggle', handleWishlistToggle as EventListener)
  }
})
</script>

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
      <a href="/catalog" class="btn-catalog">
        Перейти в каталог
      </a>
    </div>

    <!-- Список товаров -->
    <div v-else class="wishlist-content-loaded">

      
      <div class="wishlist-grid" id="dynamic-wishlist-grid">
        <!-- Товары будут отображены динамически для гостей -->
        <div
          v-for="product in wishlistProducts || []"
          :key="product.id"
          class="wishlist-item"
        >
          <ProductCard
            :product="product"
            :wishlist-active="true"
          />
        </div>
      </div>
    </div>
  </div>
</template>


