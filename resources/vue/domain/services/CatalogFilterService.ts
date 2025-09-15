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
   * Добавляет значение к активным фильтрам с дополнительной дедупликацией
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
      // Дополнительная проверка на дубликаты с преобразованием типов
      const normalizedValue = Number(value)
      if (!updated.manufacturers.some(v => Number(v) === normalizedValue)) {
        updated.manufacturers.push(normalizedValue)
        // Удаляем возможные дубли в строковом формате
        updated.manufacturers = this.deduplicateArray(updated.manufacturers)
      }
    } else if (normalizedFilterType === 'categories') {
      updated.categories = updated.categories || []
      const normalizedValue = Number(value)
      if (!updated.categories.some(v => Number(v) === normalizedValue)) {
        updated.categories.push(normalizedValue)
        updated.categories = this.deduplicateArray(updated.categories)
      }
    } else if (filterType.startsWith('attributes[')) {
      // Извлекаем ID атрибута из строки типа "attributes[123][]"
      const attributeId = this.extractAttributeId(filterType)
      if (attributeId) {
        updated.attributes = updated.attributes || {}
        updated.attributes[attributeId] = updated.attributes[attributeId] || []
        const normalizedValue = String(value)
        if (!updated.attributes[attributeId].some(v => String(v) === normalizedValue)) {
          updated.attributes[attributeId].push(normalizedValue)
          updated.attributes[attributeId] = this.deduplicateArray(updated.attributes[attributeId])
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
  
  /**
   * Удаляет дубликаты из массива
   */
  private deduplicateArray<T>(array: T[]): T[] {
    return [...new Set(array.map(item => {
      // Нормализуем числа для сравнения
      if (typeof item === 'string' && !isNaN(Number(item))) {
        return Number(item) as T
      }
      return item
    }))]
  }
  
  /**
   * Очищает и нормализует активные фильтры
   */
  cleanAndNormalizeFilters(activeFilters: ActiveFilters): ActiveFilters {
    const cleaned: ActiveFilters = {}
    
    // Производители
    if (activeFilters.manufacturers && Array.isArray(activeFilters.manufacturers) && activeFilters.manufacturers.length > 0) {
      cleaned.manufacturers = this.deduplicateArray(activeFilters.manufacturers.filter(id => 
        id !== null && id !== undefined && id !== '' && !isNaN(Number(id))
      ))
      if (cleaned.manufacturers.length === 0) {
        delete cleaned.manufacturers
      }
    }
    
    // Категории
    if (activeFilters.categories && Array.isArray(activeFilters.categories) && activeFilters.categories.length > 0) {
      cleaned.categories = this.deduplicateArray(activeFilters.categories.filter(id => 
        id !== null && id !== undefined && id !== '' && !isNaN(Number(id))
      ))
      if (cleaned.categories.length === 0) {
        delete cleaned.categories
      }
    }
    
    // Атрибуты
    if (activeFilters.attributes && typeof activeFilters.attributes === 'object') {
      const cleanedAttributes: { [key: string]: any[] } = {}
      Object.entries(activeFilters.attributes).forEach(([attributeId, values]) => {
        if (Array.isArray(values) && values.length > 0) {
          const cleanedValues = this.deduplicateArray(values.filter(val => 
            val !== null && val !== undefined && val !== ''
          ))
          if (cleanedValues.length > 0) {
            cleanedAttributes[attributeId] = cleanedValues
          }
        }
      })
      if (Object.keys(cleanedAttributes).length > 0) {
        cleaned.attributes = cleanedAttributes
      }
    }
    
    // Цена
    if (activeFilters.price && typeof activeFilters.price === 'object') {
      const priceFilter: any = {}
      if (activeFilters.price.min !== undefined && activeFilters.price.min !== null && !isNaN(Number(activeFilters.price.min))) {
        priceFilter.min = Number(activeFilters.price.min)
      }
      if (activeFilters.price.max !== undefined && activeFilters.price.max !== null && !isNaN(Number(activeFilters.price.max))) {
        priceFilter.max = Number(activeFilters.price.max)
      }
      if (Object.keys(priceFilter).length > 0) {
        cleaned.price = priceFilter
      }
    }
    
    // Сортировка
    if (activeFilters.sort && typeof activeFilters.sort === 'string' && activeFilters.sort.trim() !== '') {
      cleaned.sort = activeFilters.sort.trim()
    }
    
    return cleaned
  }
}
