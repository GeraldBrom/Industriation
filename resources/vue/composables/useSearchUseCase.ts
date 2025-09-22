import { ref, type Ref } from 'vue'
import { type AxiosResponse } from 'axios'

interface SearchFilters {
  price_from?: number
  price_to?: number
  manufacturer?: string
  category?: number
  categories?: number[]
  in_stock?: boolean
  is_featured?: boolean
}

interface SearchSort {
  [key: string]: 'asc' | 'desc'
}

interface SearchParams {
  q?: string
  page?: number
  per_page?: number
  sort?: SearchSort
  filters?: SearchFilters
  include_inactive?: boolean
}

interface AutocompleteResponse {
  success: boolean
  data: AutocompleteItem[]
  query: string
  popular_queries?: string[]
  popular_categories?: PopularCategory[]
}

interface AutocompleteItem {
  text: string
  type: 'product' | 'category' | 'brand'
  count?: number
  url?: string
  category_id?: number
  sku?: string
  price?: number
  image?: string
}

interface PopularCategory {
  id: number
  name: string
  url: string
  count?: number
}

interface SearchResponse {
  success: boolean
  data: any[]
  pagination: {
    current_page: number
    per_page: number
    total: number
    last_page: number
    from: number
    to: number
  }
  aggregations?: any
  query: string
  filters: SearchFilters
  sort: SearchSort
}

interface ProductResponse {
  success: boolean
  data: any
}

interface ApiError {
  success: false
  message: string
  error?: string
  errors?: any
}

export function useSearchUseCase() {
  const isLoading: Ref<boolean> = ref(false)
  const error: Ref<string | null> = ref(null)

  /**
   * Выполнить поиск товаров
   */
  const search = async (params: SearchParams): Promise<SearchResponse | ApiError> => {
    isLoading.value = true
    error.value = null

    try {
      const response: AxiosResponse<SearchResponse> = await window.axios.post('/api/search', params)

      if (response.data.success) {
        return response.data
      } else {
        error.value = response.data.message || 'Ошибка при выполнении поиска'
        return response.data as ApiError
      }
    } catch (err: any) {
      const errorMessage = err?.response?.data?.message || err?.message || 'Ошибка сети при поиске'
      error.value = errorMessage

      return {
        success: false,
        message: errorMessage,
        error: err?.response?.data?.error
      }
    } finally {
      isLoading.value = false
    }
  }

  /**
   * Получить автодополнение для поисковой строки
   */
  const getAutocomplete = async (
    query: string,
    limit: number = 10,
    includePopular: boolean = true,
    includeCategories: boolean = true
  ): Promise<AutocompleteResponse | ApiError> => {
    isLoading.value = true
    error.value = null

    try {
      const response: AxiosResponse<AutocompleteResponse> = await window.axios.get('/search/autocomplete', {
        params: {
          q: query,
          limit,
          include_popular: includePopular,
          include_categories: includeCategories
        }
      })

      if (response.data.success) {
        return response.data
      } else {
        error.value = response.data.message || 'Ошибка при получении автодополнения'
        return response.data as ApiError
      }
    } catch (err: any) {
      const errorMessage = err?.response?.data?.message || err?.message || 'Ошибка сети при автодополнении'
      error.value = errorMessage

      return {
        success: false,
        message: errorMessage,
        error: err?.response?.data?.error
      }
    } finally {
      isLoading.value = false
    }
  }

  /**
   * Получить только популярные данные (без поискового запроса)
   */
  const getPopularData = async (): Promise<AutocompleteResponse | ApiError> => {
    return getAutocomplete('', 0, true, true)
  }

  /**
   * Поиск товара по SKU
   */
  const searchBySku = async (sku: string): Promise<ProductResponse | ApiError> => {
    if (!sku) {
      return {
        success: false,
        message: 'SKU не может быть пустым'
      }
    }

    isLoading.value = true
    error.value = null

    try {
      const response: AxiosResponse<ProductResponse> = await window.axios.get('/api/search/sku', {
        params: { sku }
      })

      if (response.data.success) {
        return response.data
      } else {
        error.value = response.data.message || 'Товар не найден'
        return response.data as ApiError
      }
    } catch (err: any) {
      const errorMessage = err?.response?.data?.message || err?.message || 'Ошибка при поиске по SKU'
      error.value = errorMessage

      return {
        success: false,
        message: errorMessage,
        error: err?.response?.data?.error
      }
    } finally {
      isLoading.value = false
    }
  }

  /**
   * Найти похожие товары
   */
  const findSimilar = async (productId: number, limit: number = 5): Promise<SearchResponse | ApiError> => {
    if (!productId || productId <= 0) {
      return {
        success: false,
        message: 'Некорректный ID товара'
      }
    }

    isLoading.value = true
    error.value = null

    try {
      const response: AxiosResponse<SearchResponse> = await window.axios.get(`/api/search/similar/${productId}`, {
        params: { limit }
      })

      if (response.data.success) {
        return response.data
      } else {
        error.value = response.data.message || 'Ошибка при поиске похожих товаров'
        return response.data as ApiError
      }
    } catch (err: any) {
      const errorMessage = err?.response?.data?.message || err?.message || 'Ошибка при поиске похожих товаров'
      error.value = errorMessage

      return {
        success: false,
        message: errorMessage,
        error: err?.response?.data?.error
      }
    } finally {
      isLoading.value = false
    }
  }

  /**
   * Получить агрегации для фильтров
   */
  const getAggregations = async (query: string = '', filters: SearchFilters = {}): Promise<any | ApiError> => {
    isLoading.value = true
    error.value = null

    try {
      const response: AxiosResponse<any> = await window.axios.get('/api/search/aggregations', {
        params: { q: query, filters }
      })

      if (response.data.success) {
        return response.data
      } else {
        error.value = response.data.message || 'Ошибка при получении агрегаций'
        return response.data as ApiError
      }
    } catch (err: any) {
      const errorMessage = err?.response?.data?.message || err?.message || 'Ошибка при получении агрегаций'
      error.value = errorMessage

      return {
        success: false,
        message: errorMessage,
        error: err?.response?.data?.error
      }
    } finally {
      isLoading.value = false
    }
  }

  /**
   * Очистить ошибку
   */
  const clearError = (): void => {
    error.value = null
  }

  /**
   * Создать поисковый запрос с параметрами
   */
  const buildSearchParams = (
    query: string = '',
    options: {
      page?: number
      perPage?: number
      sort?: SearchSort
      filters?: SearchFilters
      includeInactive?: boolean
    } = {}
  ): SearchParams => {
    return {
      q: query.trim(),
      page: options.page || 1,
      per_page: options.perPage || 20,
      sort: options.sort || {},
      filters: options.filters || {},
      include_inactive: options.includeInactive || false
    }
  }

  /**
   * Преобразовать URL параметры в параметры поиска
   */
  const parseUrlParams = (urlParams: URLSearchParams): SearchParams => {
    const params: SearchParams = {}

    // Основные параметры
    if (urlParams.has('q')) {
      params.q = urlParams.get('q') || ''
    }

    if (urlParams.has('page')) {
      params.page = parseInt(urlParams.get('page') || '1', 10)
    }

    if (urlParams.has('per_page')) {
      params.per_page = parseInt(urlParams.get('per_page') || '20', 10)
    }

    // Сортировка
    const sort: SearchSort = {}
    urlParams.forEach((value, key) => {
      if (key.startsWith('sort[') && key.endsWith(']')) {
        const sortField = key.slice(5, -1)
        if (value === 'asc' || value === 'desc') {
          sort[sortField] = value
        }
      }
    })
    if (Object.keys(sort).length > 0) {
      params.sort = sort
    }

    // Фильтры
    const filters: SearchFilters = {}

    if (urlParams.has('price_from')) {
      filters.price_from = parseFloat(urlParams.get('price_from') || '0')
    }

    if (urlParams.has('price_to')) {
      filters.price_to = parseFloat(urlParams.get('price_to') || '0')
    }

    if (urlParams.has('manufacturer')) {
      filters.manufacturer = urlParams.get('manufacturer') || ''
    }

    if (urlParams.has('category')) {
      filters.category = parseInt(urlParams.get('category') || '0', 10)
    }

    if (urlParams.has('categories')) {
      const categoriesString = urlParams.get('categories') || ''
      filters.categories = categoriesString.split(',').map(id => parseInt(id, 10)).filter(id => !isNaN(id))
    }

    if (urlParams.has('in_stock')) {
      filters.in_stock = urlParams.get('in_stock') === 'true'
    }

    if (urlParams.has('is_featured')) {
      filters.is_featured = urlParams.get('is_featured') === 'true'
    }

    if (Object.keys(filters).length > 0) {
      params.filters = filters
    }

    if (urlParams.has('include_inactive')) {
      params.include_inactive = urlParams.get('include_inactive') === 'true'
    }

    return params
  }

  return {
    // Состояние
    isLoading,
    error,

    // Методы
    search,
    getAutocomplete,
    getPopularData,
    searchBySku,
    findSimilar,
    getAggregations,
    clearError,

    // Утилиты
    buildSearchParams,
    parseUrlParams
  }
}

// Экспорт типов
export type {
  SearchParams,
  SearchFilters,
  SearchSort,
  SearchResponse,
  AutocompleteResponse,
  AutocompleteItem,
  ProductResponse,
  ApiError
}