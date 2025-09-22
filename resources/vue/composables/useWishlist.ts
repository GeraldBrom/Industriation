import { storeToRefs } from 'pinia'
import { useWishlistStore } from '../stores/wishlistStore'

// Wrapper для использования store через composable с правильной реактивностью
export function useWishlist() {
  const store = useWishlistStore()
  const {
    wishlistItems,
    wishlistProducts,
    wishlistCount,
    hasItems,
    isLoading,
    error,
    isInitialized
  } = storeToRefs(store)

  return {
    // Состояние (реактивные ссылки)
    wishlistItems,
    wishlistProducts,
    wishlistCount,
    hasItems,
    isLoading,
    error,
    isInitialized,

    // Методы
    initWishlist: store.initWishlist,
    addToWishlist: store.addToWishlist,
    removeFromWishlist: store.removeFromWishlist,
    toggleWishlist: store.toggleWishlist,
    clearWishlist: store.clearWishlist,
    isInWishlist: store.isInWishlist,
    mergeGuestWishlist: store.mergeGuestWishlist,
    loadWishlistProducts: store.loadWishlistProducts
  }
}
