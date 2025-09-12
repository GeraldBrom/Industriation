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

    // Читаем данные из data-атрибутов
    const categorySlug = element.dataset.categorySlug || ''
    const filtersData = element.dataset.filtersData ? JSON.parse(element.dataset.filtersData) : []
    
    // Найдем контейнер с фильтрами внутри элемента
    const filtersContainer = element.querySelector('.catalog-filters')
    if (filtersContainer) {
      // Проверяем, не инициализировано ли уже Vue на этом элементе
      if (filtersContainer.hasAttribute('data-vue-initialized')) {
        console.log('Vue фильтры уже инициализированы для этого элемента')
        return
      }

      // Помечаем как инициализированное
      filtersContainer.setAttribute('data-vue-initialized', 'true')
      
      // Добавляем обработчики событий к существующей Blade разметке
      this.attachEventListeners(filtersContainer, filtersData, categorySlug)
      this.mountedApps.set(elementId, { isLegacy: true, element: filtersContainer })
      
      console.log('Vue обработчики подключены к серверным фильтрам')
    } else {
      console.warn('Контейнер фильтров не найден в элементе:', element)
    }
  }

  /**
   * Подключает Vue обработчики к существующей Blade разметке
   */
  private attachEventListeners(container: Element, filtersData: any[], categorySlug: string): void {
    // Обработчики кликов для кнопок фильтров
    const filterButtons = container.querySelectorAll('.catalog-filters__button--dropdown')
    filterButtons.forEach(button => {
      button.addEventListener('click', (event) => {
        const target = event.currentTarget as HTMLElement
        const dropdown = target.closest('.catalog-filters__dropdown')
        
        if (dropdown) {
          // Закрываем все остальные dropdown
          const allDropdowns = container.querySelectorAll('.catalog-filters__dropdown')
          allDropdowns.forEach(dd => {
            if (dd !== dropdown) {
              dd.classList.remove('active')
            }
          })
          
          // Переключаем текущий dropdown
          dropdown.classList.toggle('active')
        }
      })
    })

    // Обработчик клика вне dropdown для закрытия
    document.addEventListener('click', (event) => {
      const target = event.target as HTMLElement
      if (!target.closest('.catalog-filters__dropdown')) {
        const allDropdowns = container.querySelectorAll('.catalog-filters__dropdown')
        allDropdowns.forEach(dropdown => {
          dropdown.classList.remove('active')
        })
      }
    })

    // Обработчики для чекбоксов
    const checkboxes = container.querySelectorAll('input[type="checkbox"]')
    checkboxes.forEach(checkbox => {
      checkbox.addEventListener('change', (event) => {
        const target = event.target as HTMLInputElement
        console.log('Checkbox changed:', target.name, target.value, target.checked)
        // Здесь можно добавить логику применения фильтров
      })
    })

    // Обработчики для кнопок в подвале групп атрибутов
    const clearButtons = container.querySelectorAll('.catalog-filters__clear-btn')
    clearButtons.forEach(button => {
      button.addEventListener('click', (event) => {
        const target = event.target as HTMLElement
        const dropdown = target.closest('.catalog-filters__dropdown-menu')
        if (dropdown) {
          const checkboxes = dropdown.querySelectorAll('input[type="checkbox"]') as NodeListOf<HTMLInputElement>
          checkboxes.forEach(checkbox => {
            checkbox.checked = false
          })
          console.log('Все фильтры очищены')
        }
      })
    })

    const applyButtons = container.querySelectorAll('.catalog-filters__apply-btn')
    applyButtons.forEach(button => {
      button.addEventListener('click', (event) => {
        const target = event.target as HTMLElement
        const dropdown = target.closest('.catalog-filters__dropdown')
        if (dropdown) {
          dropdown.classList.remove('active')
          console.log('Фильтры применены')
        }
      })
    })

    // Обработчики переключения атрибутов в двухколоночной структуре
    const attributeItems = container.querySelectorAll('.catalog-filters__attribute-item')
    attributeItems.forEach(item => {
      item.addEventListener('click', (event) => {
        const target = event.target as HTMLElement
        const attributeButton = target.closest('.catalog-filters__attribute-item') as HTMLElement
        const filterId = attributeButton.dataset.attributeFilterId
        
        if (filterId) {
          console.log('Переключение на атрибут с filter_id:', filterId)
          
          // Убираем активный класс у всех атрибутов в этой группе  
          const parentDropdown = attributeButton.closest('.catalog-filters__dropdown')
          if (parentDropdown) {
            const allAttributes = parentDropdown.querySelectorAll('.catalog-filters__attribute-item')
            allAttributes.forEach(attr => attr.classList.remove('active'))
            
            // Добавляем активный класс текущему атрибуту
            attributeButton.classList.add('active')
            
            // Показываем соответствующую панель значений
            const allValuesPanels = parentDropdown.querySelectorAll('.catalog-filters__values-panel')
            allValuesPanels.forEach(panel => panel.classList.remove('active'))
            
            // Ищем именно панель значений, а не элемент атрибута
            const targetPanel = parentDropdown.querySelector(`.catalog-filters__values-panel[data-attribute-filter-id="${filterId}"]`)
            if (targetPanel) {
              targetPanel.classList.add('active')
              console.log('Панель значений активирована для фильтра:', filterId)
            } else {
              console.warn('Панель значений не найдена для фильтра:', filterId)
            }
          }
        }
      })
    })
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
        if (app && typeof app === 'object') {
          if (typeof app.unmount === 'function') {
            // Полноценное Vue приложение
            app.unmount()
          } else if (app.isLegacy && app.element) {
            // Legacy подход с обработчиками событий
            const element = app.element as Element
            element.removeAttribute('data-vue-initialized')
            console.log(`Очищены обработчики для элемента ${elementId}`)
          }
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
