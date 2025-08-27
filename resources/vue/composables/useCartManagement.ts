import { computed } from 'vue'
import { cartServiceSingleton } from '../infrastructure/services/CartServiceSingleton.ts'
import { globalCartState } from '../stores/globalCartState.ts'
import { useCartStore } from '../stores/cartStore'
import type { Cart } from '../domain/entities/Cart.ts'
import type { CartItem } from '../domain/entities/CartItem.ts'

// Используем синглтон для обеспечения единого состояния
const manageCartUseCase = cartServiceSingleton.manageCartUseCase

export function useCartManagement() {
  // Получаем доступ к cartStore для синхронизации
  const cartStore = useCartStore()

  /**
   * Загружает корзину
   */
  const loadCart = async (): Promise<void> => {
    // Используем cartStore напрямую для загрузки
    await cartStore.fetchCart()
  }

  /**
   * Добавляет товар в корзину
   */
  const addToCart = async (productId: number, quantity: number = 1): Promise<boolean> => {
    return await cartStore.addToCart(productId, quantity)
  }

  /**
   * Обновляет количество товара
   */
  const updateQuantity = async (productId: number, quantity: number): Promise<boolean> => {
    return await cartStore.updateQuantity(productId, quantity)
  }

  /**
   * Удаляет товар из корзины
   */
  const removeFromCart = async (productId: number): Promise<boolean> => {
    return await cartStore.removeFromCart(productId)
  }

  /**
   * Очищает корзину
   */
  const clearCart = async (): Promise<boolean> => {
    return await cartStore.clearCart()
  }

  /**
   * Получает количество товара в корзине
   */
  const getItemQuantity = (productId: number): number => {
    return cartStore.getItemQuantity(productId)
  }

  /**
   * Проверяет, есть ли товар в корзине
   */
  const hasItem = (productId: number): boolean => {
    return cartStore.hasItem(productId)
  }

  return {
    // State (используем cartStore через computed)
    cart: computed(() => cartStore.cart),
    cartItems: computed(() => cartStore.cart?.items || []),
    isLoading: computed(() => cartStore.isLoading),
    error: computed(() => cartStore.error),
    isEmpty: computed(() => cartStore.isEmpty),
    itemsCount: computed(() => cartStore.itemsCount),
    totalAmount: computed(() => cartStore.totalAmount),

    // Actions
    loadCart,
    addToCart,
    updateQuantity,
    removeFromCart,
    clearCart,
    resetError: cartStore.resetError,
    
    // Helpers
    getItemQuantity,
    hasItem
  }
}
