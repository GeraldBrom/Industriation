/**
 * Менеджер для управления dropdown'ами в шапке
 * Предотвращает одновременное отображение нескольких dropdown'ов
 */
export class DropdownManager {
  private static instance: DropdownManager
  private activeDropdowns: Set<HTMLElement> = new Set()
  private dropdownTimeouts: Map<HTMLElement, NodeJS.Timeout> = new Map()
  private showDelayTimeouts: Map<HTMLElement, NodeJS.Timeout> = new Map()
  private readonly DEFAULT_SHOW_DELAY = 150 // Задержка в мс для предотвращения случайного открытия
  private readonly DEFAULT_HIDE_DELAY = 150 // Задержка для скрытия

  private constructor() {}

  public static getInstance(): DropdownManager {
    if (!DropdownManager.instance) {
      DropdownManager.instance = new DropdownManager()
    }
    return DropdownManager.instance
  }

  /**
   * Показать dropdown с задержкой, скрыв все остальные
   */
  public showDropdown(dropdown: HTMLElement, delay: number = 0): void {
    // Отменяем все таймауты скрытия
    this.clearHideTimeouts()

    // Скрываем все активные dropdown'ы кроме текущего
    this.activeDropdowns.forEach(activeDropdown => {
      if (activeDropdown !== dropdown) {
        this.hideDropdownImmediate(activeDropdown)
      }
    })

    // Показываем текущий dropdown
    if (delay > 0) {
      const timeout = setTimeout(() => {
        dropdown.classList.add('visible')
        this.activeDropdowns.add(dropdown)
        this.dropdownTimeouts.delete(dropdown)
      }, delay)
      this.dropdownTimeouts.set(dropdown, timeout)
    } else {
      dropdown.classList.add('visible')
      this.activeDropdowns.add(dropdown)
    }
  }

  /**
   * Запланировать показ dropdown'а с задержкой для предотвращения случайного открытия
   */
  public scheduleShowDropdown(dropdown: HTMLElement, callback: () => void, delay: number = this.DEFAULT_SHOW_DELAY): void {
    // Отменяем предыдущий таймаут показа для этого dropdown'а
    const existingShowTimeout = this.showDelayTimeouts.get(dropdown)
    if (existingShowTimeout) {
      clearTimeout(existingShowTimeout)
    }

    // Планируем показ с задержкой
    const timeout = setTimeout(() => {
      callback()
      this.showDelayTimeouts.delete(dropdown)
    }, delay)

    this.showDelayTimeouts.set(dropdown, timeout)
  }

  /**
   * Отменить запланированный показ dropdown'а
   */
  public cancelScheduledShow(dropdown: HTMLElement): void {
    const timeout = this.showDelayTimeouts.get(dropdown)
    if (timeout) {
      clearTimeout(timeout)
      this.showDelayTimeouts.delete(dropdown)
    }
  }

  /**
   * Запланировать скрытие dropdown'а
   */
  public scheduleHideDropdown(dropdown: HTMLElement, delay: number = this.DEFAULT_HIDE_DELAY): void {
    // Отменяем предыдущий таймаут для этого dropdown'а
    const existingTimeout = this.dropdownTimeouts.get(dropdown)
    if (existingTimeout) {
      clearTimeout(existingTimeout)
    }

    // Планируем скрытие
    const timeout = setTimeout(() => {
      this.hideDropdownImmediate(dropdown)
      this.dropdownTimeouts.delete(dropdown)
    }, delay)

    this.dropdownTimeouts.set(dropdown, timeout)
  }

  /**
   * Отменить запланированное скрытие dropdown'а
   */
  public cancelHideDropdown(dropdown: HTMLElement): void {
    const timeout = this.dropdownTimeouts.get(dropdown)
    if (timeout) {
      clearTimeout(timeout)
      this.dropdownTimeouts.delete(dropdown)
    }
  }

  /**
   * Немедленно скрыть dropdown
   */
  public hideDropdownImmediate(dropdown: HTMLElement): void {
    dropdown.classList.remove('visible')
    this.activeDropdowns.delete(dropdown)
    
    // Отменяем таймаут если есть
    const timeout = this.dropdownTimeouts.get(dropdown)
    if (timeout) {
      clearTimeout(timeout)
      this.dropdownTimeouts.delete(dropdown)
    }
  }

  /**
   * Скрыть все dropdown'ы
   */
  public hideAllDropdowns(): void {
    this.clearAllTimeouts()
    this.activeDropdowns.forEach(dropdown => {
      dropdown.classList.remove('visible')
    })
    this.activeDropdowns.clear()
  }

  /**
   * Проверить, активен ли dropdown
   */
  public isDropdownActive(dropdown: HTMLElement): boolean {
    return this.activeDropdowns.has(dropdown)
  }

  /**
   * Отменить все таймауты скрытия
   */
  private clearHideTimeouts(): void {
    this.dropdownTimeouts.forEach(timeout => {
      clearTimeout(timeout)
    })
    this.dropdownTimeouts.clear()
  }

  /**
   * Отменить все таймауты показа
   */
  private clearShowTimeouts(): void {
    this.showDelayTimeouts.forEach(timeout => {
      clearTimeout(timeout)
    })
    this.showDelayTimeouts.clear()
  }

  /**
   * Отменить все таймауты
   */
  private clearAllTimeouts(): void {
    this.clearHideTimeouts()
    this.clearShowTimeouts()
  }

  /**
   * Очистить все состояния (для cleanup)
   */
  public cleanup(): void {
    this.clearAllTimeouts()
    this.activeDropdowns.clear()
  }
}
