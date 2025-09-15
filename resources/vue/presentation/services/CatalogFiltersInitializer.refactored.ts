import { useCatalogFilters } from '../../composables/useCatalogFilters'
import { FilterEventHandlers } from './FilterEventHandlers'
import { FilterUrlManager } from './FilterUrlManager'
import { FilterDomUpdater } from './FilterDomUpdater'
import { FilterProductUpdater } from './FilterProductUpdater'

/**
 * Рефакторенный сервис инициализации фильтров каталога
 * Разделен на специализированные сервисы по принципу единственной ответственности
 */
export class CatalogFiltersInitializer {
  private mountedApps: Map<string, any> = new Map()
  private filtersComposables: Map<string, ReturnType<typeof useCatalogFilters>> = new Map()
  private debounceTimers: Map<string, NodeJS.Timeout> = new Map()
  private eventHandlers: Map<string, FilterEventHandlers> = new Map()
  private urlManagers: Map<string, FilterUrlManager> = new Map()
  private domUpdaters: Map<string, FilterDomUpdater> = new Map()
  private productUpdater = new FilterProductUpdater()

  /**
   * Инициализирует все экземпляры фильтров каталога на странице
   */
  async initialize(): Promise<void> {
    const filterElements = document.querySelectorAll('[data-vue-catalog-filters]')

    if (filterElements.length === 0) {
      return
    }

    const initPromises = Array.from(filterElements).map(async (element) => {
      try {
        await this.initializeFilterElement(element as HTMLElement)
      } catch (error) {
        console.error('Ошибка инициализации фильтров каталога:', error)
      }
    })

    await Promise.all(initPromises)
  }

  /**
   * Инициализирует отдельный элемент фильтров
   */
  private async initializeFilterElement(element: HTMLElement): Promise<void> {
    const elementId = element.id || `catalog-filters-${Date.now()}-${Math.random()}`

    if (!element.id) {
      element.id = elementId
    }

    const categorySlug = element.dataset.categorySlug || ''
    const filtersData = element.dataset.filtersData ? JSON.parse(element.dataset.filtersData) : []

    const filtersContainer = element.querySelector('.catalog-filters')
    if (!filtersContainer) {
      console.warn('Контейнер фильтров не найден в элементе:', element)
      return
    }

    if (filtersContainer.hasAttribute('data-vue-initialized')) {
      return
    }

    filtersContainer.setAttribute('data-vue-initialized', 'true')

    // Создаем composable
    const filtersComposable = useCatalogFilters(categorySlug)
    this.filtersComposables.set(elementId, filtersComposable)

    // Создаем специализированные сервисы
    const urlManager = new FilterUrlManager(filtersComposable)
    const domUpdater = new FilterDomUpdater(filtersContainer)
    const eventHandlers = new FilterEventHandlers(
      filtersContainer,
      filtersComposable,
      elementId,
      categorySlug,
      this.handleFiltersChange.bind(this)
    )

    // Сохраняем ссылки на сервисы
    this.urlManagers.set(elementId, urlManager)
    this.domUpdaters.set(elementId, domUpdater)
    this.eventHandlers.set(elementId, eventHandlers)

    // Устанавливаем начальные фильтры
    if (filtersData.length > 0) {
      filtersComposable.setInitialFilters(filtersData)
    }

    // Парсим и предустанавливаем фильтры из URL
    await this.parseAndApplyUrlFilters(elementId)

    // Подключаем обработчики событий
    eventHandlers.attachAll()

    this.mountedApps.set(elementId, { isLegacy: true, element: filtersContainer })

    // Инициализируем обработчик истории браузера
    this.initializeHistoryHandling()
  }

  /**
   * Обработчик изменения фильтров
   */
  private async handleFiltersChange(elementId: string, categorySlug: string): Promise<void> {
    // Применяем фильтры с задержкой
    await this.applyFiltersDebounced(elementId, categorySlug)
  }

  /**
   * Применяет фильтры с задержкой (debounce)
   */
  private async applyFiltersDebounced(elementId: string, categorySlug: string): Promise<void> {
    const existingTimer = this.debounceTimers.get(elementId)
    if (existingTimer) {
      clearTimeout(existingTimer)
    }

    const timer = setTimeout(async () => {
      await this.applyFiltersNow(elementId, categorySlug)
      this.debounceTimers.delete(elementId)
    }, 500)

    this.debounceTimers.set(elementId, timer)
  }

  /**
   * Применяет фильтры немедленно
   */
  private async applyFiltersNow(elementId: string, categorySlug: string): Promise<void> {
    const filtersComposable = this.filtersComposables.get(elementId)
    const urlManager = this.urlManagers.get(elementId)
    const domUpdater = this.domUpdaters.get(elementId)

    if (!filtersComposable || !urlManager || !domUpdater) {
      return
    }

    try {
      this.productUpdater.showLoadingState(elementId, true)

      // Синхронизируем состояние DOM
      this.synchronizeFiltersState(elementId)

      // Применяем фильтры
      const result = await filtersComposable.applyFilters(categorySlug)

      // Обновляем DOM с новыми товарами
      await this.productUpdater.updateProductsDOM(result.products, result.pagination)

      // Обновляем URL
      urlManager.updateUrlWithFilters(categorySlug, filtersComposable.activeFilters.value)

    } catch (error) {
      console.error('❌ Ошибка при применении фильтров:', error)
      this.productUpdater.showErrorMessage(elementId, 'Не удалось применить фильтры')
    } finally {
      this.productUpdater.showLoadingState(elementId, false)
    }
  }

  /**
   * Синхронизирует состояние между URL, активными фильтрами и DOM
   */
  private synchronizeFiltersState(elementId: string): void {
    const filtersComposable = this.filtersComposables.get(elementId)
    const urlManager = this.urlManagers.get(elementId)
    const domUpdater = this.domUpdaters.get(elementId)

    if (!filtersComposable || !urlManager || !domUpdater) return

    const urlFilters = urlManager.parseUrlFilters()
    const activeFilters = filtersComposable.activeFilters.value

    const inconsistencies = this.findFilterInconsistencies(urlFilters, activeFilters)

    if (inconsistencies.length > 0) {
      console.warn('⚠️ Обнаружены несоответствия в фильтрах:', inconsistencies)
      domUpdater.syncDomWithActiveFilters(activeFilters)
    }
  }

  /**
   * Парсит URL параметры и предустанавливает фильтры
   */
  private async parseAndApplyUrlFilters(elementId: string): Promise<void> {
    const filtersComposable = this.filtersComposables.get(elementId)
    const urlManager = this.urlManagers.get(elementId)
    const domUpdater = this.domUpdaters.get(elementId)

    if (!filtersComposable || !urlManager || !domUpdater) return

    try {
      const urlFilters = urlManager.parseUrlFilters()

      if (Object.keys(urlFilters).length === 0 || urlManager.isFiltersEmpty(urlFilters)) {
        domUpdater.resetAllFilters()
        filtersComposable.clearAllFilters()
        return
      }

      // Обновляем состояние composable
      urlManager.applyUrlFiltersToComposable(urlFilters)

      // Предустанавливаем состояния чекбоксов в DOM
      domUpdater.presetFilterCheckboxes(urlFilters)

      // Обновляем состояние кнопок
      domUpdater.updateFilterButtonsState(urlFilters)

    } catch (error) {
      console.error('❌ Ошибка при парсинге фильтров из URL:', error)
    }
  }

  /**
   * Инициализирует обработчик истории браузера
   */
  private initializeHistoryHandling(): void {
    const windowWithFlag = window as any
    if (!windowWithFlag.catalogFiltersHistoryInitialized) {
      window.addEventListener('popstate', this.handlePopState.bind(this))
      windowWithFlag.catalogFiltersHistoryInitialized = true
    }
  }

  /**
   * Обработчик события "назад" в браузере
   */
  private handlePopState(event: PopStateEvent): void {
    if (event.state && event.state.filters) {
      for (const [elementId, composable] of this.filtersComposables) {
        try {
          Object.assign(composable.activeFilters.value, event.state.filters)
          this.applyFiltersNow(elementId, event.state.categorySlug || '')
          break
        } catch (error) {
          console.error('Ошибка при восстановлении фильтров из истории:', error)
        }
      }
    } else {
      window.location.reload()
    }
  }

  /**
   * Находит несоответствия между двумя наборами фильтров
   */
  private findFilterInconsistencies(filters1: any, filters2: any): string[] {
    const issues: string[] = []

    if (!this.arraysEqual(filters1.manufacturers || [], filters2.manufacturers || [])) {
      issues.push('Несоответствие в производителях')
    }

    if (!this.arraysEqual(filters1.categories || [], filters2.categories || [])) {
      issues.push('Несоответствие в категориях')
    }

    const attrs1 = filters1.attributes || {}
    const attrs2 = filters2.attributes || {}
    const allAttrIds = [...new Set([...Object.keys(attrs1), ...Object.keys(attrs2)])]

    for (const attrId of allAttrIds) {
      if (!this.arraysEqual(attrs1[attrId] || [], attrs2[attrId] || [])) {
        issues.push(`Несоответствие в атрибуте ${attrId}`)
      }
    }

    return issues
  }

  /**
   * Сравнивает два массива (порядок не важен)
   */
  private arraysEqual(arr1: any[], arr2: any[]): boolean {
    if (arr1.length !== arr2.length) return false
    const sorted1 = [...arr1].sort()
    const sorted2 = [...arr2].sort()
    return sorted1.every((val, index) => val === sorted2[index])
  }

  /**
   * Переинициализирует все фильтры
   */
  async reinitialize(): Promise<void> {
    await this.cleanup()
    await this.initialize()
  }

  /**
   * Очищает все смонтированные приложения и сервисы
   */
  async cleanup(): Promise<void> {
    // Очищаем все таймеры debounce
    for (const [elementId, timer] of this.debounceTimers) {
      clearTimeout(timer)
    }
    this.debounceTimers.clear()

    // Очищаем сервисы
    for (const [elementId, eventHandler] of this.eventHandlers) {
      eventHandler.cleanup()
    }
    this.eventHandlers.clear()

    for (const [elementId, urlManager] of this.urlManagers) {
      urlManager.cleanup()
    }
    this.urlManagers.clear()

    // Очищаем приложения
    for (const [elementId, app] of this.mountedApps) {
      try {
        if (app && typeof app === 'object') {
          if (typeof app.unmount === 'function') {
            app.unmount()
          } else if (app.isLegacy && app.element) {
            const element = app.element as Element
            element.removeAttribute('data-vue-initialized')
          }
        }
      } catch (error) {
        console.error(`Ошибка при размонтировании приложения ${elementId}:`, error)
      }
    }

    // Очищаем все коллекции
    this.mountedApps.clear()
    this.filtersComposables.clear()
    this.domUpdaters.clear()
  }

  /**
   * Получает экземпляр приложения по ID элемента
   */
  getAppInstance(elementId: string): any {
    return this.mountedApps.get(elementId)
  }

  /**
   * Проверяет, инициализированы ли фильтры для элемента
   */
  isInitialized(elementId: string): boolean {
    return this.mountedApps.has(elementId)
  }

  /**
   * Получает количество смонтированных приложений
   */
  getMountedAppsCount(): number {
    return this.mountedApps.size
  }
}

// Создаем единственный экземпляр
export const catalogFiltersInitializer = new CatalogFiltersInitializer()

// Экспортируем для использования в глобальном инициализаторе
export default catalogFiltersInitializer