import type { CatalogFilter, FilterQueryParams } from '../../domain/entities/CatalogFilter'
import type { CatalogFilterRepository } from '../../domain/repositories/CatalogFilterRepository'

/**
 * HTTP API реализация репозитория фильтров каталога
 */
export class ApiCatalogFilter implements CatalogFilterRepository {
  private baseUrl = '/api'

  /**
   * Получает список доступных фильтров для категории
   */
  async getFiltersForCategory(categorySlug?: string): Promise<CatalogFilter[]> {
    try {
      const url = categorySlug 
        ? `${this.baseUrl}/catalog/filters?category=${encodeURIComponent(categorySlug)}`
        : `${this.baseUrl}/catalog/filters`

      const response = await fetch(url, {
        method: 'GET',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json'
        }
      })

      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`)
      }

      const data = await response.json()
      
      // Проверяем структуру ответа
      if (data.success && Array.isArray(data.data)) {
        return data.data
      } else if (Array.isArray(data)) {
        return data
      } else {
        throw new Error('Неверная структура ответа от сервера')
      }
    } catch (error) {
      console.error('Ошибка при загрузке фильтров:', error)
      throw error
    }
  }

  /**
   * Применяет фильтры и возвращает результат
   */
  async applyFilters(params: FilterQueryParams): Promise<{
    filters: CatalogFilter[]
    products: any[]
    total: number
    pagination: any
  }> {
    try {
      const url = `${this.baseUrl}/catalog/products`
      const queryParams = this.buildQueryString(params)

      const response = await fetch(`${url}?${queryParams}`, {
        method: 'GET',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json'
        }
      })

      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`)
      }

      const data = await response.json()
      
      return {
        filters: data.filters || [],
        products: data.products || data.data || [],
        total: data.total || 0,
        pagination: data.pagination || {}
      }
    } catch (error) {
      console.error('Ошибка при применении фильтров:', error)
      throw error
    }
  }

  /**
   * Получает количество товаров для каждого значения фильтра
   */
  async getFilterCounts(params: FilterQueryParams): Promise<Record<string, number>> {
    try {
      const url = `${this.baseUrl}/catalog/filter-counts`
      const queryParams = this.buildQueryString(params)

      const response = await fetch(`${url}?${queryParams}`, {
        method: 'GET',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json'
        }
      })

      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`)
      }

      const data = await response.json()
      return data.counts || {}
    } catch (error) {
      console.error('Ошибка при получении количества для фильтров:', error)
      return {}
    }
  }

  /**
   * Строит строку запроса из параметров
   */
  private buildQueryString(params: FilterQueryParams): string {
    const searchParams = new URLSearchParams()

    if (params.category_slug) {
      searchParams.append('category', params.category_slug)
    }

    if (params.manufacturer_ids?.length) {
      params.manufacturer_ids.forEach(id => {
        searchParams.append('manufacturers[]', String(id))
      })
    }

    if (params.attribute_filters && Object.keys(params.attribute_filters).length > 0) {
      Object.entries(params.attribute_filters).forEach(([attributeId, values]) => {
        values.forEach(value => {
          searchParams.append(`attributes[${attributeId}][]`, String(value))
        })
      })
    }

    if (params.price_min !== undefined) {
      searchParams.append('price_min', String(params.price_min))
    }

    if (params.price_max !== undefined) {
      searchParams.append('price_max', String(params.price_max))
    }

    if (params.sort) {
      searchParams.append('sort', params.sort)
    }

    if (params.page !== undefined) {
      searchParams.append('page', String(params.page))
    }

    if (params.limit !== undefined) {
      searchParams.append('limit', String(params.limit))
    }

    return searchParams.toString()
  }

  /**
   * Отправляет POST запрос для применения фильтров (альтернативный метод)
   */
  async applyFiltersPost(params: FilterQueryParams): Promise<{
    filters: CatalogFilter[]
    products: any[]
    total: number
    pagination: any
  }> {
    try {
      const url = `${this.baseUrl}/catalog/apply-filters`

      const response = await fetch(url, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(params)
      })

      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`)
      }

      const data = await response.json()
      
      return {
        filters: data.filters || [],
        products: data.products || data.data || [],
        total: data.total || 0,
        pagination: data.pagination || {}
      }
    } catch (error) {
      console.error('Ошибка при применении фильтров (POST):', error)
      throw error
    }
  }
}
