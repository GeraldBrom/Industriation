import { computed } from 'vue'
import { cartServiceSingleton } from '../infrastructure/services/CartServiceSingleton.ts'
import { globalCartState } from '../stores/globalCartState.ts'
import type { Cart } from '../domain/entities/Cart.ts'
import type { CartItem } from '../domain/entities/CartItem.ts'

// Используем синглтон для обеспечения единого состояния
const manageCartUseCase = cartServiceSingleton.manageCartUseCase

export function useCartManagement() {
  // Используем глобальное состояние вместо локального

  /**
   * Загружает корзину
   */
  const loadCart = async (): Promise<void> => {
    try {
      globalCartState.setLoading(true)
      globalCartState.resetError()

      const result = await manageCartUseCase.loadCart()
      
      if (result.success) {
        globalCartState.setCart(result.cart || null)
      } else {
        globalCartState.setError(result.error || 'Не удалось загрузить корзину')
      }
    } catch (err) {
      globalCartState.setError(err instanceof Error ? err.message : 'Неизвестная ошибка')
    } finally {
      globalCartState.setLoading(false)
    }
  }

  /**
   * Добавляет товар в корзину
   */
  const addToCart = async (productId: number, quantity: number = 1): Promise<boolean> => {
    try {
      globalCartState.setLoading(true)
      globalCartState.resetError()

      const result = await manageCartUseCase.addToCart(productId, quantity)
      
      if (result.success && result.cart) {
        globalCartState.setCart(result.cart)
        return true
      } else {
        globalCartState.setError(result.error || 'Не удалось добавить товар в корзину')
        return false
      }
    } catch (err) {
      globalCartState.setError(err instanceof Error ? err.message : 'Неизвестная ошибка')
      return false
    } finally {
      globalCartState.setLoading(false)
    }
  }

  /**
   * Обновляет количество товара
   */
  const updateQuantity = async (productId: number, quantity: number): Promise<boolean> => {
    try {
      globalCartState.setLoading(true)
      globalCartState.resetError()

      const result = await manageCartUseCase.updateQuantity(productId, quantity)
      
      if (result.success && result.cart) {
        globalCartState.setCart(result.cart)
        return true
      } else {
        globalCartState.setError(result.error || 'Не удалось обновить количество')
        return false
      }
    } catch (err) {
      globalCartState.setError(err instanceof Error ? err.message : 'Неизвестная ошибка')
      return false
    } finally {
      globalCartState.setLoading(false)
    }
  }

  /**
   * Удаляет товар из корзины
   */
  const removeFromCart = async (productId: number): Promise<boolean> => {
    try {
      globalCartState.setLoading(true)
      globalCartState.resetError()

      const result = await manageCartUseCase.removeFromCart(productId)
      
      if (result.success && result.cart) {
        globalCartState.setCart(result.cart)
        return true
      } else {
        globalCartState.setError(result.error || 'Не удалось удалить товар')
        return false
      }
    } catch (err) {
      globalCartState.setError(err instanceof Error ? err.message : 'Неизвестная ошибка')
      return false
    } finally {
      globalCartState.setLoading(false)
    }
  }

  /**
   * Очищает корзину
   */
  const clearCart = async (): Promise<boolean> => {
    try {
      globalCartState.setLoading(true)
      globalCartState.resetError()

      const result = await manageCartUseCase.clearCart()
      
      if (result.success && result.cart) {
        globalCartState.setCart(result.cart)
        return true
      } else {
        globalCartState.setError(result.error || 'Не удалось очистить корзину')
        return false
      }
    } catch (err) {
      globalCartState.setError(err instanceof Error ? err.message : 'Неизвестная ошибка')
      return false
    } finally {
      globalCartState.setLoading(false)
    }
  }

  /**
   * Получает количество товара в корзине
   */
  const getItemQuantity = (productId: number): number => {
    if (!globalCartState.cart.value) return 0
    return globalCartState.cart.value.getItemQuantity(productId)
  }

  /**
   * Проверяет, есть ли товар в корзине
   */
  const hasItem = (productId: number): boolean => {
    if (!globalCartState.cart.value) return false
    return globalCartState.cart.value.hasItem(productId)
  }

  return {
    // State (используем глобальное состояние)
    cart: globalCartState.cart,
    cartItems: globalCartState.cartItems,
    isLoading: globalCartState.isLoading,
    error: globalCartState.error,
    isEmpty: globalCartState.isEmpty,
    itemsCount: globalCartState.itemsCount,
    totalAmount: globalCartState.totalAmount,

    // Actions
    loadCart,
    addToCart,
    updateQuantity,
    removeFromCart,
    clearCart,
    resetError: globalCartState.resetError,
    
    // Helpers
    getItemQuantity,
    hasItem
  }
}
