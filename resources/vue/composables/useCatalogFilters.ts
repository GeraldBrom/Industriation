import { ref, computed } from 'vue'
import type { CatalogFilter, ActiveFilters } from '../domain/entities/CatalogFilter'
import { CatalogFilterApplicationService } from '../application/services/CatalogFilterApplicationService'
import { ApiCatalogFilter } from '../infrastructure/api/ApiCatalogFilter'

/**
 * Composable для работы с фильтрами каталога
 */
export function useCatalogFilters(categorySlug?: string) {
  // Инициализируем сервисы
  const apiRepository = new ApiCatalogFilter()
  const filterService = new CatalogFilterApplicationService(apiRepository)

  // Реактивные свойства из сервиса
  const filters = computed(() => filterService.filters.value)
  const activeFilters = computed(() => filterService.activeFilters)
  const loading = computed(() => filterService.loading.value)
  const error = computed(() => filterService.error.value)

  // Дополнительное состояние для UI
  const activeDropdown = ref<string | null>(null)
  const activeAttributeFilter = ref<string | number | null>(null)

  // Вычисляемые свойства
  const totalActiveFilters = computed(() => filterService.getTotalActiveFiltersCount())
  
  const hasActiveFilters = computed(() => totalActiveFilters.value > 0)

  const manufacturerFilters = computed(() => 
    filters.value.filter(f => f.type === 'manufacturer')
  )

  const attributeGroupFilters = computed(() => 
    filters.value.filter(f => f.type === 'attribute_group')
  )

  const categoryFilters = computed(() => 
    filters.value.filter(f => f.type === 'category')
  )

  // Методы
  const loadFilters = async (slug?: string) => {
    await filterService.loadFilters(slug || categorySlug)
  }

  const setInitialFilters = (initialFilters: CatalogFilter[]) => {
    filterService.setInitialFilters(initialFilters)
  }

  const addFilterValue = (filterType: string, value: string | number) => {
    filterService.addFilterValue(filterType, value)
  }

  const removeFilterValue = (filterType: string, value: string | number) => {
    filterService.removeFilterValue(filterType, value)
  }

  const toggleFilterValue = (filterType: string, value: string | number) => {
    filterService.toggleFilterValue(filterType, value)
  }

  const clearFilterType = (filterType: string) => {
    filterService.clearFilterType(filterType)
  }

  const clearAllFilters = () => {
    filterService.clearAllFilters()
    activeDropdown.value = null
    activeAttributeFilter.value = null
  }

  const applyFilters = async (slug?: string) => {
    return await filterService.applyFilters(slug || categorySlug)
  }

  const isFilterActive = (filter: CatalogFilter): boolean => {
    return filterService.isFilterActive(filter)
  }

  const isAttributeValueSelected = (attributeId: string | number, valueId: string | number): boolean => {
    return filterService.isAttributeValueSelected(attributeId, valueId)
  }

  const isManufacturerSelected = (manufacturerId: string | number): boolean => {
    return filterService.isManufacturerSelected(manufacturerId)
  }

  const getSelectedCountForAttributeGroup = (filter: CatalogFilter): number => {
    return filterService.getSelectedCountForAttributeGroup(filter)
  }

  // UI состояние методы
  const toggleDropdown = (filterSlug: string) => {
    if (activeDropdown.value === filterSlug) {
      activeDropdown.value = null
    } else {
      activeDropdown.value = filterSlug
    }
  }

  const closeAllDropdowns = () => {
    activeDropdown.value = null
  }

  const setActiveAttributeFilter = (filterId: string | number) => {
    activeAttributeFilter.value = filterId
  }

  const isDropdownActive = (filterSlug: string): boolean => {
    return activeDropdown.value === filterSlug
  }

  const isAttributeFilterActive = (filterId: string | number): boolean => {
    return activeAttributeFilter.value === filterId
  }

  // Сериализация/десериализация
  const serializeFilters = (): string => {
    return filterService.serializeActiveFilters()
  }

  const deserializeFilters = (filtersJson: string) => {
    filterService.deserializeActiveFilters(filtersJson)
  }

  // Utility функции
  const getCountWord = (count: number): string => {
    if (count === 1) return 'товар'
    if (count >= 2 && count <= 4) return 'товара'
    return 'товаров'
  }

  const formatFilterCount = (count: number): string => {
    return `${count} ${getCountWord(count)}`
  }

  // Возвращаем все необходимые свойства и методы
  return {
    // Состояние
    filters,
    activeFilters,
    loading,
    error,
    totalActiveFilters,
    hasActiveFilters,
    
    // Фильтрованные списки
    manufacturerFilters,
    attributeGroupFilters,
    categoryFilters,
    
    // UI состояние
    activeDropdown,
    activeAttributeFilter,
    
    // Основные методы
    loadFilters,
    setInitialFilters,
    addFilterValue,
    removeFilterValue,
    toggleFilterValue,
    clearFilterType,
    clearAllFilters,
    applyFilters,
    
    // Проверки состояния
    isFilterActive,
    isAttributeValueSelected,
    isManufacturerSelected,
    getSelectedCountForAttributeGroup,
    
    // UI методы
    toggleDropdown,
    closeAllDropdowns,
    setActiveAttributeFilter,
    isDropdownActive,
    isAttributeFilterActive,
    
    // Сериализация
    serializeFilters,
    deserializeFilters,
    
    // Utility
    getCountWord,
    formatFilterCount
  }
}
