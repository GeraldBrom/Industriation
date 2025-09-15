import type { useCatalogFilters } from '../../composables/useCatalogFilters'

/**
 * Специализированный класс для управления URL фильтров
 */
export class FilterUrlManager {
  private urlUpdateDebounceTimer: NodeJS.Timeout | null = null

  constructor(
    private composable: ReturnType<typeof useCatalogFilters>
  ) {}

  /**
   * Парсит URL параметры и возвращает объект с фильтрами
   */
  parseUrlFilters(): any {
    const urlParams = new URLSearchParams(window.location.search)
    const filters: any = {
      manufacturers: [],
      attributes: {},
      categories: [],
      price: {},
      sort: null
    }

    // Производители с дедупликацией
    const manufacturerParams = urlParams.getAll('manufacturers[]')
    if (manufacturerParams.length > 0) {
      const uniqueIds = [...new Set(manufacturerParams.map(id => parseInt(id, 10)).filter(id => !isNaN(id)))]
      filters.manufacturers = uniqueIds
    }

    // Атрибуты с дедупликацией
    const attributeValuesMap = new Map<number, string[]>()
    urlParams.forEach((value, key) => {
      const attributeMatch = key.match(/^attributes\[(\d+)\]\[\]$/)
      if (attributeMatch) {
        const attributeId = parseInt(attributeMatch[1], 10)
        if (!isNaN(attributeId)) {
          if (!attributeValuesMap.has(attributeId)) {
            attributeValuesMap.set(attributeId, [])
          }
          attributeValuesMap.get(attributeId)!.push(value)
        }
      }
    })

    // Удаляем дубликаты для каждого атрибута
    attributeValuesMap.forEach((values, attributeId) => {
      filters.attributes[attributeId] = [...new Set(values)]
    })

    // Категории с дедупликацией
    const categoryParams = urlParams.getAll('categories[]')
    if (categoryParams.length > 0) {
      const uniqueIds = [...new Set(categoryParams.map(id => parseInt(id, 10)).filter(id => !isNaN(id)))]
      filters.categories = uniqueIds
    }

    // Цена
    const priceFrom = urlParams.get('price_from')
    const priceTo = urlParams.get('price_to')
    if (priceFrom || priceTo) {
      filters.price = {}
      if (priceFrom) filters.price.min = parseInt(priceFrom, 10)
      if (priceTo) filters.price.max = parseInt(priceTo, 10)
    }

    // Сортировка
    const sortParam = urlParams.get('sort')
    if (sortParam) {
      filters.sort = sortParam
    }

    return filters
  }

  /**
   * Применяет фильтры из URL к composable
   */
  applyUrlFiltersToComposable(urlFilters: any): void {
    // Очищаем все фильтры
    this.composable.clearAllFilters()

    // Производители
    if (urlFilters.manufacturers?.length > 0) {
      urlFilters.manufacturers.forEach((manufacturerId: number) => {
        this.composable.addFilterValue('manufacturers', manufacturerId)
      })
    }

    // Атрибуты
    if (urlFilters.attributes && Object.keys(urlFilters.attributes).length > 0) {
      Object.entries(urlFilters.attributes).forEach(([attributeId, values]) => {
        if (Array.isArray(values)) {
          values.forEach((value: string) => {
            this.composable.addFilterValue(`attributes[${attributeId}]`, value)
          })
        }
      })
    }

    // Категории
    if (urlFilters.categories?.length > 0) {
      urlFilters.categories.forEach((categoryId: number) => {
        this.composable.addFilterValue('categories', categoryId)
      })
    }

    // Цена
    if (urlFilters.price && (urlFilters.price.min !== undefined || urlFilters.price.max !== undefined)) {
      if (urlFilters.price.min !== undefined) {
        this.composable.addFilterValue('price_from', urlFilters.price.min)
      }
      if (urlFilters.price.max !== undefined) {
        this.composable.addFilterValue('price_to', urlFilters.price.max)
      }
    }
  }

  /**
   * Обновляет URL с текущими параметрами фильтров с debounce
   */
  updateUrlWithFilters(categorySlug: string, activeFilters: any): void {
    // Очищаем предыдущий таймер
    if (this.urlUpdateDebounceTimer) {
      clearTimeout(this.urlUpdateDebounceTimer)
    }

    // Устанавливаем задержку для обновления URL
    this.urlUpdateDebounceTimer = setTimeout(() => {
      this.performUrlUpdate(categorySlug, activeFilters)
    }, 200)
  }

  /**
   * Выполняет обновление URL
   */
  private performUrlUpdate(categorySlug: string, activeFilters: any): void {
    const url = new URL(window.location.href)
    const searchParams = new URLSearchParams()

    // Очищаем и нормализуем фильтры
    const cleanedFilters = this.cleanAndValidateActiveFilters(activeFilters)

    // Сбрасываем на первую страницу при изменении фильтров
    if (url.searchParams.get('page')) {
      searchParams.set('page', '1')
    }

    // Производители
    if (cleanedFilters.manufacturers && cleanedFilters.manufacturers.length > 0) {
      const uniqueManufacturers = [...new Set(cleanedFilters.manufacturers.map(id => String(id)).filter(id => id && id !== 'undefined'))]
      uniqueManufacturers.forEach((manufacturerId: string) => {
        searchParams.append('manufacturers[]', manufacturerId)
      })
    }

    // Атрибуты в прозрачном формате
    if (cleanedFilters.attributes && Object.keys(cleanedFilters.attributes).length > 0) {
      Object.entries(cleanedFilters.attributes).forEach(([attributeId, values]) => {
        if (Array.isArray(values) && values.length > 0) {
          const uniqueValues = [...new Set(values.map(v => String(v)).filter(v => v && v !== 'undefined'))]
          uniqueValues.forEach((value: string) => {
            searchParams.append(`attributes[${attributeId}][]`, value)
          })
        }
      })
    }

    // Категории
    if (cleanedFilters.categories && cleanedFilters.categories.length > 0) {
      const uniqueCategories = [...new Set(cleanedFilters.categories.map(id => String(id)).filter(id => id && id !== 'undefined'))]
      uniqueCategories.forEach((categoryId: string) => {
        searchParams.append('categories[]', categoryId)
      })
    }

    // Цена
    if (cleanedFilters.price) {
      if (cleanedFilters.price.min !== undefined && cleanedFilters.price.min !== null) {
        searchParams.set('price_from', String(cleanedFilters.price.min))
      }
      if (cleanedFilters.price.max !== undefined && cleanedFilters.price.max !== null) {
        searchParams.set('price_to', String(cleanedFilters.price.max))
      }
    }

    // Сортировка
    if (cleanedFilters.sort) {
      searchParams.set('sort', cleanedFilters.sort)
    }

    // Обновляем URL без перезагрузки страницы
    const newUrl = `${url.origin}${url.pathname}${searchParams.toString() ? '?' + searchParams.toString() : ''}`

    // Проверяем что URL действительно изменился
    if (newUrl === window.location.href) {
      return
    }

    try {
      // Сериализуем cleanedFilters в обычный объект
      const serializedFilters = JSON.parse(JSON.stringify(cleanedFilters))

      window.history.pushState(
        {
          filters: serializedFilters,
          categorySlug,
          timestamp: Date.now()
        },
        '',
        newUrl
      )
    } catch (error) {
      console.warn('❌ Не удалось обновить URL:', error)
    }
  }

  /**
   * Очищает и валидирует активные фильтры
   */
  private cleanAndValidateActiveFilters(activeFilters: any): any {
    const cleaned: any = {}

    // Производители
    if (activeFilters.manufacturers && Array.isArray(activeFilters.manufacturers) && activeFilters.manufacturers.length > 0) {
      const validManufacturers = [...new Set(activeFilters.manufacturers
        .filter(id => id !== null && id !== undefined && id !== '' && !isNaN(Number(id)))
        .map(id => Number(id)))]
      if (validManufacturers.length > 0) {
        cleaned.manufacturers = validManufacturers
      }
    }

    // Атрибуты
    if (activeFilters.attributes && typeof activeFilters.attributes === 'object') {
      const cleanedAttributes: any = {}
      Object.entries(activeFilters.attributes).forEach(([attributeId, values]) => {
        if (Array.isArray(values) && values.length > 0) {
          const validValues = [...new Set(values
            .filter(val => val !== null && val !== undefined && val !== '')
            .map(val => String(val)))]
          if (validValues.length > 0) {
            cleanedAttributes[attributeId] = validValues
          }
        }
      })
      if (Object.keys(cleanedAttributes).length > 0) {
        cleaned.attributes = cleanedAttributes
      }
    }

    // Категории
    if (activeFilters.categories && Array.isArray(activeFilters.categories) && activeFilters.categories.length > 0) {
      const validCategories = [...new Set(activeFilters.categories
        .filter(id => id !== null && id !== undefined && id !== '' && !isNaN(Number(id)))
        .map(id => Number(id)))]
      if (validCategories.length > 0) {
        cleaned.categories = validCategories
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

  /**
   * Проверяет, пусты ли фильтры
   */
  isFiltersEmpty(filters: any): boolean {
    return (
      (!filters.manufacturers || filters.manufacturers.length === 0) &&
      (!filters.attributes || Object.keys(filters.attributes).length === 0) &&
      (!filters.categories || filters.categories.length === 0) &&
      (!filters.price || (filters.price.min === undefined && filters.price.max === undefined)) &&
      !filters.sort
    )
  }

  /**
   * Очищает debounce таймер
   */
  cleanup(): void {
    if (this.urlUpdateDebounceTimer) {
      clearTimeout(this.urlUpdateDebounceTimer)
      this.urlUpdateDebounceTimer = null
    }
  }
}