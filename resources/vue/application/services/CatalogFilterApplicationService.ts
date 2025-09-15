import { reactive, ref } from 'vue'
import type { CatalogFilter, ActiveFilters } from '../../domain/entities/CatalogFilter'
import type { CatalogFilterRepository } from '../../domain/repositories/CatalogFilterRepository'
import { CatalogFilterService } from '../../domain/services/CatalogFilterService'
import { GetCatalogFiltersUseCase } from '../useCase/GetCatalogFiltersUseCase'
import { ApplyCatalogFiltersUseCase, type ApplyFiltersResult } from '../useCase/ApplyCatalogFiltersUseCase'

/**
 * Сервис приложения для управления фильтрами каталога
 */
export class CatalogFilterApplicationService {
  private filterService: CatalogFilterService
  private getFiltersUseCase: GetCatalogFiltersUseCase
  private applyFiltersUseCase: ApplyCatalogFiltersUseCase

  // Реактивное состояние
  public readonly filters = ref<CatalogFilter[]>([])
  public readonly activeFilters = reactive<ActiveFilters>({})
  public readonly loading = ref(false)
  public readonly error = ref<string | null>(null)

  constructor(private repository: CatalogFilterRepository) {
    this.filterService = new CatalogFilterService()
    this.getFiltersUseCase = new GetCatalogFiltersUseCase(repository)
    this.applyFiltersUseCase = new ApplyCatalogFiltersUseCase(repository)
  }

  /**
   * Устанавливает начальные фильтры (для избежания повторной загрузки)
   */
  setInitialFilters(initialFilters: CatalogFilter[]): void {
    this.filters.value = initialFilters
    this.updateFiltersState()
  }

  /**
   * Загружает фильтры для указанной категории
   */
  async loadFilters(categorySlug?: string): Promise<void> {
    this.loading.value = true
    this.error.value = null

    try {
      const filters = await this.getFiltersUseCase.execute(categorySlug)
      this.filters.value = filters

      // Обновляем состояние фильтров на основе текущих активных фильтров
      this.updateFiltersState()
    } catch (err) {
      this.error.value = err instanceof Error ? err.message : 'Произошла ошибка'
      console.error('Ошибка загрузки фильтров:', err)
    } finally {
      this.loading.value = false
    }
  }

  /**
   * Добавляет значение фильтра
   */
  addFilterValue(filterType: string, value: string | number): void {
    const updated = this.filterService.addFilterValue(this.activeFilters, filterType, value)
    Object.assign(this.activeFilters, updated)
    this.updateFiltersState()
  }

  /**
   * Удаляет значение фильтра
   */
  removeFilterValue(filterType: string, value: string | number): void {
    const updated = this.filterService.removeFilterValue(this.activeFilters, filterType, value)
    Object.assign(this.activeFilters, updated)
    this.updateFiltersState()
  }

  /**
   * Переключает значение фильтра
   */
  toggleFilterValue(filterType: string, value: string | number): void {
    // Определяем, нужно добавить или удалить значение
    const shouldAdd = this.shouldAddFilterValue(filterType, value)
    
    if (shouldAdd) {
      this.addFilterValue(filterType, value)
    } else {
      this.removeFilterValue(filterType, value)
    }
  }

  /**
   * Очищает все фильтры определенного типа
   */
  clearFilterType(filterType: string): void {
    const updated = this.filterService.clearFilterType(this.activeFilters, filterType)
    Object.assign(this.activeFilters, updated)
    this.updateFiltersState()
  }

  /**
   * Очищает все фильтры
   */
  clearAllFilters(): void {
    const cleared = this.filterService.clearAllFilters()
    Object.assign(this.activeFilters, cleared)
    this.updateFiltersState()
  }

  /**
   * Применяет фильтры и обновляет результаты
   */
  async applyFilters(categorySlug?: string): Promise<ApplyFiltersResult> {
    this.loading.value = true
    this.error.value = null

    try {
      const result = await this.applyFiltersUseCase.execute(this.activeFilters, categorySlug)
      this.filters.value = result.filters
      return result
    } catch (err) {
      this.error.value = err instanceof Error ? err.message : 'Произошла ошибка'
      console.error('Ошибка применения фильтров:', err)
      throw err
    } finally {
      this.loading.value = false
    }
  }

  /**
   * Проверяет, активен ли определенный фильтр
   */
  isFilterActive(filter: CatalogFilter): boolean {
    return this.filterService.isFilterActive(filter, this.activeFilters)
  }

  /**
   * Проверяет, выбрано ли значение атрибута
   */
  isAttributeValueSelected(attributeId: string | number, valueId: string | number): boolean {
    return this.filterService.isAttributeValueSelected(attributeId, valueId, this.activeFilters)
  }

  /**
   * Проверяет, выбран ли производитель
   */
  isManufacturerSelected(manufacturerId: string | number): boolean {
    return this.filterService.isManufacturerSelected(manufacturerId, this.activeFilters)
  }

  /**
   * Получает общее количество активных фильтров
   */
  getTotalActiveFiltersCount(): number {
    return this.filterService.getTotalActiveFiltersCount(this.activeFilters)
  }

  /**
   * Получает количество выбранных значений для группы атрибутов
   */
  getSelectedCountForAttributeGroup(filter: CatalogFilter): number {
    if (filter.type !== 'attribute_group' || !filter.attributes) {
      return 0
    }
    return this.filterService.calculateSelectedCount(filter.attributes, this.activeFilters)
  }

  /**
   * Сериализует активные фильтры в JSON строку
   */
  serializeActiveFilters(): string {
    return JSON.stringify(this.activeFilters)
  }

  /**
   * Десериализует активные фильтры из JSON строки
   */
  deserializeActiveFilters(filtersJson: string): void {
    try {
      const parsed = JSON.parse(filtersJson)
      Object.assign(this.activeFilters, parsed)
      this.updateFiltersState()
    } catch (err) {
      console.error('Ошибка при десериализации фильтров:', err)
    }
  }

  /**
   * Обновляет состояние всех фильтров
   */
  private updateFiltersState(): void {
    this.filters.value = this.filters.value.map(filter =>
      this.filterService.updateFilterState(filter, this.activeFilters)
    )
  }

  /**
   * Определяет, нужно ли добавить значение фильтра
   */
  private shouldAddFilterValue(filterType: string, value: string | number): boolean {
    // Нормализуем имя типа фильтра (убираем [] в конце)
    const normalizedFilterType = filterType.replace(/\[\]$/, '')
    
    if (normalizedFilterType === 'manufacturers') {
      return !this.activeFilters.manufacturers?.includes(value)
    } else if (normalizedFilterType === 'categories') {
      return !this.activeFilters.categories?.includes(value)
    } else if (filterType.startsWith('attributes[')) {
      const attributeId = this.extractAttributeId(filterType)
      if (!attributeId) return true
      return !this.activeFilters.attributes?.[attributeId]?.includes(value)
    }
    
    return true
  }

  /**
   * Извлекает ID атрибута из строки типа "attributes[123]" или "attributes[123][]"
   */
  private extractAttributeId(filterType: string): string | null {
    const match = filterType.match(/attributes\[(\d+)\](?:\[\])?/)
    return match ? match[1] : null
  }
}
