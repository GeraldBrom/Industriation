/**
 * Специализированный класс для обновления DOM элементов фильтров
 */
export class FilterDomUpdater {
  constructor(private container: Element) {}

  /**
   * Предустанавливает состояния чекбоксов согласно фильтрам из URL
   */
  presetFilterCheckboxes(urlFilters: any): void {
    // Производители
    if (urlFilters.manufacturers?.length > 0) {
      urlFilters.manufacturers.forEach((manufacturerId: number) => {
        const checkbox = this.container.querySelector(
          `input[name="manufacturers[]"][value="${manufacturerId}"]`
        ) as HTMLInputElement
        if (checkbox) {
          checkbox.checked = true
        }
      })
    }

    // Атрибуты
    if (urlFilters.attributes && Object.keys(urlFilters.attributes).length > 0) {
      Object.entries(urlFilters.attributes).forEach(([attributeId, values]) => {
        if (Array.isArray(values)) {
          values.forEach((value: string) => {
            const checkbox = this.container.querySelector(
              `input[name="attributes[${attributeId}][]"][value="${value}"]`
            ) as HTMLInputElement
            if (checkbox) {
              checkbox.checked = true
            }
          })
        }
      })
    }
  }

  /**
   * Обновляет состояние кнопок фильтров после изменений
   */
  updateFilterButtonsState(urlFilters: any): void {
    const checkedBoxes = this.container.querySelectorAll('input[type="checkbox"]:checked') as NodeListOf<HTMLInputElement>

    checkedBoxes.forEach(checkbox => {
      this.updateFilterNamesAfterChange(checkbox)
    })

    this.updateAllPanelFooterCounts()
  }

  /**
   * Обновляет названия атрибутов и текст кнопок после изменения чекбокса
   */
  updateFilterNamesAfterChange(checkbox: HTMLInputElement): void {
    try {
      if (checkbox.name === 'manufacturers[]') {
        this.updateManufacturerButtonText()
      } else if (checkbox.name.startsWith('attributes[')) {
        this.updateAttributeGroupButtonText(checkbox)
        this.updateActiveAttributeName(checkbox)
      }
    } catch (error) {
      console.error('Ошибка при обновлении названий фильтров:', error)
    }
  }

  /**
   * Обновляет текст кнопки производителя
   */
  private updateManufacturerButtonText(): void {
    const manufacturerButton = this.container.querySelector('.catalog-filters__button--manufacturer')
    if (!manufacturerButton) return

    const buttonText = manufacturerButton.querySelector('.catalog-filters__button-text')
    if (!buttonText) return

    // Подсчитываем выбранные производители
    const selectedManufacturers = this.container.querySelectorAll('input[name="manufacturers[]"]:checked')
    const count = selectedManufacturers.length

    // Убираем существующий счетчик
    this.removeExistingCount(buttonText)

    // Обновляем активность кнопки и добавляем счетчик
    if (count > 0) {
      manufacturerButton.classList.add('active')
      this.addCountElement(buttonText, count)
    } else {
      manufacturerButton.classList.remove('active')
    }
  }

  /**
   * Обновляет текст кнопки группы атрибутов
   */
  private updateAttributeGroupButtonText(checkbox: HTMLInputElement): void {
    const attributePanel = checkbox.closest('.catalog-filters__values-panel')
    if (!attributePanel) return

    const attributeDropdown = attributePanel.closest('.catalog-filters__dropdown')
    if (!attributeDropdown) return

    const groupButton = attributeDropdown.querySelector('.catalog-filters__button')
    if (!groupButton) return

    const buttonText = groupButton.querySelector('.catalog-filters__button-text')
    if (!buttonText) return

    // Подсчитываем все выбранные атрибуты в этой группе
    const selectedAttributes = attributeDropdown.querySelectorAll('input[type="checkbox"]:checked')
    const count = selectedAttributes.length

    // Убираем существующий счетчик
    this.removeExistingCount(buttonText)

    // Обновляем активность кнопки и добавляем счетчик
    if (count > 0) {
      groupButton.classList.add('active')
      this.addCountElement(buttonText, count)
    } else {
      groupButton.classList.remove('active')
    }

    // Обновляем счетчик в подвале панели
    this.updatePanelFooterCount(attributeDropdown, count)
  }

  /**
   * Обновляет название активного атрибута в левой колонке
   */
  private updateActiveAttributeName(checkbox: HTMLInputElement): void {
    const attributePanel = checkbox.closest('.catalog-filters__values-panel') as HTMLElement
    if (!attributePanel) return

    const attributeId = attributePanel.dataset.attributeFilterId
    if (!attributeId) return

    // Найдем соответствующий элемент атрибута в левой колонке
    const attributeItem = this.container.querySelector(
      `.catalog-filters__attribute-item[data-attribute-filter-id="${attributeId}"]`
    )
    if (!attributeItem) return

    const attributeName = attributeItem.querySelector('.catalog-filters__attribute-name')
    if (!attributeName) return

    // Подсчитываем выбранные значения для этого конкретного атрибута
    const selectedValues = attributePanel.querySelectorAll('input[type="checkbox"]:checked')
    const count = selectedValues.length

    // Получаем базовое название атрибута
    const baseNameText = attributeName.textContent?.replace(/\s*\(\d+\)$/, '') || ''

    // Убираем существующий счетчик
    this.removeExistingCount(attributeName)

    // Устанавливаем базовое название
    attributeName.textContent = baseNameText

    if (count > 0) {
      this.addCountElement(attributeName, count)
      attributeItem.classList.add('selected')
    } else {
      attributeItem.classList.remove('selected')
    }
  }

  /**
   * Обновляет счетчик в подвале панели группы атрибутов
   */
  private updatePanelFooterCount(dropdown: Element, count: number): void {
    const footerCount = dropdown.querySelector('.catalog-filters__total-count')
    if (footerCount) {
      footerCount.textContent = `${count} выбрано`
    }
  }

  /**
   * Обновляет счетчики во всех подвалах панелей групп атрибутов
   */
  private updateAllPanelFooterCounts(): void {
    const attributeDropdowns = this.container.querySelectorAll('.catalog-filters__dropdown[data-filter-type="attribute_group"]')

    attributeDropdowns.forEach(dropdown => {
      const selectedCheckboxes = dropdown.querySelectorAll('input[type="checkbox"]:checked')
      const count = selectedCheckboxes.length
      this.updatePanelFooterCount(dropdown, count)
    })
  }

  /**
   * Сбрасывает все фильтры в DOM
   */
  resetAllFilters(): void {
    // Снимаем все чекбоксы
    const allCheckboxes = this.container.querySelectorAll('input[type="checkbox"]') as NodeListOf<HTMLInputElement>
    allCheckboxes.forEach(checkbox => {
      checkbox.checked = false
    })

    // Убираем активные классы с кнопок
    const activeButtons = this.container.querySelectorAll('.catalog-filters__button.active')
    activeButtons.forEach(button => {
      button.classList.remove('active')
    })

    // Убираем счетчики
    const countElements = this.container.querySelectorAll('.catalog-filters__count')
    countElements.forEach(element => {
      element.remove()
    })

    // Сбрасываем названия атрибутов в левой колонке
    this.resetAllAttributeNames()

    // Обновляем счетчики в подвалах панелей (все в 0)
    this.updateAllPanelFooterCounts()
  }

  /**
   * Сбрасывает названия всех атрибутов во всех группах
   */
  private resetAllAttributeNames(): void {
    const attributeItems = this.container.querySelectorAll('.catalog-filters__attribute-item')

    attributeItems.forEach(item => {
      item.classList.remove('selected')
    })
  }

  /**
   * Синхронизирует DOM с активными фильтрами
   */
  syncDomWithActiveFilters(activeFilters: any): void {
    // Сначала сбрасываем все чекбоксы
    const allCheckboxes = this.container.querySelectorAll('input[type="checkbox"]') as NodeListOf<HTMLInputElement>
    allCheckboxes.forEach(checkbox => {
      checkbox.checked = false
    })

    // Производители
    if (activeFilters.manufacturers && activeFilters.manufacturers.length > 0) {
      activeFilters.manufacturers.forEach((manufacturerId: number) => {
        const checkbox = this.container.querySelector(
          `input[name="manufacturers[]"][value="${manufacturerId}"]`
        ) as HTMLInputElement
        if (checkbox) {
          checkbox.checked = true
        }
      })
    }

    // Атрибуты
    if (activeFilters.attributes && Object.keys(activeFilters.attributes).length > 0) {
      Object.entries(activeFilters.attributes).forEach(([attributeId, values]) => {
        if (Array.isArray(values)) {
          values.forEach((value: string) => {
            const checkbox = this.container.querySelector(
              `input[name="attributes[${attributeId}][]"][value="${value}"]`
            ) as HTMLInputElement
            if (checkbox) {
              checkbox.checked = true
            }
          })
        }
      })
    }

    // Обновляем UI элементы
    this.updateFilterButtonsState(activeFilters)
  }

  /**
   * Убирает существующий элемент счетчика
   */
  private removeExistingCount(parent: Element): void {
    const countElement = parent.querySelector('.catalog-filters__count')
    if (countElement) {
      countElement.remove()
    }
  }

  /**
   * Добавляет элемент счетчика
   */
  private addCountElement(parent: Element, count: number): void {
    const countElement = document.createElement('span')
    countElement.className = 'catalog-filters__count'
    countElement.textContent = `(${count})`
    parent.appendChild(countElement)
  }
}