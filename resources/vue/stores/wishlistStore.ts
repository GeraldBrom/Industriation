import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { useAuthStore } from './authStore'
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
const STORAGE_EVENT_KEY = 'wishlist_sync'

// Утилита для debouncing
const debounce = (func: Function, delay: number) => {
  let timeoutId: NodeJS.Timeout
  return (...args: any[]) => {
    clearTimeout(timeoutId)
    timeoutId = setTimeout(() => func.apply(null, args), delay)
  }
}

export const useWishlistStore = defineStore('wishlist', () => {
  // State
  const wishlistItems = ref<number[]>([])
  const wishlistProducts = ref<WishlistProduct[]>([])
  const isLoading = ref(false)
  const error = ref<string | null>(null)
  const isInitialized = ref(false)
  const loadingRequestTimestamp = ref(0)

  // Computed
  const wishlistCount = computed(() => wishlistItems.value.length)
  const hasItems = computed(() => wishlistCount.value > 0)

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

  // Сохранение избранного в localStorage для гостей + синхронизация между вкладками
  const saveGuestWishlist = (items: number[]): void => {
    try {
      localStorage.setItem(WISHLIST_STORAGE_KEY, JSON.stringify(items))

      // Генерируем событие для синхронизации между вкладками
      localStorage.setItem(STORAGE_EVENT_KEY, JSON.stringify({
        timestamp: Date.now(),
        action: 'update',
        items: items
      }))
    } catch (error) {
      console.error('Ошибка сохранения в localStorage:', error)
    }
  }

  // Инициализация избранного
  const initWishlist = async (force: boolean = false): Promise<void> => {
    if (isInitialized.value && !force) {
      return
    }

    const authStore = useAuthStore()

    if (authStore.isAuthenticated) {
      await loadUserWishlist()
    } else {
      const loadedItems = loadGuestWishlist()
      const existingItems = [...wishlistItems.value]
      const mergedItems = [...new Set([...existingItems, ...loadedItems])]

      wishlistItems.value = mergedItems

      if (wishlistItems.value.length > 0) {
        await debouncedLoadWishlistProducts()
      }
    }

    isInitialized.value = true
  }

  // Загрузка избранного авторизованного пользователя
  const loadUserWishlist = async (): Promise<void> => {
    const authStore = useAuthStore()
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

    // Проверяем, не выполняется ли уже загрузка с теми же данными
    const currentTimestamp = Date.now()
    const itemsHash = wishlistItems.value.sort((a, b) => a - b).join(',')

    if (isLoading.value && currentTimestamp - loadingRequestTimestamp.value < 1000) {
      return // Игнорируем повторные вызовы в течение 1 секунды
    }

    isLoading.value = true
    loadingRequestTimestamp.value = currentTimestamp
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

  // Debounced версия загрузки для уменьшения количества запросов
  const debouncedLoadWishlistProducts = debounce(loadWishlistProducts, 300)

  // Добавление товара в избранное
  const addToWishlist = async (productId: number): Promise<boolean> => {
    if (!isInitialized.value) {
      await initWishlist()
    }

    const authStore = useAuthStore()

    if (!authStore.isAuthenticated) {
      const currentStoredItems = loadGuestWishlist()
      wishlistItems.value = currentStoredItems
    }

    if (isInWishlist(productId)) {
      return true
    }

    isLoading.value = true
    error.value = null

    try {
      if (authStore.isAuthenticated) {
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
          await loadUserWishlist()
          notifyStateChange()
          return true
        } else {
          error.value = data.message || 'Ошибка добавления в избранное'
          return false
        }
      } else {
        wishlistItems.value.push(productId)
        saveGuestWishlist(wishlistItems.value)
        await debouncedLoadWishlistProducts()
        notifyStateChange()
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
      const authStore = useAuthStore()

      if (authStore.isAuthenticated) {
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
          notifyStateChange()
          return true
        } else {
          error.value = data.message || 'Ошибка удаления из избранного'
          return false
        }
      } else {
        wishlistItems.value = wishlistItems.value.filter(id => id !== productId)
        wishlistProducts.value = wishlistProducts.value.filter(p => p.id !== productId)
        saveGuestWishlist(wishlistItems.value)
        notifyStateChange()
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
      const authStore = useAuthStore()

      if (authStore.isAuthenticated) {
        const itemsToRemove = [...wishlistItems.value]

        for (const productId of itemsToRemove) {
          const success = await removeFromWishlist(productId)
          if (!success) {
            console.error('Failed to remove product:', productId)
          }
        }

        wishlistItems.value = []
        wishlistProducts.value = []
      } else {
        wishlistItems.value = []
        wishlistProducts.value = []
        saveGuestWishlist([])
      }

      notifyStateChange()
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
    const authStore = useAuthStore()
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
        localStorage.removeItem(WISHLIST_STORAGE_KEY)
        await loadUserWishlist()
        notifyStateChange()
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
    if (!isInitialized.value) {
      const authStore = useAuthStore()
      if (!authStore.isAuthenticated) {
        const loadedItems = loadGuestWishlist()
        wishlistItems.value = [...new Set([...wishlistItems.value, ...loadedItems])]
        isInitialized.value = true
      }
    }
    return wishlistItems.value.includes(productId)
  }

  // Уведомление об изменении состояния для других компонентов
  const notifyStateChange = () => {
    if (typeof window !== 'undefined') {
      window.dispatchEvent(new CustomEvent('wishlist:state-updated', {
        detail: {
          wishlistItems: wishlistItems.value,
          wishlistProducts: wishlistProducts.value,
          count: wishlistCount.value
        }
      }))
    }
  }

  // Слушатель изменений localStorage для синхронизации между вкладками
  const handleStorageChange = (event: StorageEvent) => {
    if (event.key === STORAGE_EVENT_KEY && event.newValue) {
      try {
        const data = JSON.parse(event.newValue)
        if (data.action === 'update' && Array.isArray(data.items)) {
          wishlistItems.value = data.items
          debouncedLoadWishlistProducts()
        }
      } catch (error) {
        console.error('Ошибка обработки события storage:', error)
      }
    }
  }

  // Инициализация слушателя storage событий
  if (typeof window !== 'undefined') {
    window.addEventListener('storage', handleStorageChange)
  }

  return {
    // State
    wishlistItems: computed(() => wishlistItems.value),
    wishlistProducts: computed(() => wishlistProducts.value),
    wishlistCount,
    hasItems,
    isLoading: computed(() => isLoading.value),
    error: computed(() => error.value),
    isInitialized: computed(() => isInitialized.value),

    // Actions
    initWishlist,
    addToWishlist,
    removeFromWishlist,
    toggleWishlist,
    clearWishlist,
    isInWishlist,
    mergeGuestWishlist,
    loadWishlistProducts
  }
})