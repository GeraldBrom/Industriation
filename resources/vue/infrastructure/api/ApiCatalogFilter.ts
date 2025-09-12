import type { CatalogFilter, FilterQueryParams } from '../../domain/entities/CatalogFilter'
import type { CatalogFilterRepository } from '../../domain/repositories/CatalogFilterRepository'

/**
 * HTTP API реализация репозитория фильтров каталога
 * Использует веб-страницы каталога с поддержкой AJAX
 */
export class ApiCatalogFilter implements CatalogFilterRepository {
  private baseUrl = ''

  /**
   * Получает список доступных фильтров для категории
   */
  async getFiltersForCategory(categorySlug?: string, categoryId?: number): Promise<CatalogFilter[]> {
    try {
      // Если есть categoryId, используем его для API запроса
      let url: string
      if (categoryId) {
        url = `${this.baseUrl}/catalog/filters/category/${categoryId}`
      } else if (categorySlug) {
        // Fallback на старый способ с query параметром
        url = `${this.baseUrl}/catalog/filters?category=${encodeURIComponent(categorySlug)}`
      } else {
        url = `${this.baseUrl}/catalog/filters`
      }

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
        return data.data.filters || data.data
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
      // Определяем URL для запроса
      let baseUrl: string
      if (params.category_slug) {
        baseUrl = `${this.baseUrl}/catalog/${params.category_slug}`
      } else {
        baseUrl = `${this.baseUrl}/catalog`
      }

      // Подготавливаем параметры в формате query string
      const searchParams = new URLSearchParams()
      
      // Производители
      if (params.manufacturer_ids?.length) {
        params.manufacturer_ids.forEach(id => {
          searchParams.append('manufacturers[]', String(id))
        })
      }

      // Атрибуты в формате attributes[group_id][]
      if (params.attribute_filters && Object.keys(params.attribute_filters).length > 0) {
        Object.entries(params.attribute_filters).forEach(([attributeId, values]) => {
          values.forEach(value => {
            searchParams.append(`attributes[${attributeId}][]`, String(value))
          })
        })
      }

      // Цена
      if (params.price_min !== undefined) {
        searchParams.append('price_from', String(params.price_min))
      }
      if (params.price_max !== undefined) {
        searchParams.append('price_to', String(params.price_max))
      }

      // Сортировка  
      if (params.sort) {
        searchParams.append('sort', params.sort)
      }

      // Страница
      if (params.page !== undefined) {
        searchParams.append('page', String(params.page))
      }

      // Формируем полный URL с параметрами
      const url = `${baseUrl}?${searchParams.toString()}`

      const response = await fetch(url, {
        method: 'GET', // Используем GET вместо POST
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
          // CSRF токен не нужен для GET запросов
        }
      })

      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`)
      }

      const data = await response.json()
      
      // CatalogWebController возвращает { html, hasMorePages, currentPage, total }
      return {
        filters: [], // Фильтры не возвращаются в AJAX ответе
        products: data.html ? [{ html: data.html }] : [], // HTML товаров
        total: data.total || 0,
        pagination: {
          hasMorePages: data.hasMorePages,
          currentPage: data.currentPage,
          total: data.total
        }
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
   * Теперь использует правильный эндпоинт /api/catalog/filters/catalog
   */
  async applyFiltersPost(params: FilterQueryParams): Promise<{
    filters: CatalogFilter[]
    products: any[]
    total: number
    pagination: any
  }> {
    try {
      // Используем правильный эндпоинт
      const url = `${this.baseUrl}/catalog/filters/catalog`

      const response = await fetch(url, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': this.getCSRFToken()
        },
        body: JSON.stringify(params)
      })

      if (!response.ok) {
        throw new Error(`HTTP error! status: ${response.status}`)
      }

      const data = await response.json()
      
      return {
        filters: data.filters || data.data?.filters || [],
        products: data.products || data.data?.products || [],
        total: data.total || data.data?.total || 0,
        pagination: data.pagination || data.data?.pagination || {}
      }
    } catch (error) {
      console.error('Ошибка при применении фильтров (POST):', error)
      throw error
    }
  }

  /**
   * Получает CSRF токен из мета-тега
   */
  private getCSRFToken(): string {
    const metaTag = document.querySelector('meta[name="csrf-token"]')
    return metaTag?.getAttribute('content') || ''
  }
}
