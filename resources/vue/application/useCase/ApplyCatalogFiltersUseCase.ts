import type { CatalogFilter, FilterQueryParams, ActiveFilters } from '../../domain/entities/CatalogFilter'
import type { CatalogFilterRepository } from '../../domain/repositories/CatalogFilterRepository'
import { CatalogFilterService } from '../../domain/services/CatalogFilterService'

/**
 * Результат применения фильтров
 */
export interface ApplyFiltersResult {
  filters: CatalogFilter[]
  products: any[]
  total: number
  pagination: any
  activeFilters: ActiveFilters
}

/**
 * Use Case для применения фильтров каталога
 */
export class ApplyCatalogFiltersUseCase {
  private filterService: CatalogFilterService

  constructor(private repository: CatalogFilterRepository) {
    this.filterService = new CatalogFilterService()
  }

  /**
   * Выполняет применение фильтров
   * 
   * @param activeFilters - Активные фильтры
   * @param categorySlug - Slug категории (опционально)
   * @returns Promise<ApplyFiltersResult> - Результат применения фильтров
   */
  async execute(activeFilters: ActiveFilters, categorySlug?: string): Promise<ApplyFiltersResult> {
    try {
      // Преобразуем активные фильтры в параметры запроса
      const queryParams = this.convertToQueryParams(activeFilters, categorySlug)
      
      // Применяем фильтры через репозиторий
      const result = await this.repository.applyFilters(queryParams)
      
      // Обновляем состояние фильтров на основе активных фильтров
      const updatedFilters = result.filters.map(filter => 
        this.filterService.updateFilterState(filter, activeFilters)
      )

      return {
        filters: updatedFilters,
        products: result.products || [],
        total: result.total || 0,
        pagination: result.pagination || {},
        activeFilters
      }
    } catch (error) {
      console.error('Ошибка при применении фильтров:', error)
      throw new Error('Не удалось применить фильтры')
    }
  }

  /**
   * Преобразует активные фильтры в параметры запроса
   */
  private convertToQueryParams(activeFilters: ActiveFilters, categorySlug?: string): FilterQueryParams {
    const params: FilterQueryParams = {}

    if (categorySlug) {
      params.category_slug = categorySlug
    }

    if (activeFilters.manufacturers?.length) {
      params.manufacturer_ids = activeFilters.manufacturers
    }

    if (activeFilters.attributes && Object.keys(activeFilters.attributes).length > 0) {
      params.attribute_filters = activeFilters.attributes
    }

    if (activeFilters.price?.min !== undefined) {
      params.price_min = activeFilters.price.min
    }

    if (activeFilters.price?.max !== undefined) {
      params.price_max = activeFilters.price.max
    }

    if (activeFilters.sort) {
      params.sort = activeFilters.sort
    }

    return params
  }
}
