import type {
  CatalogFilter,
  ActiveFilters,
  AttributeFilter,
  AttributeValue,
  FilterOption
} from '../entities/CatalogFilter'

/**
 * Оптимизированный доменный сервис для работы с фильтрами каталога
 * Включает кэширование, валидацию и производительные алгоритмы
 */
export class CatalogFilterServiceOptimized {
  private operationCache = new Map<string, any>()
  private validationCache = new Map<string, boolean>()

  /**
   * Добавляет значение к активным фильтрам с дополнительной оптимизацией
   */
  addFilterValue(
    activeFilters: ActiveFilters,
    filterType: string,
    value: string | number
  ): ActiveFilters {
    // Валидация входных данных
    if (!this.validateInput(filterType, value)) {
      console.warn('Недопустимые входные данные:', { filterType, value })
      return activeFilters
    }

    const updated = { ...activeFilters }
    const normalizedFilterType = filterType.replace(/\[\]$/, '')

    // Используем switch для лучшей производительности
    switch (normalizedFilterType) {
      case 'manufacturers':
        this.addToArrayFilter(updated, 'manufacturers', Number(value))
        break

      case 'categories':
        this.addToArrayFilter(updated, 'categories', Number(value))
        break

      case 'sort':
        updated.sort = String(value)
        break

      default:
        if (filterType.startsWith('attributes[')) {
          this.addToAttributeFilter(updated, filterType, String(value))
        }
        break
    }

    return updated
  }

  /**
   * Удаляет значение из активных фильтров с оптимизацией
   */
  removeFilterValue(
    activeFilters: ActiveFilters,
    filterType: string,
    value: string | number
  ): ActiveFilters {
    if (!this.validateInput(filterType, value)) {
      return activeFilters
    }

    const updated = { ...activeFilters }
    const normalizedFilterType = filterType.replace(/\[\]$/, '')

    switch (normalizedFilterType) {
      case 'manufacturers':
        this.removeFromArrayFilter(updated, 'manufacturers', value)
        break

      case 'categories':
        this.removeFromArrayFilter(updated, 'categories', value)
        break

      default:
        if (filterType.startsWith('attributes[')) {
          this.removeFromAttributeFilter(updated, filterType, value)
        }
        break
    }

    return updated
  }

  /**
   * Очищает все фильтры определенного типа с оптимизацией
   */
  clearFilterType(activeFilters: ActiveFilters, filterType: string): ActiveFilters {
    if (!filterType) return activeFilters

    const updated = { ...activeFilters }

    // Используем switch для производительности
    switch (filterType) {
      case 'manufacturers':
        delete updated.manufacturers
        break
      case 'categories':
        delete updated.categories
        break
      case 'attributes':
        delete updated.attributes
        break
      case 'price':
        delete updated.price
        break
      case 'sort':
        delete updated.sort
        break
    }

    return updated
  }

  /**
   * Очищает все фильтры
   */
  clearAllFilters(): ActiveFilters {
    // Очищаем кэши при полной очистке
    this.clearCaches()
    return {}
  }

  /**
   * Оптимизированный подсчет выбранных значений для группы атрибутов
   */
  calculateSelectedCount(attributes: AttributeFilter[], activeFilters: ActiveFilters): number {
    if (!attributes || !Array.isArray(attributes) || attributes.length === 0) {
      return 0
    }

    const cacheKey = `selectedCount-${this.generateCacheKey(attributes, activeFilters)}`

    if (this.operationCache.has(cacheKey)) {
      return this.operationCache.get(cacheKey)
    }

    let count = 0
    const attributesMap = activeFilters.attributes || {}

    // Оптимизированный подсчет с использованием Map
    for (const attribute of attributes) {
      const activeValues = attributesMap[attribute.filter_id]
      if (activeValues && Array.isArray(activeValues)) {
        count += activeValues.length
      }
    }

    this.operationCache.set(cacheKey, count)
    return count
  }

  /**
   * Оптимизированная проверка активности фильтра
   */
  isFilterActive(filter: CatalogFilter, activeFilters: ActiveFilters): boolean {
    if (!filter) return false

    const cacheKey = `active-${filter.slug}-${this.generateFiltersHash(activeFilters)}`

    if (this.operationCache.has(cacheKey)) {
      return this.operationCache.get(cacheKey)
    }

    let result = false

    switch (filter.type) {
      case 'manufacturer':
        result = !!(activeFilters.manufacturers?.length)
        break
      case 'category':
        result = !!(activeFilters.categories?.length)
        break
      case 'attribute_group':
        result = this.calculateSelectedCount(filter.attributes || [], activeFilters) > 0
        break
      case 'price':
        result = !!(activeFilters.price && (activeFilters.price.min || activeFilters.price.max))
        break
      case 'sort':
        result = !!activeFilters.sort
        break
    }

    this.operationCache.set(cacheKey, result)
    return result
  }

  /**
   * Обновляет состояние фильтра на основе активных фильтров
   */
  updateFilterState(filter: CatalogFilter, activeFilters: ActiveFilters): CatalogFilter {
    const updated = { ...filter }

    updated.is_active = this.isFilterActive(filter, activeFilters)

    switch (filter.type) {
      case 'manufacturer':
        updated.active_count = activeFilters.manufacturers?.length || 0
        break
      case 'attribute_group':
        updated.selected_count = this.calculateSelectedCount(filter.attributes || [], activeFilters)
        break
    }

    return updated
  }

  /**
   * Оптимизированная проверка выбранного значения атрибута
   */
  isAttributeValueSelected(
    attributeId: string | number,
    valueId: string | number,
    activeFilters: ActiveFilters
  ): boolean {
    if (!attributeId || valueId === null || valueId === undefined) return false

    const selectedValues = activeFilters.attributes?.[attributeId]
    if (!selectedValues || !Array.isArray(selectedValues)) return false

    // Оптимизированный поиск для больших массивов
    if (selectedValues.length > 10) {
      const valueSet = new Set(selectedValues)
      return valueSet.has(valueId)
    }

    return selectedValues.includes(valueId)
  }

  /**
   * Оптимизированная проверка выбранного производителя
   */
  isManufacturerSelected(
    manufacturerId: string | number,
    activeFilters: ActiveFilters
  ): boolean {
    if (!manufacturerId) return false

    const selectedManufacturers = activeFilters.manufacturers
    if (!selectedManufacturers || !Array.isArray(selectedManufacturers)) return false

    // Нормализуем для сравнения
    const normalizedId = Number(manufacturerId)

    // Оптимизированный поиск
    if (selectedManufacturers.length > 10) {
      const manufacturerSet = new Set(selectedManufacturers.map(id => Number(id)))
      return manufacturerSet.has(normalizedId)
    }

    return selectedManufacturers.some(id => Number(id) === normalizedId)
  }

  /**
   * Оптимизированный подсчет общего количества активных фильтров
   */
  getTotalActiveFiltersCount(activeFilters: ActiveFilters): number {
    const cacheKey = `totalCount-${this.generateFiltersHash(activeFilters)}`

    if (this.operationCache.has(cacheKey)) {
      return this.operationCache.get(cacheKey)
    }

    let count = 0

    // Подсчитываем каждый тип фильтра
    if (activeFilters.manufacturers) count += activeFilters.manufacturers.length
    if (activeFilters.categories) count += activeFilters.categories.length

    if (activeFilters.attributes) {
      // Оптимизированный подсчет атрибутов
      count += Object.values(activeFilters.attributes).reduce((sum, values) => {
        return sum + (Array.isArray(values) ? values.length : 0)
      }, 0)
    }

    if (activeFilters.price && (activeFilters.price.min || activeFilters.price.max)) count += 1
    if (activeFilters.sort) count += 1

    this.operationCache.set(cacheKey, count)
    return count
  }

  /**
   * Очищает и нормализует активные фильтры с дополнительной оптимизацией
   */
  cleanAndNormalizeFilters(activeFilters: ActiveFilters): ActiveFilters {
    if (!activeFilters || typeof activeFilters !== 'object') {
      return {}
    }

    const cleaned: ActiveFilters = {}

    // Оптимизированная очистка производителей
    if (this.isValidArrayFilter(activeFilters.manufacturers)) {
      const cleanManufacturers = this.cleanArrayFilter(activeFilters.manufacturers)
      if (cleanManufacturers.length > 0) {
        cleaned.manufacturers = cleanManufacturers
      }
    }

    // Оптимизированная очистка категорий
    if (this.isValidArrayFilter(activeFilters.categories)) {
      const cleanCategories = this.cleanArrayFilter(activeFilters.categories)
      if (cleanCategories.length > 0) {
        cleaned.categories = cleanCategories
      }
    }

    // Оптимизированная очистка атрибутов
    if (activeFilters.attributes && typeof activeFilters.attributes === 'object') {
      const cleanedAttributes = this.cleanAttributesFilter(activeFilters.attributes)
      if (Object.keys(cleanedAttributes).length > 0) {
        cleaned.attributes = cleanedAttributes
      }
    }

    // Очистка цены
    if (activeFilters.price && typeof activeFilters.price === 'object') {
      const cleanedPrice = this.cleanPriceFilter(activeFilters.price)
      if (Object.keys(cleanedPrice).length > 0) {
        cleaned.price = cleanedPrice
      }
    }

    // Очистка сортировки
    if (activeFilters.sort && typeof activeFilters.sort === 'string' && activeFilters.sort.trim() !== '') {
      cleaned.sort = activeFilters.sort.trim()
    }

    return cleaned
  }

  // Приватные методы для оптимизации

  private addToArrayFilter(filters: ActiveFilters, key: keyof ActiveFilters, value: number): void {
    const array = filters[key] as number[] || []
    const normalizedValue = Number(value)

    // Проверяем дубликаты перед добавлением
    if (!array.some(v => Number(v) === normalizedValue)) {
      array.push(normalizedValue)
      filters[key] = this.deduplicateArray(array) as any
    } else {
      filters[key] = array as any
    }
  }

  private removeFromArrayFilter(filters: ActiveFilters, key: keyof ActiveFilters, value: string | number): void {
    const array = filters[key] as any[]
    if (!array || !Array.isArray(array)) return

    const filteredArray = array.filter(v => v !== value)

    if (filteredArray.length === 0) {
      delete filters[key]
    } else {
      filters[key] = filteredArray as any
    }
  }

  private addToAttributeFilter(filters: ActiveFilters, filterType: string, value: string): void {
    const attributeId = this.extractAttributeId(filterType)
    if (!attributeId) return

    filters.attributes = filters.attributes || {}
    filters.attributes[attributeId] = filters.attributes[attributeId] || []

    // Проверяем дубликаты
    if (!filters.attributes[attributeId].includes(value)) {
      filters.attributes[attributeId].push(value)
      filters.attributes[attributeId] = this.deduplicateArray(filters.attributes[attributeId])
    }
  }

  private removeFromAttributeFilter(filters: ActiveFilters, filterType: string, value: string | number): void {
    const attributeId = this.extractAttributeId(filterType)
    if (!attributeId || !filters.attributes?.[attributeId]) return

    filters.attributes[attributeId] = filters.attributes[attributeId].filter(v => v !== value)

    if (filters.attributes[attributeId].length === 0) {
      delete filters.attributes[attributeId]

      if (Object.keys(filters.attributes).length === 0) {
        delete filters.attributes
      }
    }
  }

  private extractAttributeId(filterType: string): string | null {
    const match = filterType.match(/attributes\[(\d+)\](?:\[\])?/)
    return match ? match[1] : null
  }

  private deduplicateArray<T>(array: T[]): T[] {
    if (array.length <= 1) return array

    // Используем Set для быстрой дедупликации
    return [...new Set(array.map(item => {
      if (typeof item === 'string' && !isNaN(Number(item))) {
        return Number(item) as T
      }
      return item
    }))]
  }

  private validateInput(filterType: string, value: string | number): boolean {
    const cacheKey = `validate-${filterType}-${typeof value}`

    if (this.validationCache.has(cacheKey)) {
      return this.validationCache.get(cacheKey)
    }

    const isValid = !!(filterType && (value !== null && value !== undefined && value !== ''))
    this.validationCache.set(cacheKey, isValid)

    return isValid
  }

  private isValidArrayFilter(array: any): boolean {
    return Array.isArray(array) && array.length > 0
  }

  private cleanArrayFilter(array: any[]): number[] {
    return this.deduplicateArray(
      array.filter(id => id !== null && id !== undefined && id !== '' && !isNaN(Number(id)))
           .map(id => Number(id))
    )
  }

  private cleanAttributesFilter(attributes: any): { [key: string]: any[] } {
    const cleaned: { [key: string]: any[] } = {}

    Object.entries(attributes).forEach(([attributeId, values]) => {
      if (Array.isArray(values) && values.length > 0) {
        const cleanedValues = this.deduplicateArray(
          values.filter(val => val !== null && val !== undefined && val !== '')
        )
        if (cleanedValues.length > 0) {
          cleaned[attributeId] = cleanedValues
        }
      }
    })

    return cleaned
  }

  private cleanPriceFilter(price: any): any {
    const priceFilter: any = {}

    if (price.min !== undefined && price.min !== null && !isNaN(Number(price.min))) {
      priceFilter.min = Number(price.min)
    }

    if (price.max !== undefined && price.max !== null && !isNaN(Number(price.max))) {
      priceFilter.max = Number(price.max)
    }

    return priceFilter
  }

  private generateCacheKey(attributes: AttributeFilter[], activeFilters: ActiveFilters): string {
    const attributeIds = attributes.map(attr => attr.filter_id).sort().join(',')
    const filtersHash = this.generateFiltersHash(activeFilters)
    return `${attributeIds}-${filtersHash}`
  }

  private generateFiltersHash(activeFilters: ActiveFilters): string {
    try {
      return JSON.stringify(activeFilters, Object.keys(activeFilters).sort())
    } catch {
      return String(Date.now())
    }
  }

  private clearCaches(): void {
    this.operationCache.clear()
    this.validationCache.clear()
  }

  /**
   * Получает статистику кэша для мониторинга производительности
   */
  getCacheStats(): { operationCacheSize: number, validationCacheSize: number } {
    return {
      operationCacheSize: this.operationCache.size,
      validationCacheSize: this.validationCache.size
    }
  }

  /**
   * Очищает устаревшие записи кэша
   */
  cleanupStaleCache(): void {
    // Очищаем кэш если он стал слишком большим
    if (this.operationCache.size > 100) {
      this.operationCache.clear()
    }

    if (this.validationCache.size > 50) {
      this.validationCache.clear()
    }
  }
}