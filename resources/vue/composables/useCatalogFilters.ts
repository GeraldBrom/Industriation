import { ref, computed, watch, onUnmounted, nextTick } from 'vue'
import type { CatalogFilter, ActiveFilters } from '../domain/entities/CatalogFilter'
import { CatalogFilterApplicationService } from '../application/services/CatalogFilterApplicationService'
import { ApiCatalogFilter } from '../infrastructure/api/ApiCatalogFilter'

/**
 * Оптимизированный composable для работы с фильтрами каталога
 * Включает мемоизацию, реактивные подписки и автоматическую очистку
 */
export function useCatalogFilters(categorySlug?: string) {
  // Инициализируем сервисы с ленивой загрузкой
  const apiRepository = new ApiCatalogFilter()
  const filterService = new CatalogFilterApplicationService(apiRepository)

  // Кэш для мемоизации вычислений
  const computationCache = new Map<string, any>()

  // Реактивные свойства
  const filters = computed(() => filterService.filters.value)
  const activeFilters = computed(() => filterService.activeFilters)
  const loading = computed(() => filterService.loading.value)
  const error = computed(() => filterService.error.value)

  // UI состояние с оптимизированным управлением
  const uiState = ref({
    activeDropdown: null as string | null,
    activeAttributeFilter: null as string | number | null,
    isInitialized: false,
    lastUpdateTimestamp: Date.now()
  })

  // Мемоизированные вычисляемые свойства
  const memoizedComputeds = {
    totalActiveFilters: computed(() => {
      const cacheKey = `totalActive-${uiState.value.lastUpdateTimestamp}`
      if (computationCache.has(cacheKey)) {
        return computationCache.get(cacheKey)
      }

      const result = filterService.getTotalActiveFiltersCount()
      computationCache.set(cacheKey, result)
      return result
    }),

    hasActiveFilters: computed(() => memoizedComputeds.totalActiveFilters.value > 0),

    manufacturerFilters: computed(() => {
      const cacheKey = `manufacturers-${filters.value.length}`
      if (computationCache.has(cacheKey)) {
        return computationCache.get(cacheKey)
      }

      const result = filters.value.filter(f => f.type === 'manufacturer')
      computationCache.set(cacheKey, result)
      return result
    }),

    attributeGroupFilters: computed(() => {
      const cacheKey = `attributeGroups-${filters.value.length}`
      if (computationCache.has(cacheKey)) {
        return computationCache.get(cacheKey)
      }

      const result = filters.value.filter(f => f.type === 'attribute_group')
      computationCache.set(cacheKey, result)
      return result
    }),

    categoryFilters: computed(() => {
      const cacheKey = `categories-${filters.value.length}`
      if (computationCache.has(cacheKey)) {
        return computationCache.get(cacheKey)
      }

      const result = filters.value.filter(f => f.type === 'category')
      computationCache.set(cacheKey, result)
      return result
    })
  }

  // Оптимизированные методы с дополнительной валидацией
  const optimizedMethods = {
    loadFilters: async (slug?: string) => {
      const targetSlug = slug || categorySlug
      if (!targetSlug) {
        console.warn('Отсутствует categorySlug для загрузки фильтров')
        return
      }

      try {
        await filterService.loadFilters(targetSlug)
        uiState.value.isInitialized = true
      } catch (error) {
        console.error('Ошибка загрузки фильтров:', error)
        throw error
      }
    },

    setInitialFilters: (initialFilters: CatalogFilter[]) => {
      if (!Array.isArray(initialFilters)) {
        console.warn('initialFilters должен быть массивом')
        return
      }

      filterService.setInitialFilters(initialFilters)
      uiState.value.isInitialized = true
      invalidateCache()
    },

    addFilterValue: (filterType: string, value: string | number) => {
      if (!filterType || (value === null || value === undefined)) {
        console.warn('Недопустимые параметры для addFilterValue')
        return
      }

      filterService.addFilterValue(filterType, value)
      updateTimestamp()
    },

    removeFilterValue: (filterType: string, value: string | number) => {
      if (!filterType || (value === null || value === undefined)) {
        console.warn('Недопустимые параметры для removeFilterValue')
        return
      }

      filterService.removeFilterValue(filterType, value)
      updateTimestamp()
    },

    toggleFilterValue: (filterType: string, value: string | number) => {
      if (!filterType || (value === null || value === undefined)) {
        console.warn('Недопустимые параметры для toggleFilterValue')
        return
      }

      filterService.toggleFilterValue(filterType, value)
      updateTimestamp()
    },

    clearFilterType: (filterType: string) => {
      if (!filterType) {
        console.warn('Не указан тип фильтра для очистки')
        return
      }

      filterService.clearFilterType(filterType)
      updateTimestamp()
    },

    clearAllFilters: () => {
      filterService.clearAllFilters()
      uiState.value.activeDropdown = null
      uiState.value.activeAttributeFilter = null
      updateTimestamp()
      // Принудительно очищаем кэш, чтобы пересчитались все состояния
      invalidateCache()
      // Принудительно обновляем реактивные свойства фильтров
      nextTick(() => {
        updateTimestamp()
      })
    },

    applyFilters: async (slug?: string) => {
      const targetSlug = slug || categorySlug
      if (!targetSlug) {
        console.warn('Отсутствует categorySlug для применения фильтров')
        throw new Error('CategorySlug is required')
      }

      try {
        const result = await filterService.applyFilters(targetSlug)
        invalidateCache()
        return result
      } catch (error) {
        console.error('Ошибка применения фильтров:', error)
        throw error
      }
    }
  }

  // Проверки состояния с мемоизацией
  const stateMethods = {
    isFilterActive: (filter: CatalogFilter): boolean => {
      if (!filter) return false

      const cacheKey = `filterActive-${filter.slug}-${uiState.value.lastUpdateTimestamp}`
      if (computationCache.has(cacheKey)) {
        return computationCache.get(cacheKey)
      }

      const result = filterService.isFilterActive(filter)
      computationCache.set(cacheKey, result)
      return result
    },

    isAttributeValueSelected: (attributeId: string | number, valueId: string | number): boolean => {
      if (!attributeId || valueId === null || valueId === undefined) return false
      return filterService.isAttributeValueSelected(attributeId, valueId)
    },

    isManufacturerSelected: (manufacturerId: string | number): boolean => {
      if (!manufacturerId) return false
      return filterService.isManufacturerSelected(manufacturerId)
    },

    getSelectedCountForAttributeGroup: (filter: CatalogFilter): number => {
      if (!filter || filter.type !== 'attribute_group') return 0

      const cacheKey = `selectedCount-${filter.slug}-${uiState.value.lastUpdateTimestamp}`
      if (computationCache.has(cacheKey)) {
        return computationCache.get(cacheKey)
      }

      const result = filterService.getSelectedCountForAttributeGroup(filter)
      computationCache.set(cacheKey, result)
      return result
    }
  }

  // UI методы с оптимизацией
  const uiMethods = {
    toggleDropdown: (filterSlug: string) => {
      if (!filterSlug) return

      if (uiState.value.activeDropdown === filterSlug) {
        uiState.value.activeDropdown = null
      } else {
        uiState.value.activeDropdown = filterSlug
      }
    },

    closeAllDropdowns: () => {
      uiState.value.activeDropdown = null
    },

    setActiveAttributeFilter: (filterId: string | number) => {
      uiState.value.activeAttributeFilter = filterId
    },

    isDropdownActive: (filterSlug: string): boolean => {
      return uiState.value.activeDropdown === filterSlug
    },

    isAttributeFilterActive: (filterId: string | number): boolean => {
      return uiState.value.activeAttributeFilter === filterId
    }
  }

  // Utility методы
  const utilityMethods = {
    serializeFilters: (): string => {
      try {
        return filterService.serializeActiveFilters()
      } catch (error) {
        console.error('Ошибка сериализации фильтров:', error)
        return '{}'
      }
    },

    deserializeFilters: (filtersJson: string) => {
      if (!filtersJson || typeof filtersJson !== 'string') {
        console.warn('Недопустимые данные для десериализации')
        return
      }

      try {
        filterService.deserializeActiveFilters(filtersJson)
        updateTimestamp()
      } catch (error) {
        console.error('Ошибка десериализации фильтров:', error)
      }
    },

    getCountWord: (count: number): string => {
      if (count === 1) return 'товар'
      if (count >= 2 && count <= 4) return 'товара'
      return 'товаров'
    },

    formatFilterCount: (count: number): string => {
      return `${count} ${utilityMethods.getCountWord(count)}`
    },

    getPerformanceMetrics: () => ({
      cacheSize: computationCache.size,
      isInitialized: uiState.value.isInitialized,
      lastUpdate: uiState.value.lastUpdateTimestamp,
      filtersCount: filters.value.length,
      activeFiltersCount: memoizedComputeds.totalActiveFilters.value
    })
  }

  // Вспомогательные функции
  function updateTimestamp(): void {
    uiState.value.lastUpdateTimestamp = Date.now()
  }

  function invalidateCache(): void {
    computationCache.clear()
    updateTimestamp()
  }

  // Watchers для автоматической очистки кэша
  watch(
    () => activeFilters.value,
    () => {
      // Очищаем кэш при изменении активных фильтров
      invalidateCache()
    },
    { deep: true }
  )

  // Очистка при размонтировании
  onUnmounted(() => {
    computationCache.clear()
  })

  // Автоматическая очистка старого кэша каждые 5 минут
  const cacheCleanupInterval = setInterval(() => {
    const now = Date.now()
    const maxAge = 5 * 60 * 1000 // 5 минут

    for (const [key, value] of computationCache.entries()) {
      if (now - uiState.value.lastUpdateTimestamp > maxAge) {
        computationCache.delete(key)
      }
    }
  }, 60000) // Проверяем каждую минуту

  onUnmounted(() => {
    clearInterval(cacheCleanupInterval)
  })

  // Возвращаем все свойства и методы
  return {
    // Состояние
    filters,
    activeFilters,
    loading,
    error,
    uiState: computed(() => uiState.value),

    // Мемоизированные вычисляемые свойства
    ...memoizedComputeds,

    // Основные методы
    ...optimizedMethods,

    // Проверки состояния
    ...stateMethods,

    // UI методы
    ...uiMethods,

    // Utility методы
    ...utilityMethods
  }
}