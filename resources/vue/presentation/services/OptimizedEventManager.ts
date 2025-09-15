/**
 * Оптимизированный менеджер событий для фильтров
 */
export class OptimizedEventManager {
  private eventListeners: Array<{
    element: Element
    event: string
    handler: (event: Event) => void
    options?: AddEventListenerOptions
  }> = []

  private throttleTimers = new Map<string, NodeJS.Timeout>()
  private debounceTimers = new Map<string, NodeJS.Timeout>()

  /**
   * Добавляет обработчик событий с автоматическим отслеживанием
   */
  addEventListener(
    element: Element,
    event: string,
    handler: (event: Event) => void,
    options?: AddEventListenerOptions
  ): void {
    element.addEventListener(event, handler, options)
    this.eventListeners.push({ element, event, handler, options })
  }

  /**
   * Добавляет обработчик с throttling
   */
  addThrottledEventListener(
    element: Element,
    event: string,
    handler: (event: Event) => void,
    delay: number = 100,
    options?: AddEventListenerOptions
  ): void {
    const throttledHandler = this.throttle(handler, delay, `${event}-${Math.random()}`)
    this.addEventListener(element, event, throttledHandler, options)
  }

  /**
   * Добавляет обработчик с debouncing
   */
  addDebouncedEventListener(
    element: Element,
    event: string,
    handler: (event: Event) => void,
    delay: number = 300,
    options?: AddEventListenerOptions
  ): void {
    const debouncedHandler = this.debounce(handler, delay, `${event}-${Math.random()}`)
    this.addEventListener(element, event, debouncedHandler, options)
  }

  /**
   * Добавляет делегированный обработчик событий
   */
  addDelegatedEventListener(
    container: Element,
    selector: string,
    event: string,
    handler: (event: Event, target: Element) => void,
    options?: AddEventListenerOptions
  ): void {
    const delegatedHandler = (e: Event) => {
      const target = (e.target as Element).closest(selector)
      if (target && container.contains(target)) {
        handler(e, target)
      }
    }

    this.addEventListener(container, event, delegatedHandler, options)
  }

  /**
   * Throttle функция
   */
  private throttle(func: (event: Event) => void, delay: number, key: string): (event: Event) => void {
    return (event: Event) => {
      if (!this.throttleTimers.has(key)) {
        func(event)
        this.throttleTimers.set(key, setTimeout(() => {
          this.throttleTimers.delete(key)
        }, delay))
      }
    }
  }

  /**
   * Debounce функция
   */
  private debounce(func: (event: Event) => void, delay: number, key: string): (event: Event) => void {
    return (event: Event) => {
      const existingTimer = this.debounceTimers.get(key)
      if (existingTimer) {
        clearTimeout(existingTimer)
      }

      const timer = setTimeout(() => {
        func(event)
        this.debounceTimers.delete(key)
      }, delay)

      this.debounceTimers.set(key, timer)
    }
  }

  /**
   * Удаляет все обработчики событий
   */
  removeAllEventListeners(): void {
    this.eventListeners.forEach(({ element, event, handler, options }) => {
      element.removeEventListener(event, handler, options)
    })
    this.eventListeners = []

    // Очищаем все таймеры
    this.throttleTimers.forEach(timer => clearTimeout(timer))
    this.debounceTimers.forEach(timer => clearTimeout(timer))
    this.throttleTimers.clear()
    this.debounceTimers.clear()
  }

  /**
   * Получает количество активных обработчиков
   */
  getListenersCount(): number {
    return this.eventListeners.length
  }
}