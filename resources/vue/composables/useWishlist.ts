import { useWishlistStore } from '../stores/wishlistStore'

// Простой wrapper для использования store через composable
export function useWishlist() {
  const store = useWishlistStore()

  return {
    // Состояние
    wishlistItems: store.wishlistItems,
    wishlistProducts: store.wishlistProducts,
    wishlistCount: store.wishlistCount,
    hasItems: store.hasItems,
    isLoading: store.isLoading,
    error: store.error,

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
