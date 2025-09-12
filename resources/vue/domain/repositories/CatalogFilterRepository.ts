import type { CatalogFilter, FilterQueryParams } from '../entities/CatalogFilter'

/**
 * Интерфейс репозитория фильтров каталога
 */
export interface CatalogFilterRepository {
  /**
   * Получает список доступных фильтров для категории
   */
  getFiltersForCategory(categorySlug?: string): Promise<CatalogFilter[]>

  /**
   * Применяет фильтры и возвращает результат
   */
  applyFilters(params: FilterQueryParams): Promise<{
    filters: CatalogFilter[]
    products: any[]
    total: number
    pagination: any
  }>

  /**
   * Получает количество товаров для каждого значения фильтра
   */
  getFilterCounts(params: FilterQueryParams): Promise<Record<string, number>>
}
