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
      
      // Инициализируем обработчик истории браузера
      this.initializeHistoryHandling()
      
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
      console.log('🔥 Применяем фильтры для категории:', categorySlug)
      console.log('🔥 Активные фильтры:', filtersComposable.activeFilters.value)
      
      // Показываем индикатор загрузки
      this.showLoadingState(elementId, true)
      
      // Применяем фильтры через composable
      const result = await filtersComposable.applyFilters(categorySlug)
      
      console.log('🔥 Получен результат AJAX запроса:', result)
      console.log('🔥 Продукты в результате:', result.products)
      console.log('🔥 Пагинация:', result.pagination)
      
      // Обновляем DOM с новыми товарами
      await this.updateProductsDOM(elementId, result.products, result.pagination)
      
      // Обновляем URL с новыми параметрами фильтров
      this.updateUrlWithFilters(categorySlug, filtersComposable.activeFilters.value)
      
      console.log('✅ Фильтры успешно применены, товары обновлены')
      
    } catch (error) {
      console.error('❌ Ошибка при применении фильтров:', error)
      this.showErrorMessage(elementId, 'Не удалось применить фильтры')
    } finally {
      // Скрываем индикатор загрузки
      this.showLoadingState(elementId, false)
    }
  }

  /**
   * Обновляет DOM с новыми товарами
   * Backend теперь возвращает полную HTML структуру с компонентами
   */
  private async updateProductsDOM(elementId: string, products: any[], pagination?: any): Promise<void> {
    // Находим основной контейнер с товарами
    const mainProductsContainer = document.querySelector('.catalog-page__products-container')
    
    if (!mainProductsContainer) {
      console.warn('Не найден основной контейнер для обновления товаров')
      return
    }

    console.log('🔥 Найден основной контейнер товаров:', mainProductsContainer.className)

    // Если сервер вернул готовый HTML (из CatalogWebController)
    if (products.length > 0 && products[0].html) {
      console.log('🔥 Обновляем с полной HTML структурой от сервера')
      mainProductsContainer.innerHTML = products[0].html
    } else if (Array.isArray(products) && products.length > 0) {
      // Если это обычный массив товаров, генерируем простую структуру
      console.log('🔥 Генерируем HTML из массива товаров')
      const productsHTML = await this.renderProductsHTML(products)
      mainProductsContainer.innerHTML = `<div class="catalog-products-grid">${productsHTML}</div>`
    } else {
      // Пустые результаты
      console.log('🔥 Пустые результаты - показываем заглушку')
      mainProductsContainer.innerHTML = '<div class="empty-state">Товары не найдены</div>'
    }

    // Обновляем пагинацию если есть
    if (pagination) {
      this.updatePagination(pagination)
    }

    console.log('✅ DOM товаров успешно обновлен')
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
      overlay.innerHTML = `
        <div class="spinner">
          <svg width="20" height="20" viewBox="0 0 21 21" fill="none" xmlns="http://www.w3.org/2000/svg" class="loading-icon">
            <path d="M17.3 10.5C17.9627 10.5 18.5092 11.0402 18.4102 11.6955C18.3136 12.3348 18.1396 12.9614 17.891 13.5615C17.489 14.5321 16.8997 15.414 16.1569 16.1569C15.414 16.8997 14.5321 17.489 13.5615 17.891C12.9614 18.1396 12.3348 18.3136 11.6955 18.4102C11.0402 18.5092 10.5 17.9627 10.5 17.3C10.5 16.6373 11.0433 16.1129 11.6908 15.9719C12.0157 15.9012 12.3344 15.8016 12.643 15.6737C13.3224 15.3923 13.9398 14.9798 14.4598 14.4598C14.9798 13.9398 15.3923 13.3225 15.6737 12.643C15.8016 12.3344 15.9012 12.0157 15.9719 11.6908C16.1129 11.0433 16.6373 10.5 17.3 10.5Z" fill="#2563eb"/>
          </svg>
          <span>Загрузка...</span>
        </div>
      `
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
   * Обновляет пагинацию и сбрасывает автопагинацию
   */
  private updatePagination(pagination: any): void {
    console.log('🔄 Обновление пагинации:', pagination)
    
    // Сбрасываем автопагинацию при изменении фильтров
    this.resetAutoPagination(pagination)
  }

  /**
   * Сбрасывает автопагинацию и перезапускает ее с новыми данными
   */
  private resetAutoPagination(pagination: any): void {
    // Обновляем глобальные переменные пагинации
    if (typeof window !== 'undefined') {
      // Сбрасываем состояние пагинации
      (window as any).catalogPagination = {
        currentPage: pagination?.currentPage || 1,
        hasMorePages: pagination?.hasMorePages || false,
        isLoading: false,
        callUsComponentShown: !!document.getElementById('call-us-catalog-container')
      }
      
      console.log('🔄 Состояние пагинации сброшено:', (window as any).catalogPagination)
      
      // Переинициализируем наблюдение за скроллом
      this.reinitializeScrollObserver()
    }
  }

  /**
   * Переинициализирует наблюдение за скроллом для автопагинации
   */
  private reinitializeScrollObserver(): void {
    // Отправляем кастомное событие для переинициализации пагинации
    const event = new CustomEvent('catalog:pagination:reset', {
      detail: {
        fromFilters: true
      }
    })
    document.dispatchEvent(event)
    console.log('🔄 Отправлено событие переинициализации пагинации')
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

  /**
   * Обновляет URL с текущими параметрами фильтров
   */
  private updateUrlWithFilters(categorySlug: string, activeFilters: any): void {
    const url = new URL(window.location.href)
    const searchParams = new URLSearchParams()

    // Сохраняем текущую страницу если есть
    if (url.searchParams.get('page')) {
      searchParams.set('page', '1') // Сбрасываем на первую страницу при изменении фильтров
    }

    // Производители
    if (activeFilters.manufacturers && activeFilters.manufacturers.length > 0) {
      activeFilters.manufacturers.forEach((manufacturerId: string | number) => {
        searchParams.append('manufacturers[]', String(manufacturerId))
      })
    }

    // Атрибуты в прозрачном формате
    if (activeFilters.attributes && Object.keys(activeFilters.attributes).length > 0) {
      Object.entries(activeFilters.attributes).forEach(([attributeId, values]) => {
        if (Array.isArray(values) && values.length > 0) {
          values.forEach((value: string | number) => {
            searchParams.append(`attributes[${attributeId}][]`, String(value))
          })
        }
      })
    }

    // Категории
    if (activeFilters.categories && activeFilters.categories.length > 0) {
      activeFilters.categories.forEach((categoryId: string | number) => {
        searchParams.append('categories[]', String(categoryId))
      })
    }

    // Цена
    if (activeFilters.price) {
      if (activeFilters.price.min !== undefined && activeFilters.price.min !== null) {
        searchParams.set('price_from', String(activeFilters.price.min))
      }
      if (activeFilters.price.max !== undefined && activeFilters.price.max !== null) {
        searchParams.set('price_to', String(activeFilters.price.max))
      }
    }

    // Сортировка
    if (activeFilters.sort) {
      searchParams.set('sort', activeFilters.sort)
    }

    // Обновляем URL без перезагрузки страницы
    const newUrl = `${url.origin}${url.pathname}${searchParams.toString() ? '?' + searchParams.toString() : ''}`
    
    console.log('🔗 Обновляем URL:', newUrl)
    
    try {
      // Сериализуем activeFilters в обычный объект (убираем Vue Proxy)
      const serializedFilters = JSON.parse(JSON.stringify(activeFilters))
      
      window.history.pushState(
        { filters: serializedFilters, categorySlug }, 
        '', 
        newUrl
      )
    } catch (error) {
      console.warn('Не удалось обновить URL:', error)
    }
  }

  /**
   * Обработчик события "назад" в браузере
   */
  private handlePopState = (event: PopStateEvent) => {
    console.log('🔙 Обработка события "назад" браузера:', event.state)
    
    // Если есть состояние с фильтрами, восстанавливаем их
    if (event.state && event.state.filters) {
      // Найдем соответствующий инициализатор и обновим фильтры
      for (const [elementId, composable] of this.filtersComposables) {
        try {
          // Восстанавливаем состояние фильтров
          Object.assign(composable.activeFilters.value, event.state.filters)
          
          // Применяем фильтры
          this.applyFiltersNow(elementId, event.state.categorySlug || '')
          break
        } catch (error) {
          console.error('Ошибка при восстановлении фильтров из истории:', error)
        }
      }
    } else {
      // Если нет состояния, перезагружаем страницу
      window.location.reload()
    }
  }

  /**
   * Инициализирует обработчик истории браузера
   */
  private initializeHistoryHandling(): void {
    // Добавляем обработчик только один раз
    if (!window.catalogFiltersHistoryInitialized) {
      window.addEventListener('popstate', this.handlePopState)
      window.catalogFiltersHistoryInitialized = true
      console.log('🔗 Инициализирован обработчик истории браузера для фильтров')
    }
  }
}

// Создаем единственный экземпляр
export const catalogFiltersInitializer = new CatalogFiltersInitializer()

// Экспортируем для использования в глобальном инициализаторе
export default catalogFiltersInitializer
