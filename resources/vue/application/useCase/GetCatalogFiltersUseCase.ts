import type { CatalogFilter } from '../../domain/entities/CatalogFilter'
import type { CatalogFilterRepository } from '../../domain/repositories/CatalogFilterRepository'

/**
 * Use Case для получения фильтров каталога
 */
export class GetCatalogFiltersUseCase {
  constructor(private repository: CatalogFilterRepository) {}

  /**
   * Выполняет получение фильтров для указанной категории
   * 
   * @param categorySlug - Slug категории (опционально)
   * @returns Promise<CatalogFilter[]> - Список доступных фильтров
   */
  async execute(categorySlug?: string): Promise<CatalogFilter[]> {
    try {
      const filters = await this.repository.getFiltersForCategory(categorySlug)
      
      // Валидируем полученные данные
      if (!Array.isArray(filters)) {
        throw new Error('Полученные данные фильтров не являются массивом')
      }

      // Фильтруем недопустимые фильтры
      return filters.filter(filter => 
        filter && 
        typeof filter.name === 'string' && 
        typeof filter.type === 'string'
      )
    } catch (error) {
      console.error('Ошибка при получении фильтров каталога:', error)
      throw new Error('Не удалось загрузить фильтры каталога')
    }
  }
}
