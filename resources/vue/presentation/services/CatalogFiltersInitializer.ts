import { createVueApp, mountApp, registerComponent } from '../../utils/vue'
import CatalogFiltersBar from '../components/catalog-filters/CatalogFiltersBar.vue'
import { useCatalogFilters } from '../../composables/useCatalogFilters'

/**
 * Сервис инициализации фильтров каталога
 * Теперь с поддержкой AJAX обновления каталога
 */
export class CatalogFiltersInitializer {
  private mountedApps: Map<string, any> = new Map()
  private filtersComposables: Map<string, ReturnType<typeof useCatalogFilters>> = new Map()
  private debounceTimers: Map<string, NodeJS.Timeout> = new Map()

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
      
      // Создаем composable для управления состоянием фильтров
      const filtersComposable = useCatalogFilters(categorySlug)
      this.filtersComposables.set(elementId, filtersComposable)
      
      // Устанавливаем начальные фильтры из серверных данных
      if (filtersData.length > 0) {
        filtersComposable.setInitialFilters(filtersData)
      }
      
      // Добавляем обработчики событий к существующей Blade разметке
      this.attachEventListeners(filtersContainer, filtersData, categorySlug, elementId)
      this.mountedApps.set(elementId, { isLegacy: true, element: filtersContainer })
      
      console.log('Vue обработчики с AJAX функциональностью подключены к серверным фильтрам')
    } else {
      console.warn('Контейнер фильтров не найден в элементе:', element)
    }
  }

  /**
   * Подключает Vue обработчики к существующей Blade разметке
   */
  private attachEventListeners(container: Element, filtersData: any[], categorySlug: string, elementId: string): void {
    const filtersComposable = this.filtersComposables.get(elementId)
    if (!filtersComposable) {
      console.error('Не найден composable для элемента:', elementId)
      return
    }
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

    // Обработчики для чекбоксов - теперь с реальной AJAX фильтрацией
    const checkboxes = container.querySelectorAll('input[type="checkbox"]')
    checkboxes.forEach(checkbox => {
      checkbox.addEventListener('change', async (event) => {
        const target = event.target as HTMLInputElement
        console.log('Checkbox changed:', target.name, target.value, target.checked)
        
        // Обновляем состояние в composable
        if (target.checked) {
          filtersComposable.addFilterValue(target.name, target.value)
        } else {
          filtersComposable.removeFilterValue(target.name, target.value)
        }
        
        // Применяем фильтры с задержкой для избежания лишних запросов
        await this.applyFiltersDebounced(elementId, categorySlug)
      })
    })

    // Обработчики для кнопок в подвале групп атрибутов
    const clearButtons = container.querySelectorAll('.catalog-filters__clear-btn')
    clearButtons.forEach(button => {
      button.addEventListener('click', async (event) => {
        const target = event.target as HTMLElement
        const dropdown = target.closest('.catalog-filters__dropdown-menu')
        if (dropdown) {
          const checkboxes = dropdown.querySelectorAll('input[type="checkbox"]') as NodeListOf<HTMLInputElement>
          checkboxes.forEach(checkbox => {
            checkbox.checked = false
            // Удаляем значение из состояния
            filtersComposable.removeFilterValue(checkbox.name, checkbox.value)
          })
          console.log('Все фильтры очищены')
          
          // Применяем изменения
          await this.applyFiltersNow(elementId, categorySlug)
        }
      })
    })

    const applyButtons = container.querySelectorAll('.catalog-filters__apply-btn')
    applyButtons.forEach(button => {
      button.addEventListener('click', async (event) => {
        const target = event.target as HTMLElement
        const dropdown = target.closest('.catalog-filters__dropdown')
        if (dropdown) {
          dropdown.classList.remove('active')
          console.log('Фильтры применены')
          
          // Применяем фильтры немедленно
          await this.applyFiltersNow(elementId, categorySlug)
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
   * Применяет фильтры с задержкой (debounce)
   */
  private async applyFiltersDebounced(elementId: string, categorySlug: string): Promise<void> {
    // Очищаем предыдущий таймер если есть
    const existingTimer = this.debounceTimers.get(elementId)
    if (existingTimer) {
      clearTimeout(existingTimer)
    }

    // Устанавливаем новый таймер
    const timer = setTimeout(async () => {
      await this.applyFiltersNow(elementId, categorySlug)
    }, 500) // 500ms задержка

    this.debounceTimers.set(elementId, timer)
  }

  /**
   * Применяет фильтры немедленно
   */
  private async applyFiltersNow(elementId: string, categorySlug: string): Promise<void> {
    const filtersComposable = this.filtersComposables.get(elementId)
    if (!filtersComposable) {
      console.error('Не найден composable для применения фильтров:', elementId)
      return
    }

    try {
      console.log('Применяем фильтры для категории:', categorySlug)
      
      // Показываем индикатор загрузки
      this.showLoadingState(elementId, true)
      
      // Применяем фильтры через composable
      const result = await filtersComposable.applyFilters(categorySlug)
      
      // Обновляем DOM с новыми товарами
      await this.updateProductsDOM(elementId, result.products, result.pagination)
      
      console.log('Фильтры успешно применены, товары обновлены')
      
    } catch (error) {
      console.error('Ошибка при применении фильтров:', error)
      this.showErrorMessage(elementId, 'Не удалось применить фильтры')
    } finally {
      // Скрываем индикатор загрузки
      this.showLoadingState(elementId, false)
    }
  }

  /**
   * Обновляет DOM с новыми товарами
   */
  private async updateProductsDOM(elementId: string, products: any[], pagination?: any): Promise<void> {
    // Находим контейнер с товарами на странице
    const productsContainer = document.querySelector('.catalog-page__products-container .products-grid') ||
                              document.querySelector('.products-grid') ||
                              document.querySelector('[data-products-container]')

    if (!productsContainer) {
      console.warn('Не найден контейнер для обновления товаров')
      return
    }

    // Если сервер вернул готовый HTML (из CatalogWebController)
    if (products.length > 0 && products[0].html) {
      productsContainer.innerHTML = products[0].html
    } else if (Array.isArray(products) && products.length > 0) {
      // Если это обычный массив товаров, генерируем HTML
      const productsHTML = await this.renderProductsHTML(products)
      productsContainer.innerHTML = productsHTML
    } else {
      // Пустые результаты
      productsContainer.innerHTML = '<div class="empty-state">Товары не найдены</div>'
    }

    // Обновляем пагинацию если есть
    if (pagination) {
      this.updatePagination(pagination)
    }
  }

  /**
   * Генерирует HTML для товаров
   */
  private async renderProductsHTML(products: any[]): Promise<string> {
    // Простая генерация HTML для товаров
    // В реальном проекте может использоваться более сложная логика или шаблоны
    return products.map(product => `
      <div class="product-card" data-product-id="${product.id}">
        <div class="product-card__image">
          <img src="${product.image || '/assets/images/product-placeholder.jpg'}" alt="${product.name}" loading="lazy">
        </div>
        <div class="product-card__info">
          <h3 class="product-card__name">${product.name}</h3>
          <div class="product-card__price">${product.price ? product.price + ' ₽' : 'Цена по запросу'}</div>
          <div class="product-card__sku">Артикул: ${product.sku || 'N/A'}</div>
        </div>
      </div>
    `).join('')
  }

  /**
   * Показывает/скрывает индикатор загрузки
   */
  private showLoadingState(elementId: string, show: boolean): void {
    const element = document.getElementById(elementId)
    if (!element) return

    if (show) {
      element.classList.add('loading')
      // Добавляем overlay с индикатором загрузки
      const overlay = document.createElement('div')
      overlay.className = 'catalog-filters-loading-overlay'
      overlay.innerHTML = '<div class="spinner">Загрузка...</div>'
      element.appendChild(overlay)
    } else {
      element.classList.remove('loading')
      // Удаляем overlay
      const overlay = element.querySelector('.catalog-filters-loading-overlay')
      if (overlay) {
        overlay.remove()
      }
    }
  }

  /**
   * Показывает сообщение об ошибке
   */
  private showErrorMessage(elementId: string, message: string): void {
    // Простое уведомление об ошибке
    console.error(`Ошибка в элементе ${elementId}:`, message)
    // TODO: Добавить красивое уведомление пользователю
  }

  /**
   * Обновляет пагинацию
   */
  private updatePagination(pagination: any): void {
    const paginationContainer = document.querySelector('.pagination')
    if (!paginationContainer) return

    // TODO: Реализовать обновление пагинации
    console.log('Обновление пагинации:', pagination)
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
    // Очищаем все таймеры debounce
    for (const [elementId, timer] of this.debounceTimers) {
      clearTimeout(timer)
    }
    this.debounceTimers.clear()
    
    // Очищаем приложения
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
    
    // Очищаем все коллекции
    this.mountedApps.clear()
    this.filtersComposables.clear()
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
