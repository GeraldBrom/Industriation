import { createVueApp, mountApp, registerComponent } from '../../utils/vue'
import CatalogFiltersBar from '../components/catalog-filters/CatalogFiltersBar.vue'

/**
 * Сервис инициализации фильтров каталога
 */
export class CatalogFiltersInitializer {
  private mountedApps: Map<string, any> = new Map()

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
    
    // Устанавливаем ID если его нет
    if (!element.id) {
      element.id = elementId
    }

    // Данные из data-атрибутов теперь читаются внутри Vue компонента

    // Создаем и монтируем Vue приложение
    const app = createVueApp()
    registerComponent(app, 'CatalogFiltersBar', CatalogFiltersBar)
    
    // Устанавливаем содержимое элемента
    element.innerHTML = '<CatalogFiltersBar />'

    const mountedApp = mountApp(app, `#${elementId}`) ? app : null
    this.mountedApps.set(elementId, mountedApp)
  }

  /**
   * Переинициализирует все фильтры
   */
  async reinitialize(): Promise<void> {
    await this.cleanup()
    await this.initialize()
  }

  /**
   * Очищает все смонтированные приложения
   */
  async cleanup(): Promise<void> {
    for (const [elementId, app] of this.mountedApps) {
      try {
        if (app && typeof app.unmount === 'function') {
          app.unmount()
        }
      } catch (error) {
        console.error(`Ошибка при размонтировании приложения ${elementId}:`, error)
      }
    }
    
    this.mountedApps.clear()
  }

  /**
   * Обновляет фильтры для конкретного элемента
   */
  async updateFilters(elementId: string, newFilters: any[]): Promise<void> {
    const app = this.mountedApps.get(elementId)
    
    if (app && app._instance) {
      try {
        // Переинициализируем компонент при необходимости
        console.log(`Обновление фильтров для элемента ${elementId}`, newFilters)
      } catch (error) {
        console.error(`Ошибка обновления фильтров для элемента ${elementId}:`, error)
      }
    }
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
