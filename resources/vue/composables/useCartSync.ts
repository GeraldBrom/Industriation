import { watch } from 'vue'
import { useCartStore } from '../stores/cartStore'
import { globalCartState } from '../stores/globalCartState'

/**
 * Композабл для синхронизации между useCartStore и globalCartState
 * Обеспечивает единое состояние корзины во всем приложении
 */
export function useCartSync() {
  const cartStore = useCartStore()

  // Синхронизируем состояние из cartStore в globalCartState
  const syncToGlobalState = () => {
    if (cartStore.cart) {
      globalCartState.setCart(cartStore.cart)
    }
    globalCartState.setLoading(cartStore.isLoading)
    if (cartStore.error) {
      globalCartState.setError(cartStore.error)
    }
  }

  // Отслеживаем изменения в cartStore и синхронизируем с globalCartState
  watch(() => cartStore.cart, () => {
    syncToGlobalState()
  }, { immediate: true })

  watch(() => cartStore.isLoading, () => {
    globalCartState.setLoading(cartStore.isLoading)
  })

  watch(() => cartStore.error, () => {
    if (cartStore.error) {
      globalCartState.setError(cartStore.error)
    }
  })

  // Инициальная синхронизация
  syncToGlobalState()

  return {
    cartStore,
    globalCartState
  }
}