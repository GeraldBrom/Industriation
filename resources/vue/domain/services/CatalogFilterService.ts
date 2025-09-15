import type { 
  CatalogFilter, 
  ActiveFilters, 
  AttributeFilter, 
  AttributeValue, 
  FilterOption 
} from '../entities/CatalogFilter'

/**
 * Доменный сервис для работы с фильтрами каталога
 */
export class CatalogFilterService {
  /**
   * Добавляет значение к активным фильтрам
   */
  addFilterValue(
    activeFilters: ActiveFilters, 
    filterType: string, 
    value: string | number
  ): ActiveFilters {
    const updated = { ...activeFilters }
    
    // Нормализуем имя типа фильтра (убираем [] в конце)
    const normalizedFilterType = filterType.replace(/\[\]$/, '')
    
    if (normalizedFilterType === 'manufacturers') {
      updated.manufacturers = updated.manufacturers || []
      if (!updated.manufacturers.includes(value)) {
        updated.manufacturers.push(value)
      }
    } else if (normalizedFilterType === 'categories') {
      updated.categories = updated.categories || []
      if (!updated.categories.includes(value)) {
        updated.categories.push(value)
      }
    } else if (filterType.startsWith('attributes[')) {
      // Извлекаем ID атрибута из строки типа "attributes[123][]"
      const attributeId = this.extractAttributeId(filterType)
      if (attributeId) {
        updated.attributes = updated.attributes || {}
        updated.attributes[attributeId] = updated.attributes[attributeId] || []
        if (!updated.attributes[attributeId].includes(value)) {
          updated.attributes[attributeId].push(value)
        }
      }
    } else if (normalizedFilterType === 'sort') {
      updated.sort = String(value)
    }
    
    return updated
  }

  /**
   * Удаляет значение из активных фильтров
   */
  removeFilterValue(
    activeFilters: ActiveFilters, 
    filterType: string, 
    value: string | number
  ): ActiveFilters {
    const updated = { ...activeFilters }
    
    // Нормализуем имя типа фильтра (убираем [] в конце)
    const normalizedFilterType = filterType.replace(/\[\]$/, '')
    
    if (normalizedFilterType === 'manufacturers' && updated.manufacturers) {
      updated.manufacturers = updated.manufacturers.filter(v => v !== value)
      if (updated.manufacturers.length === 0) {
        delete updated.manufacturers
      }
    } else if (normalizedFilterType === 'categories' && updated.categories) {
      updated.categories = updated.categories.filter(v => v !== value)
      if (updated.categories.length === 0) {
        delete updated.categories
      }
    } else if (filterType.startsWith('attributes[')) {
      const attributeId = this.extractAttributeId(filterType)
      if (attributeId && updated.attributes?.[attributeId]) {
        updated.attributes[attributeId] = updated.attributes[attributeId].filter(v => v !== value)
        if (updated.attributes[attributeId].length === 0) {
          delete updated.attributes[attributeId]
        }
        if (Object.keys(updated.attributes).length === 0) {
          delete updated.attributes
        }
      }
    }
    
    return updated
  }

  /**
   * Очищает все фильтры определенного типа
   */
  clearFilterType(activeFilters: ActiveFilters, filterType: string): ActiveFilters {
    const updated = { ...activeFilters }
    
    if (filterType === 'manufacturers') {
      delete updated.manufacturers
    } else if (filterType === 'categories') {
      delete updated.categories
    } else if (filterType === 'attributes') {
      delete updated.attributes
    } else if (filterType === 'price') {
      delete updated.price
    } else if (filterType === 'sort') {
      delete updated.sort
    }
    
    return updated
  }

  /**
   * Очищает все фильтры
   */
  clearAllFilters(): ActiveFilters {
    return {}
  }

  /**
   * Подсчитывает количество выбранных значений для группы атрибутов
   */
  calculateSelectedCount(attributes: AttributeFilter[], activeFilters: ActiveFilters): number {
    let count = 0
    
    for (const attribute of attributes) {
      const activeValues = activeFilters.attributes?.[attribute.filter_id] || []
      count += activeValues.length
    }
    
    return count
  }

  /**
   * Проверяет активность фильтра
   */
  isFilterActive(filter: CatalogFilter, activeFilters: ActiveFilters): boolean {
    switch (filter.type) {
      case 'manufacturer':
        return !!(activeFilters.manufacturers && activeFilters.manufacturers.length > 0)
      case 'category':
        return !!(activeFilters.categories && activeFilters.categories.length > 0)
      case 'attribute_group':
        return this.calculateSelectedCount(filter.attributes || [], activeFilters) > 0
      case 'price':
        return !!(activeFilters.price && (activeFilters.price.min || activeFilters.price.max))
      case 'sort':
        return !!activeFilters.sort
      default:
        return false
    }
  }

  /**
   * Обновляет состояние фильтра на основе активных фильтров
   */
  updateFilterState(filter: CatalogFilter, activeFilters: ActiveFilters): CatalogFilter {
    const updated = { ...filter }
    
    updated.is_active = this.isFilterActive(filter, activeFilters)
    
    if (filter.type === 'manufacturer') {
      updated.active_count = activeFilters.manufacturers?.length || 0
    } else if (filter.type === 'attribute_group') {
      updated.selected_count = this.calculateSelectedCount(filter.attributes || [], activeFilters)
    }
    
    return updated
  }

  /**
   * Извлекает ID атрибута из строки типа "attributes[123]" или "attributes[123][]"
   */
  private extractAttributeId(filterType: string): string | null {
    const match = filterType.match(/attributes\[(\d+)\](?:\[\])?/)
    return match ? match[1] : null
  }

  /**
   * Проверяет, является ли значение атрибута выбранным
   */
  isAttributeValueSelected(
    attributeId: string | number,
    valueId: string | number,
    activeFilters: ActiveFilters
  ): boolean {
    const selectedValues = activeFilters.attributes?.[attributeId] || []
    return selectedValues.includes(valueId)
  }

  /**
   * Проверяет, является ли опция производителя выбранной
   */
  isManufacturerSelected(
    manufacturerId: string | number,
    activeFilters: ActiveFilters
  ): boolean {
    const selectedManufacturers = activeFilters.manufacturers || []
    return selectedManufacturers.includes(manufacturerId)
  }

  /**
   * Подсчитывает общее количество активных фильтров
   */
  getTotalActiveFiltersCount(activeFilters: ActiveFilters): number {
    let count = 0
    
    if (activeFilters.manufacturers) count += activeFilters.manufacturers.length
    if (activeFilters.categories) count += activeFilters.categories.length
    if (activeFilters.attributes) {
      Object.values(activeFilters.attributes).forEach(values => {
        count += values.length
      })
    }
    if (activeFilters.price && (activeFilters.price.min || activeFilters.price.max)) count += 1
    if (activeFilters.sort) count += 1
    
    return count
  }
}
