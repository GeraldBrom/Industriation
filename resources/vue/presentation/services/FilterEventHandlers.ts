import type { useCatalogFilters } from '../../composables/useCatalogFilters'

/**
 * Специализированный класс для обработки событий фильтров
 */
export class FilterEventHandlers {
  constructor(
    private container: Element,
    private composable: ReturnType<typeof useCatalogFilters>,
    private elementId: string,
    private categorySlug: string,
    private onFiltersChange: (elementId: string, categorySlug: string) => Promise<void>
  ) {}

  /**
   * Подключает все обработчики событий
   */
  attachAll(): void {
    this.attachDropdownHandlers()
    this.attachCheckboxHandlers()
    this.attachButtonHandlers()
    this.attachAttributeNavigationHandlers()
    this.attachClickOutsideHandler()
  }

  /**
   * Обработчики для dropdown кнопок
   */
  private attachDropdownHandlers(): void {
    const filterButtons = this.container.querySelectorAll('.catalog-filters__button--dropdown')

    filterButtons.forEach(button => {
      button.addEventListener('click', this.handleDropdownToggle.bind(this))
    })
  }

  /**
   * Обработчики для чекбоксов
   */
  private attachCheckboxHandlers(): void {
    const checkboxes = this.container.querySelectorAll('input[type="checkbox"]')

    checkboxes.forEach(checkbox => {
      checkbox.addEventListener('change', this.handleCheckboxChange.bind(this))
    })
  }

  /**
   * Обработчики для кнопок (очистить, применить)
   */
  private attachButtonHandlers(): void {
    // Кнопки очистки
    const clearButtons = this.container.querySelectorAll('.catalog-filters__clear-btn')
    clearButtons.forEach(button => {
      button.addEventListener('click', this.handleClearButton.bind(this))
    })

    // Кнопки применения
    const applyButtons = this.container.querySelectorAll('.catalog-filters__apply-btn')
    applyButtons.forEach(button => {
      button.addEventListener('click', this.handleApplyButton.bind(this))
    })
  }

  /**
   * Обработчики для навигации по атрибутам
   */
  private attachAttributeNavigationHandlers(): void {
    const attributeItems = this.container.querySelectorAll('.catalog-filters__attribute-item')

    attributeItems.forEach(item => {
      item.addEventListener('click', this.handleAttributeSwitch.bind(this))
    })
  }

  /**
   * Обработчик клика вне dropdown
   */
  private attachClickOutsideHandler(): void {
    document.addEventListener('click', this.handleClickOutside.bind(this))
  }

  /**
   * Обработчик переключения dropdown
   */
  private handleDropdownToggle(event: Event): void {
    const target = event.currentTarget as HTMLElement
    const dropdown = target.closest('.catalog-filters__dropdown')

    if (!dropdown) return

    // Закрываем все остальные dropdown
    const allDropdowns = this.container.querySelectorAll('.catalog-filters__dropdown')
    allDropdowns.forEach(dd => {
      if (dd !== dropdown) {
        dd.classList.remove('active')
      }
    })

    // Переключаем текущий dropdown
    dropdown.classList.toggle('active')
  }

  /**
   * Обработчик изменения чекбокса
   */
  private async handleCheckboxChange(event: Event): Promise<void> {
    const checkbox = event.target as HTMLInputElement

    if (checkbox.checked) {
      if (!this.isFilterValueAlreadyActive(checkbox.name, checkbox.value)) {
        this.composable.addFilterValue(checkbox.name, checkbox.value)
      }
    } else {
      this.removeFilterValueCompletely(checkbox.name, checkbox.value)
    }

    // Применяем фильтры с задержкой
    await this.onFiltersChange(this.elementId, this.categorySlug)
  }

  /**
   * Обработчик кнопки очистки
   */
  private async handleClearButton(event: Event): Promise<void> {
    const target = event.target as HTMLElement
    const dropdown = target.closest('.catalog-filters__dropdown-menu')

    if (!dropdown) return

    const checkboxes = dropdown.querySelectorAll('input[type="checkbox"]') as NodeListOf<HTMLInputElement>

    // Собираем все значения для удаления
    const valuesToRemove: Array<{name: string, value: string}> = []
    checkboxes.forEach(checkbox => {
      if (checkbox.checked) {
        valuesToRemove.push({name: checkbox.name, value: checkbox.value})
      }
      checkbox.checked = false
    })

    // Удаляем все значения из состояния
    valuesToRemove.forEach(({name, value}) => {
      this.removeFilterValueCompletely(name, value)
    })

    // Применяем изменения
    await this.onFiltersChange(this.elementId, this.categorySlug)
  }

  /**
   * Обработчик кнопки применения
   */
  private async handleApplyButton(event: Event): Promise<void> {
    const target = event.target as HTMLElement
    const dropdown = target.closest('.catalog-filters__dropdown')

    if (dropdown) {
      dropdown.classList.remove('active')
      await this.onFiltersChange(this.elementId, this.categorySlug)
    }
  }

  /**
   * Обработчик переключения атрибутов
   */
  private handleAttributeSwitch(event: Event): void {
    const target = event.target as HTMLElement
    const attributeButton = target.closest('.catalog-filters__attribute-item') as HTMLElement
    const filterId = attributeButton.dataset.attributeFilterId

    if (!filterId) return

    const parentDropdown = attributeButton.closest('.catalog-filters__dropdown')
    if (!parentDropdown) return

    // Убираем активный класс у всех атрибутов в группе
    const allAttributes = parentDropdown.querySelectorAll('.catalog-filters__attribute-item')
    allAttributes.forEach(attr => attr.classList.remove('active'))

    // Добавляем активный класс текущему атрибуту
    attributeButton.classList.add('active')

    // Показываем соответствующую панель значений
    const allValuesPanels = parentDropdown.querySelectorAll('.catalog-filters__values-panel')
    allValuesPanels.forEach(panel => panel.classList.remove('active'))

    const targetPanel = parentDropdown.querySelector(
      `.catalog-filters__values-panel[data-attribute-filter-id="${filterId}"]`
    )
    if (targetPanel) {
      targetPanel.classList.add('active')
    }
  }

  /**
   * Обработчик клика вне dropdown
   */
  private handleClickOutside(event: Event): void {
    const target = event.target as HTMLElement

    if (!target.closest('.catalog-filters__dropdown')) {
      const allDropdowns = this.container.querySelectorAll('.catalog-filters__dropdown')
      allDropdowns.forEach(dropdown => {
        dropdown.classList.remove('active')
      })
    }
  }

  /**
   * Проверяет, активно ли уже значение фильтра
   */
  private isFilterValueAlreadyActive(filterName: string, value: string): boolean {
    const activeFilters = this.composable.activeFilters.value
    const normalizedFilterName = filterName.replace(/\[\]$/, '')

    if (normalizedFilterName === 'manufacturers' && activeFilters.manufacturers) {
      return activeFilters.manufacturers.includes(Number(value))
    }

    if (normalizedFilterName === 'categories' && activeFilters.categories) {
      return activeFilters.categories.includes(Number(value))
    }

    if (filterName.startsWith('attributes[') && activeFilters.attributes) {
      const attributeMatch = filterName.match(/attributes\[(\d+)\]/)
      if (attributeMatch) {
        const attributeId = attributeMatch[1]
        const attributeValues = activeFilters.attributes[attributeId]
        return Array.isArray(attributeValues) && attributeValues.includes(value)
      }
    }

    return false
  }

  /**
   * Полностью удаляет значение фильтра
   */
  private removeFilterValueCompletely(filterName: string, value: string): void {
    const normalizedFilterName = filterName.replace(/\[\]$/, '')

    // Продолжаем удалять пока есть значение
    let attempts = 0
    const maxAttempts = 10

    while (attempts < maxAttempts && this.isFilterValueAlreadyActive(filterName, value)) {
      this.composable.removeFilterValue(filterName, value)
      attempts++
    }

    // Дополнительная принудительная очистка
    const activeFilters = this.composable.activeFilters.value

    if (normalizedFilterName === 'manufacturers' && activeFilters.manufacturers) {
      const index = activeFilters.manufacturers.findIndex(id => Number(id) === Number(value))
      if (index !== -1) {
        activeFilters.manufacturers.splice(index, 1)
        if (activeFilters.manufacturers.length === 0) {
          delete activeFilters.manufacturers
        }
      }
    } else if (filterName.startsWith('attributes[') && activeFilters.attributes) {
      const attributeMatch = filterName.match(/attributes\[(\d+)\]/)
      if (attributeMatch) {
        const attributeId = attributeMatch[1]
        if (activeFilters.attributes[attributeId]) {
          const index = activeFilters.attributes[attributeId].findIndex(val => String(val) === String(value))
          if (index !== -1) {
            activeFilters.attributes[attributeId].splice(index, 1)
            if (activeFilters.attributes[attributeId].length === 0) {
              delete activeFilters.attributes[attributeId]
            }
            if (Object.keys(activeFilters.attributes).length === 0) {
              delete activeFilters.attributes
            }
          }
        }
      }
    }
  }

  /**
   * Отключает все обработчики событий
   */
  cleanup(): void {
    // Удаляем глобальный обработчик клика вне dropdown
    document.removeEventListener('click', this.handleClickOutside.bind(this))
  }
}