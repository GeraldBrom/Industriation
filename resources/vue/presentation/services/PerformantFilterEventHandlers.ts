import type { useCatalogFilters } from '../../composables/useCatalogFilters'
import { OptimizedEventManager } from './OptimizedEventManager'

/**
 * Производительная версия обработчиков событий фильтров
 * Использует делегирование событий и оптимизированные обработчики
 */
export class PerformantFilterEventHandlers {
  private eventManager = new OptimizedEventManager()

  constructor(
    private container: Element,
    private composable: ReturnType<typeof useCatalogFilters>,
    private elementId: string,
    private categorySlug: string,
    private onFiltersChange: (elementId: string, categorySlug: string) => Promise<void>
  ) {}

  /**
   * Подключает все обработчики событий с оптимизациями
   */
  attachAll(): void {
    this.attachDropdownHandlers()
    this.attachCheckboxHandlers()
    this.attachButtonHandlers()
    this.attachAttributeNavigationHandlers()
    this.attachGlobalClickHandler()
  }

  /**
   * Оптимизированные обработчики для dropdown кнопок с делегированием
   */
  private attachDropdownHandlers(): void {
    this.eventManager.addDelegatedEventListener(
      this.container,
      '.catalog-filters__button--dropdown',
      'click',
      this.handleDropdownToggle.bind(this),
      { passive: true }
    )
  }

  /**
   * Оптимизированные обработчики для чекбоксов с debouncing
   */
  private attachCheckboxHandlers(): void {
    this.eventManager.addDelegatedEventListener(
      this.container,
      'input[type="checkbox"]',
      'change',
      this.handleCheckboxChange.bind(this)
    )
  }

  /**
   * Обработчики для кнопок с делегированием
   */
  private attachButtonHandlers(): void {
    // Кнопки очистки
    this.eventManager.addDelegatedEventListener(
      this.container,
      '.catalog-filters__clear-btn',
      'click',
      this.handleClearButton.bind(this),
      { passive: true }
    )

    // Кнопки применения
    this.eventManager.addDelegatedEventListener(
      this.container,
      '.catalog-filters__apply-btn',
      'click',
      this.handleApplyButton.bind(this),
      { passive: true }
    )
  }

  /**
   * Обработчики для навигации по атрибутам с делегированием
   */
  private attachAttributeNavigationHandlers(): void {
    this.eventManager.addDelegatedEventListener(
      this.container,
      '.catalog-filters__attribute-item',
      'click',
      this.handleAttributeSwitch.bind(this),
      { passive: true }
    )
  }

  /**
   * Глобальный обработчик клика с throttling
   */
  private attachGlobalClickHandler(): void {
    this.eventManager.addThrottledEventListener(
      document,
      'click',
      this.handleGlobalClick.bind(this),
      100,
      { passive: true }
    )
  }

  /**
   * Обработчик переключения dropdown
   */
  private handleDropdownToggle(event: Event, target: Element): void {
    event.preventDefault()

    const dropdown = target.closest('.catalog-filters__dropdown')
    if (!dropdown) return

    // Используем requestAnimationFrame для плавности
    requestAnimationFrame(() => {
      this.toggleDropdownState(dropdown)
    })
  }

  /**
   * Оптимизированное переключение состояния dropdown
   */
  private toggleDropdownState(dropdown: Element): void {
    const isActive = dropdown.classList.contains('active')

    // Батчевое обновление классов
    const allDropdowns = this.container.querySelectorAll('.catalog-filters__dropdown')
    const updates: Array<{element: Element, action: 'add' | 'remove'}> = []

    allDropdowns.forEach(dd => {
      if (dd !== dropdown && dd.classList.contains('active')) {
        updates.push({element: dd, action: 'remove'})
      }
    })

    if (isActive) {
      updates.push({element: dropdown, action: 'remove'})
    } else {
      updates.push({element: dropdown, action: 'add'})
    }

    // Применяем все изменения одновременно
    updates.forEach(({element, action}) => {
      if (action === 'add') {
        element.classList.add('active')
      } else {
        element.classList.remove('active')
      }
    })
  }

  /**
   * Оптимизированный обработчик изменения чекбокса
   */
  private async handleCheckboxChange(event: Event, target: Element): Promise<void> {
    const checkbox = target as HTMLInputElement

    // Оптимизированная логика обновления состояния
    const value = checkbox.value
    const name = checkbox.name
    const isChecked = checkbox.checked

    // Быстрая проверка и обновление состояния
    if (isChecked) {
      if (!this.isFilterValueAlreadyActive(name, value)) {
        this.composable.addFilterValue(name, value)
      }
    } else {
      this.removeFilterValueOptimized(name, value)
    }

    // Обновляем UI немедленно для лучшего UX
    this.updateFilterUIOptimized(checkbox)

    // Применяем фильтры с дополнительной задержкой
    await this.onFiltersChange(this.elementId, this.categorySlug)
  }

  /**
   * Оптимизированное обновление UI
   */
  private updateFilterUIOptimized(checkbox: HTMLInputElement): void {
    requestAnimationFrame(() => {
      if (checkbox.name === 'manufacturers[]') {
        this.updateManufacturerButtonOptimized()
      } else if (checkbox.name.startsWith('attributes[')) {
        this.updateAttributeGroupButtonOptimized(checkbox)
      }
    })
  }

  /**
   * Обработчик кнопки очистки
   */
  private async handleClearButton(event: Event, target: Element): Promise<void> {
    const dropdown = target.closest('.catalog-filters__dropdown-menu')
    if (!dropdown) return

    // Оптимизированная очистка чекбоксов
    const checkboxes = dropdown.querySelectorAll('input[type="checkbox"]:checked') as NodeListOf<HTMLInputElement>

    // Батчевое обновление состояния
    const updates: Array<{name: string, value: string}> = []

    checkboxes.forEach(checkbox => {
      updates.push({name: checkbox.name, value: checkbox.value})
      checkbox.checked = false
    })

    // Применяем все изменения к состоянию одновременно
    updates.forEach(({name, value}) => {
      this.removeFilterValueOptimized(name, value)
    })

    await this.onFiltersChange(this.elementId, this.categorySlug)
  }

  /**
   * Обработчик кнопки применения
   */
  private async handleApplyButton(event: Event, target: Element): Promise<void> {
    const dropdown = target.closest('.catalog-filters__dropdown')
    if (!dropdown) return

    dropdown.classList.remove('active')
    await this.onFiltersChange(this.elementId, this.categorySlug)
  }

  /**
   * Обработчик переключения атрибутов
   */
  private handleAttributeSwitch(event: Event, target: Element): void {
    const attributeButton = target.closest('.catalog-filters__attribute-item') as HTMLElement
    const filterId = attributeButton?.dataset.attributeFilterId

    if (!filterId) return

    // Оптимизированное переключение с использованием DocumentFragment
    requestAnimationFrame(() => {
      this.switchAttributeOptimized(attributeButton, filterId)
    })
  }

  /**
   * Оптимизированное переключение атрибутов
   */
  private switchAttributeOptimized(attributeButton: HTMLElement, filterId: string): void {
    const parentDropdown = attributeButton.closest('.catalog-filters__dropdown')
    if (!parentDropdown) return

    // Батчевое обновление классов
    const allAttributes = parentDropdown.querySelectorAll('.catalog-filters__attribute-item')
    const allValuesPanels = parentDropdown.querySelectorAll('.catalog-filters__values-panel')

    // Убираем активные классы
    allAttributes.forEach(attr => attr.classList.remove('active'))
    allValuesPanels.forEach(panel => panel.classList.remove('active'))

    // Добавляем активные классы
    attributeButton.classList.add('active')

    const targetPanel = parentDropdown.querySelector(
      `.catalog-filters__values-panel[data-attribute-filter-id="${filterId}"]`
    )
    if (targetPanel) {
      targetPanel.classList.add('active')
    }
  }

  /**
   * Глобальный обработчик клика
   */
  private handleGlobalClick(event: Event): void {
    const target = event.target as HTMLElement

    if (!target.closest('.catalog-filters__dropdown')) {
      // Оптимизированное закрытие dropdown
      this.closeAllDropdownsOptimized()
    }
  }

  /**
   * Оптимизированное закрытие всех dropdown
   */
  private closeAllDropdownsOptimized(): void {
    const activeDropdowns = this.container.querySelectorAll('.catalog-filters__dropdown.active')

    if (activeDropdowns.length > 0) {
      requestAnimationFrame(() => {
        activeDropdowns.forEach(dropdown => {
          dropdown.classList.remove('active')
        })
      })
    }
  }

  /**
   * Оптимизированная проверка активности значения фильтра
   */
  private isFilterValueAlreadyActive(filterName: string, value: string): boolean {
    const activeFilters = this.composable.activeFilters.value
    const normalizedFilterName = filterName.replace(/\[\]$/, '')

    switch (normalizedFilterName) {
      case 'manufacturers':
        return activeFilters.manufacturers?.includes(Number(value)) ?? false
      case 'categories':
        return activeFilters.categories?.includes(Number(value)) ?? false
      default:
        if (filterName.startsWith('attributes[')) {
          const match = filterName.match(/attributes\[(\d+)\]/)
          if (match) {
            const attributeId = match[1]
            return activeFilters.attributes?.[attributeId]?.includes(value) ?? false
          }
        }
        return false
    }
  }

  /**
   * Оптимизированное удаление значения фильтра
   */
  private removeFilterValueOptimized(filterName: string, value: string): void {
    // Используем метод composable, который уже оптимизирован
    this.composable.removeFilterValue(filterName, value)
  }

  /**
   * Оптимизированное обновление кнопки производителя
   */
  private updateManufacturerButtonOptimized(): void {
    const button = this.container.querySelector('.catalog-filters__button--manufacturer')
    if (!button) return

    const count = this.container.querySelectorAll('input[name="manufacturers[]"]:checked').length
    this.updateButtonStateOptimized(button, count)
  }

  /**
   * Оптимизированное обновление кнопки группы атрибутов
   */
  private updateAttributeGroupButtonOptimized(checkbox: HTMLInputElement): void {
    const dropdown = checkbox.closest('.catalog-filters__dropdown')
    if (!dropdown) return

    const button = dropdown.querySelector('.catalog-filters__button')
    if (!button) return

    const count = dropdown.querySelectorAll('input[type="checkbox"]:checked').length
    this.updateButtonStateOptimized(button, count)
  }

  /**
   * Оптимизированное обновление состояния кнопки
   */
  private updateButtonStateOptimized(button: Element, count: number): void {
    const buttonText = button.querySelector('.catalog-filters__button-text')
    if (!buttonText) return

    // Убираем существующий счетчик
    const existingCount = buttonText.querySelector('.catalog-filters__count')
    if (existingCount) {
      existingCount.remove()
    }

    // Обновляем состояние
    if (count > 0) {
      button.classList.add('active')
      const countElement = document.createElement('span')
      countElement.className = 'catalog-filters__count'
      countElement.textContent = `(${count})`
      buttonText.appendChild(countElement)
    } else {
      button.classList.remove('active')
    }
  }

  /**
   * Отключает все обработчики событий
   */
  cleanup(): void {
    this.eventManager.removeAllEventListeners()
  }

  /**
   * Получает статистику производительности
   */
  getPerformanceStats(): { listenersCount: number } {
    return {
      listenersCount: this.eventManager.getListenersCount()
    }
  }
}