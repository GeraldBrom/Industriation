import { ref, computed, watch } from 'vue'
import { useAuthStore } from '../stores/authStore'
import type { WishlistProduct } from '../types/product'
import { getProductImageUrl } from '../utils/images'

interface WishlistResponse {
  success: boolean
  data?: {
    products: WishlistProduct[]
    count: number
  }
  products?: WishlistProduct[]
  count?: number
  message?: string
}

const WISHLIST_STORAGE_KEY = 'guest_wishlist'

export function useWishlist() {
  const authStore = useAuthStore()
  const wishlistItems = ref<number[]>([])
  const wishlistProducts = ref<WishlistProduct[]>([])
  const isLoading = ref(false)
  const error = ref<string | null>(null)

  // Генерация session ID для гостей
  const getSessionId = (): string => {
    let sessionId = localStorage.getItem('guest_session_id')
    if (!sessionId) {
      sessionId = 'guest_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9)
      localStorage.setItem('guest_session_id', sessionId)
    }
    return sessionId
  }

  // Загрузка избранного из localStorage для гостей
  const loadGuestWishlist = (): number[] => {
    try {
      const stored = localStorage.getItem(WISHLIST_STORAGE_KEY)
      return stored ? JSON.parse(stored) : []
    } catch {
      return []
    }
  }

  // Сохранение избранного в localStorage для гостей
  const saveGuestWishlist = (items: number[]): void => {
    try {
      localStorage.setItem(WISHLIST_STORAGE_KEY, JSON.stringify(items))
    } catch (error) {
      console.error('Ошибка сохранения в localStorage:', error)
    }
  }

  // Инициализация избранного
  const initWishlist = async (): Promise<void> => {
    if (authStore.isAuthenticated) {
      await loadUserWishlist()
    } else {
      wishlistItems.value = loadGuestWishlist()
      if (wishlistItems.value.length > 0) {
        await loadWishlistProducts()
      }
    }
  }

  // Загрузка избранного авторизованного пользователя
  const loadUserWishlist = async (): Promise<void> => {
    if (!authStore.isAuthenticated) return

    isLoading.value = true
    error.value = null

    try {
      const response = await fetch('/api/wishlist', {
        method: 'GET',
        headers: {
          'Authorization': `Bearer ${authStore.token}`,
          'Accept': 'application/json',
        },
      })

      const data: WishlistResponse = await response.json()

      if (data.success && data.data) {
        // Нормализуем URL изображений
        const normalizedProducts = data.data.products.map(product => ({
          ...product,
          main_image: getProductImageUrl(product.main_image, '/assets/images/no-image.jpg')
        }))
        
        wishlistProducts.value = normalizedProducts
        wishlistItems.value = normalizedProducts.map(p => p.id)
      } else {
        error.value = data.message || 'Ошибка загрузки избранного'
      }
    } catch (err) {
      error.value = 'Ошибка сети при загрузке избранного'
      console.error('Ошибка загрузки wishlist:', err)
    } finally {
      isLoading.value = false
    }
  }

  // Загрузка информации о товарах по ID (для гостей)
  const loadWishlistProducts = async (): Promise<void> => {
    if (wishlistItems.value.length === 0) {
      wishlistProducts.value = []
      return
    }

    isLoading.value = true
    error.value = null

    try {
      const response = await fetch('/api/wishlist/products', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify({
          product_ids: wishlistItems.value
        })
      })

      const data: WishlistResponse = await response.json()

      if (data.success && data.products) {
        // Нормализуем URL изображений
        wishlistProducts.value = data.products.map(product => ({
          ...product,
          main_image: getProductImageUrl(product.main_image, '/assets/images/no-image.jpg')
        }))
      } else {
        error.value = data.message || 'Ошибка загрузки товаров'
      }
    } catch (err) {
      error.value = 'Ошибка сети при загрузке товаров'
      console.error('Ошибка загрузки товаров wishlist:', err)
    } finally {
      isLoading.value = false
    }
  }

  // Добавление товара в избранное
  const addToWishlist = async (productId: number): Promise<boolean> => {
    if (isInWishlist(productId)) {
      return true
    }

    isLoading.value = true
    error.value = null

    try {
      if (authStore.isAuthenticated) {
        // Для авторизованных пользователей
        const response = await fetch('/api/wishlist/add', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${authStore.token}`,
            'Accept': 'application/json',
          },
          body: JSON.stringify({ product_id: productId })
        })

        const data = await response.json()

        if (data.success) {
          wishlistItems.value.push(productId)
          await loadUserWishlist() // Перезагружаем для получения полной информации
          return true
        } else {
          error.value = data.message || 'Ошибка добавления в избранное'
          return false
        }
      } else {
        // Для гостей
        wishlistItems.value.push(productId)
        saveGuestWishlist(wishlistItems.value)
        await loadWishlistProducts()
        return true
      }
    } catch (err) {
      error.value = 'Ошибка сети при добавлении в избранное'
      console.error('Ошибка добавления в wishlist:', err)
      return false
    } finally {
      isLoading.value = false
    }
  }

  // Удаление товара из избранного
  const removeFromWishlist = async (productId: number): Promise<boolean> => {
    if (!isInWishlist(productId)) {
      return true
    }

    isLoading.value = true
    error.value = null

    try {
      if (authStore.isAuthenticated) {
        // Для авторизованных пользователей
        const response = await fetch('/api/wishlist/remove', {
          method: 'DELETE',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${authStore.token}`,
            'Accept': 'application/json',
          },
          body: JSON.stringify({ product_id: productId })
        })

        const data = await response.json()

        if (data.success) {
          wishlistItems.value = wishlistItems.value.filter(id => id !== productId)
          wishlistProducts.value = wishlistProducts.value.filter(p => p.id !== productId)
          return true
        } else {
          error.value = data.message || 'Ошибка удаления из избранного'
          return false
        }
      } else {
        // Для гостей
        wishlistItems.value = wishlistItems.value.filter(id => id !== productId)
        wishlistProducts.value = wishlistProducts.value.filter(p => p.id !== productId)
        saveGuestWishlist(wishlistItems.value)
        return true
      }
    } catch (err) {
      error.value = 'Ошибка сети при удалении из избранного'
      console.error('Ошибка удаления из wishlist:', err)
      return false
    } finally {
      isLoading.value = false
    }
  }

  // Переключение товара в избранном
  const toggleWishlist = async (productId: number): Promise<boolean> => {
    if (isInWishlist(productId)) {
      return await removeFromWishlist(productId)
    } else {
      return await addToWishlist(productId)
    }
  }

  // Очистка избранного
  const clearWishlist = async (): Promise<boolean> => {
    isLoading.value = true
    error.value = null

    try {
      if (authStore.isAuthenticated) {
        // Для авторизованных пользователей удаляем каждый товар
        const promises = wishlistItems.value.map(productId => removeFromWishlist(productId))
        await Promise.all(promises)
      } else {
        // Для гостей просто очищаем localStorage
        wishlistItems.value = []
        wishlistProducts.value = []
        saveGuestWishlist([])
      }
      return true
    } catch (err) {
      error.value = 'Ошибка при очистке избранного'
      console.error('Ошибка очистки wishlist:', err)
      return false
    } finally {
      isLoading.value = false
    }
  }

  // Объединение гостевого избранного с пользовательским при авторизации
  const mergeGuestWishlist = async (): Promise<void> => {
    if (!authStore.isAuthenticated) return

    const guestItems = loadGuestWishlist()
    if (guestItems.length === 0) return

    isLoading.value = true
    error.value = null

    try {
      const response = await fetch('/api/wishlist/merge', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${authStore.token}`,
          'Accept': 'application/json',
        },
        body: JSON.stringify({
          guest_products: guestItems
        })
      })

      const data = await response.json()

      if (data.success) {
        // Очищаем гостевое избранное
        localStorage.removeItem(WISHLIST_STORAGE_KEY)
        // Загружаем обновленное пользовательское избранное
        await loadUserWishlist()
      } else {
        error.value = data.message || 'Ошибка объединения избранного'
      }
    } catch (err) {
      error.value = 'Ошибка сети при объединении избранного'
      console.error('Ошибка merge wishlist:', err)
    } finally {
      isLoading.value = false
    }
  }

  // Проверка, находится ли товар в избранном
  const isInWishlist = (productId: number): boolean => {
    return wishlistItems.value.includes(productId)
  }

  // Computed свойства
  const wishlistCount = computed(() => wishlistItems.value.length)
  const hasItems = computed(() => wishlistCount.value > 0)

  // Отслеживание изменений авторизации для автоматического merge
  watch(() => authStore.isAuthenticated, async (isAuth, wasAuth) => {
    if (isAuth && !wasAuth) {
      // Пользователь авторизовался
      await mergeGuestWishlist()
    } else if (!isAuth && wasAuth) {
      // Пользователь вышел из системы
      await initWishlist()
    }
  })

  return {
    // Состояние
    wishlistItems: computed(() => wishlistItems.value),
    wishlistProducts: computed(() => wishlistProducts.value),
    wishlistCount,
    hasItems,
    isLoading: computed(() => isLoading.value),
    error: computed(() => error.value),

    // Методы
    initWishlist,
    addToWishlist,
    removeFromWishlist,
    toggleWishlist,
    clearWishlist,
    isInWishlist,
    mergeGuestWishlist,
    loadWishlistProducts
  }
}
