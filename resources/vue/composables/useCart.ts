import { ref, computed, reactive } from 'vue'
import type { Cart, CartItem, Product } from '../types/ecommerce'

// Глобальное состояние корзины
const cartState = reactive<Cart>({
  items: [],
  total: 0,
  items_count: 0,
  currency: 'RUB'
})

export function useCart() {
  const loading = ref(false)
  const error = ref<string | null>(null)

  // Вычисляемые значения
  const isEmpty = computed(() => cartState.items.length === 0)
  const totalItems = computed(() => 
    cartState.items.reduce((sum, item) => sum + item.quantity, 0)
  )
  const totalPrice = computed(() => 
    cartState.items.reduce((sum, item) => sum + item.total, 0)
  )

  // Методы для работы с корзиной
  const addToCart = async (product: Product, quantity: number = 1) => {
    try {
      loading.value = true
      error.value = null

      const existingItem = cartState.items.find(item => item.product.id === product.id)
      
      if (existingItem) {
        existingItem.quantity += quantity
        existingItem.total = existingItem.quantity * existingItem.price
      } else {
        const newItem: CartItem = {
          id: `cart_item_${product.id}_${Date.now()}`,
          product,
          quantity,
          price: product.sale_price || product.price,
          total: (product.sale_price || product.price) * quantity
        }
        cartState.items.push(newItem)
      }

      updateCartTotals()
      await syncWithServer()
      
    } catch (err) {
      error.value = 'Ошибка добавления товара в корзину'
      console.error('Cart error:', err)
    } finally {
      loading.value = false
    }
  }

  const removeFromCart = async (itemId: string) => {
    try {
      loading.value = true
      error.value = null

      const index = cartState.items.findIndex(item => item.id === itemId)
      if (index !== -1) {
        cartState.items.splice(index, 1)
        updateCartTotals()
        await syncWithServer()
      }
    } catch (err) {
      error.value = 'Ошибка удаления товара из корзины'
      console.error('Cart error:', err)
    } finally {
      loading.value = false
    }
  }

  const updateQuantity = async (itemId: string, quantity: number) => {
    try {
      loading.value = true
      error.value = null

      const item = cartState.items.find(item => item.id === itemId)
      if (item) {
        if (quantity <= 0) {
          await removeFromCart(itemId)
        } else {
          item.quantity = quantity
          item.total = item.price * quantity
          updateCartTotals()
          await syncWithServer()
        }
      }
    } catch (err) {
      error.value = 'Ошибка обновления количества'
      console.error('Cart error:', err)
    } finally {
      loading.value = false
    }
  }

  const clearCart = async () => {
    try {
      loading.value = true
      error.value = null

      cartState.items = []
      updateCartTotals()
      await syncWithServer()
    } catch (err) {
      error.value = 'Ошибка очистки корзины'
      console.error('Cart error:', err)
    } finally {
      loading.value = false
    }
  }

  // Утилитарные методы
  const updateCartTotals = () => {
    cartState.items_count = totalItems.value
    cartState.total = totalPrice.value
  }

  const syncWithServer = async () => {
    // Отправка данных корзины на сервер
    try {
      const response = await fetch('/api/cart/sync', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        },
        body: JSON.stringify({
          items: cartState.items.map(item => ({
            product_id: item.product.id,
            quantity: item.quantity
          }))
        })
      })

      if (!response.ok) {
        throw new Error('Ошибка синхронизации с сервером')
      }
    } catch (err) {
      console.warn('Не удалось синхронизировать корзину с сервером:', err)
    }

  }

  const loadCartFromServer = async () => {
    try {
      loading.value = true
      error.value = null

      const response = await fetch('/api/cart')
      if (response.ok) {
        const cartData = await response.json()
        cartState.items = cartData.items || []
        updateCartTotals()
      }
    } catch (err) {
      error.value = 'Ошибка загрузки корзины'
      console.error('Cart loading error:', err)
    } finally {
      loading.value = false
    }
  }

  // Инициализация при первом использовании
  if (typeof window !== 'undefined') {
    loadCartFromServer()
  }

  return {
    // Состояние
    cart: cartState,
    loading,
    error,
    
    // Вычисляемые значения
    isEmpty,
    totalItems,
    totalPrice,
    
    // Методы
    addToCart,
    removeFromCart,
    updateQuantity,
    clearCart,
    loadCartFromServer,
    syncWithServer
  }
}

