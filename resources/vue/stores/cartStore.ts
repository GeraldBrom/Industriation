import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export interface CartItem {
  id?: number
  product_id: number
  quantity: number
  unit_price: number
  total_price: number
  currency: string
  product?: {
    id: number
    name: string
    sku: string
    main_image?: string
    price: number
  }
}

export interface Cart {
  id?: number
  user_id?: number
  session_id?: string
  total_amount: number
  currency: string
  items_count: number
  expires_at?: string
  items: CartItem[]
}

export const useCartStore = defineStore('cart', () => {
  const cart = ref<Cart | null>(null)
  const isLoading = ref(false)
  const error = ref<string | null>(null)

  const isEmpty = computed(() => !cart.value || cart.value.items.length === 0)
  const itemsCount = computed(() => cart.value?.items_count || 0)
  const totalAmount = computed(() => cart.value?.total_amount || 0)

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
  const fetchCart = async (): Promise<void> => {
    try {
      setLoading(true)
      resetError()

      const response = await fetch('/api/cart/', {
        method: 'GET',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        credentials: 'include',
      })

      if (!response.ok) {
        throw new Error('Не удалось загрузить корзину')
      }

      const data = await response.json()
      if (data.success && data.data) {
        setCart(data.data)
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

      const response = await fetch('/api/cart/items', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        credentials: 'include',
        body: JSON.stringify({
          product_id: productId,
          quantity: quantity
        })
      })

      if (!response.ok) {
        const errorData = await response.json()
        throw new Error(errorData.message || 'Не удалось добавить товар в корзину')
      }

      const data = await response.json()
      if (data.success && data.data) {
        setCart(data.data)
        return true
      }

      throw new Error('Неверный ответ сервера')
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

      const response = await fetch(`/api/cart/items/${productId}`, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        credentials: 'include',
        body: JSON.stringify({
          quantity: quantity
        })
      })

      if (!response.ok) {
        const errorData = await response.json()
        throw new Error(errorData.message || 'Не удалось обновить количество')
      }

      const data = await response.json()
      if (data.success && data.data) {
        setCart(data.data)
        return true
      }

      throw new Error('Неверный ответ сервера')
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

      const response = await fetch(`/api/cart/items/${productId}`, {
        method: 'DELETE',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        credentials: 'include',
      })

      if (!response.ok) {
        const errorData = await response.json()
        throw new Error(errorData.message || 'Не удалось удалить товар из корзины')
      }

      const data = await response.json()
      if (data.success && data.data) {
        setCart(data.data)
        return true
      }

      throw new Error('Неверный ответ сервера')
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

      const response = await fetch('/api/cart/clear', {
        method: 'DELETE',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        credentials: 'include',
      })

      if (!response.ok) {
        const errorData = await response.json()
        throw new Error(errorData.message || 'Не удалось очистить корзину')
      }

      const data = await response.json()
      if (data.success && data.data) {
        setCart(data.data)
        return true
      }

      throw new Error('Неверный ответ сервера')
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Неизвестная ошибка')
      return false
    } finally {
      setLoading(false)
    }
  }

  const mergeCart = async (): Promise<boolean> => {
    try {
      setLoading(true)
      resetError()

      const response = await fetch('/api/cart/merge', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        credentials: 'include',
      })

      if (!response.ok) {
        const errorData = await response.json()
        throw new Error(errorData.message || 'Не удалось объединить корзины')
      }

      const data = await response.json()
      if (data.success && data.data) {
        setCart(data.data)
        return true
      }

      return true // Успешно, даже если корзина пуста
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Неизвестная ошибка')
      return false
    } finally {
      setLoading(false)
    }
  }

  const getItemQuantity = (productId: number): number => {
    if (!cart.value) return 0
    const item = cart.value.items.find(item => item.product_id === productId)
    return item ? item.quantity : 0
  }

  const hasItem = (productId: number): boolean => {
    return getItemQuantity(productId) > 0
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
    mergeCart,
    resetError,
    
    // Helpers
    getItemQuantity,
    hasItem,
  }
})