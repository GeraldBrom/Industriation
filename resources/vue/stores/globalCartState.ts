import { ref, computed } from 'vue'
import type { Cart } from '../domain/entities/Cart.ts'

/**
 * Глобальное реактивное состояние корзины
 * Используется всеми composables для синхронизации состояния
 */
export const globalCartState = {
  // Реактивное состояние
  cart: ref<Cart | null>(null),
  isLoading: ref(false),
  error: ref<string | null>(null),

  // Computed properties
  cartItems: computed(() => {
    if (!globalCartState.cart.value) return []
    return globalCartState.cart.value.items
  }),

  isEmpty: computed(() => !globalCartState.cart.value || globalCartState.cart.value.isEmpty()),
  itemsCount: computed(() => globalCartState.cart.value?.itemsCount || 0),
  totalAmount: computed(() => globalCartState.cart.value?.totalAmount || 0),

  // Методы для обновления состояния
  setCart: (cart: Cart | null) => {
    globalCartState.cart.value = cart
  },

  setLoading: (loading: boolean) => {
    globalCartState.isLoading.value = loading
  },

  setError: (error: string | null) => {
    globalCartState.error.value = error
  },

  resetError: () => {
    globalCartState.error.value = null
  }
}
