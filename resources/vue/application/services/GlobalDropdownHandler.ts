import { DropdownManager } from './DropdownManager'

/**
 * Глобальный обработчик для dropdown'ов
 * Закрывает все dropdown'ы при клике вне их области
 */
export class GlobalDropdownHandler {
  private static instance: GlobalDropdownHandler
  private dropdownManager = DropdownManager.getInstance()
  private isInitialized = false

  private constructor() {}

  public static getInstance(): GlobalDropdownHandler {
    if (!GlobalDropdownHandler.instance) {
      GlobalDropdownHandler.instance = new GlobalDropdownHandler()
    }
    return GlobalDropdownHandler.instance
  }

  public initialize(): void {
    if (this.isInitialized) {
      return
    }

    // Добавляем глобальный обработчик клика
    document.addEventListener('click', this.handleGlobalClick.bind(this), true)
    
    // Добавляем обработчик для ESC
    document.addEventListener('keydown', this.handleKeyDown.bind(this))

    this.isInitialized = true
  }

  private handleGlobalClick(event: Event): void {
    const target = event.target as HTMLElement
    
    // Проверяем, был ли клик внутри любого из dropdown'ов или их триггеров
    const isInsideDropdownArea = target.closest('.header__action') !== null
    
    if (!isInsideDropdownArea) {
      this.dropdownManager.hideAllDropdowns()
    }
  }

  private handleKeyDown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
      this.dropdownManager.hideAllDropdowns()
    }
  }

  public cleanup(): void {
    if (this.isInitialized) {
      document.removeEventListener('click', this.handleGlobalClick.bind(this), true)
      document.removeEventListener('keydown', this.handleKeyDown.bind(this))
      this.isInitialized = false
    }
  }
}
