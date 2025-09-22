import { useCompareStore } from '../stores/compareStore'

// Простой wrapper для использования store через composable
export function useCompare() {
  const store = useCompareStore()

  return {
    // Состояние
    compareItems: store.compareItems,
    compareProducts: store.compareProducts,
    compareData: store.compareData,
    filteredCompareData: store.filteredCompareData,
    compareCount: store.compareCount,
    hasItems: store.hasItems,
    canCompare: store.canCompare,
    isLoading: store.isLoading,
    error: store.error,
    showOnlyDifferent: store.showOnlyDifferent,

    // Методы
    initCompare: store.initCompare,
    addToCompare: store.addToCompare,
    removeFromCompare: store.removeFromCompare,
    toggleCompare: store.toggleCompare,
    clearCompare: store.clearCompare,
    isInCompare: store.isInCompare,
    mergeGuestCompare: store.mergeGuestCompare,
    loadCompareProducts: store.loadCompareProducts,
    setShowOnlyDifferent: store.setShowOnlyDifferent
  }
}