import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { Cart } from '../domain/entities/Cart.ts'
import { CartApplicationService } from '../application/services/CartApplicationService.ts'
import { HybridCartRepository } from '../infrastructure/repositories/HybridCartRepository.ts'

// Создаем экземпляр гибридного сервиса
const cartRepository = new HybridCartRepository()
const cartService = new CartApplicationService(cartRepository)

export const useCartStore = defineStore('cart', () => {
  const cart = ref<Cart | null>(null)
  const isLoading = ref(false)
  const error = ref<string | null>(null)
  
  // Отслеживание времени последней синхронизации цен
  const lastPriceSyncTime = ref<number>(0)
  const PRICE_SYNC_INTERVAL = 5 * 60 * 1000 // 5 минут

  const isEmpty = computed(() => !cart.value || cart.value.isEmpty())
  const itemsCount = computed(() => cart.value?.itemsCount || 0)
  const totalAmount = computed(() => cart.value?.totalAmount || 0)

  const resetError = () => {
    error.value = null
  }

  const setLoading = (loading: boolean) => {
    isLoading.value = loading
  }

  const setCart = (newCart: Cart) => {
    cart.value = newCart
  }

  const setError = (errorMessage: string) => {
    error.value = errorMessage
  }

  // API calls
  const fetchCart = async (forcePriceSync: boolean = false): Promise<void> => {
    try {
      setLoading(true)
      resetError()

      const cartData = await cartService.getCurrentCart()
      if (cartData) {
        setCart(cartData)
        
        // Проверяем, нужна ли дополнительная синхронизация цен
        const now = Date.now()
        const timeSinceLastSync = now - lastPriceSyncTime.value
        
        if (forcePriceSync || timeSinceLastSync > PRICE_SYNC_INTERVAL) {
          // Дополнительная синхронизация цен, если прошло много времени
          const syncedCart = await cartService.forceSyncCartPrices()
          if (syncedCart) {
            setCart(syncedCart)
            lastPriceSyncTime.value = now
          }
        }
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Неизвестная ошибка')
    } finally {
      setLoading(false)
    }
  }

  const addToCart = async (productId: number, quantity: number = 1): Promise<boolean> => {
    try {
      setLoading(true)
      resetError()

      const updatedCart = await cartService.addToCart(productId, quantity)
      setCart(updatedCart)
      return true
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Неизвестная ошибка')
      return false
    } finally {
      setLoading(false)
    }
  }

  const updateQuantity = async (productId: number, quantity: number): Promise<boolean> => {
    try {
      setLoading(true)
      resetError()

      const updatedCart = await cartService.updateQuantity(productId, quantity)
      setCart(updatedCart)
      return true
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Неизвестная ошибка')
      return false
    } finally {
      setLoading(false)
    }
  }

  const removeFromCart = async (productId: number): Promise<boolean> => {
    try {
      setLoading(true)
      resetError()

      const updatedCart = await cartService.removeFromCart(productId)
      setCart(updatedCart)
      return true
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Неизвестная ошибка')
      return false
    } finally {
      setLoading(false)
    }
  }

  const clearCart = async (): Promise<boolean> => {
    try {
      setLoading(true)
      resetError()

      const updatedCart = await cartService.clearCart()
      setCart(updatedCart)
      return true
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Неизвестная ошибка')
      return false
    } finally {
      setLoading(false)
    }
  }

  // Очищает только локальное состояние корзины (без вызова API)
  const clearLocalCart = (): void => {
    cart.value = null
    // Также очищаем localStorage
    localStorage.removeItem('cart')
  }

  const mergeCart = async (): Promise<boolean> => {
    try {
      setLoading(true)
      resetError()

      const updatedCart = await cartService.mergeCart()
      setCart(updatedCart)
      return true
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Неизвестная ошибка')
      return false
    } finally {
      setLoading(false)
    }
  }

  const getItemQuantity = (productId: number): number => {
    if (!cart.value) return 0
    return cart.value.getItemQuantity(productId)
  }

  const hasItem = (productId: number): boolean => {
    if (!cart.value) return false
    return cart.value.hasItem(productId)
  }

  // Методы синхронизации
  const syncCartOnLogin = async (): Promise<boolean> => {
    try {
      setLoading(true)
      resetError()

      const syncedCart = await cartRepository.syncCartOnLogin()
      setCart(syncedCart)
      
      return true // Всегда возвращаем true, так как fallback всегда работает
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Ошибка синхронизации корзины')
      return false
    } finally {
      setLoading(false)
    }
  }

  const syncCartOnLogout = async (): Promise<boolean> => {
    try {
      setLoading(true)
      resetError()

      const localCart = await cartRepository.syncCartOnLogout()
      setCart(localCart)
      return true
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Ошибка при выходе')
      return false
    } finally {
      setLoading(false)
    }
  }

  const getCurrentMode = (): 'http' | 'localStorage' => {
    return cartRepository.getCurrentMode()
  }

  const getDebugInfo = () => {
    if ('getAuthDebugInfo' in cartRepository) {
      return (cartRepository as any).getAuthDebugInfo()
    }
    return null
  }

  return {
    // State
    cart: computed(() => cart.value),
    isLoading: computed(() => isLoading.value),
    error: computed(() => error.value),
    isEmpty,
    itemsCount,
    totalAmount,

    // Actions
    fetchCart,
    addToCart,
    updateQuantity,
    removeFromCart,
    clearCart,
    clearLocalCart,
    mergeCart,
    resetError,
    
    // Helpers
    getItemQuantity,
    hasItem,
    
    // Sync methods
    syncCartOnLogin,
    syncCartOnLogout,
    getCurrentMode,
    
    // Debug methods
    getDebugInfo,
    
    // Price sync state
    lastPriceSyncTime: computed(() => lastPriceSyncTime.value),
    
    // Price sync methods
    syncPrices: async (): Promise<boolean> => {
      try {
        setLoading(true)
        resetError()

        const updatedCart = await cartService.forceSyncCartPrices()
        if (updatedCart) {
          setCart(updatedCart)
          lastPriceSyncTime.value = Date.now()
        }
        return true
      } catch (err) {
        setError(err instanceof Error ? err.message : 'Ошибка синхронизации цен')
        return false
      } finally {
        setLoading(false)
      }
    },
    
    // Метод для проверки цен при возврате на вкладку
    checkPricesOnVisibilityChange: async (): Promise<void> => {
      if (document.visibilityState === 'visible' && cart.value) {
        const now = Date.now()
        const timeSinceLastSync = now - lastPriceSyncTime.value
        
        // Проверяем цены, если прошло больше 5 минут с последней синхронизации
        if (timeSinceLastSync > PRICE_SYNC_INTERVAL) {
          await fetchCart(true) // Принудительная синхронизация цен
        }
      }
    }
  }
})

// Глобальный обработчик для отслеживания переключения вкладок
if (typeof window !== 'undefined') {
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
      // Получаем активный store и проверяем цены
      const store = useCartStore()
      if (store.cart) {
        const now = Date.now()
        const timeSinceLastSync = now - store.lastPriceSyncTime
        
        // Проверяем цены, если прошло больше 5 минут с последней синхронизации
        if (timeSinceLastSync > 5 * 60 * 1000) { // 5 минут
          store.fetchCart(true) // Принудительная синхронизация цен
        }
      }
    }
  })
}