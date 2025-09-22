import { createApp, type App } from 'vue'
import SearchComponent from '../components/search/SearchComponent.vue'
import QuickSearchComponent from '../components/search/QuickSearchComponent.vue'

export interface SearchConfig {
  placeholder?: string
  showAutocomplete?: boolean
  minChars?: number
  debounceDelay?: number
  searchUrl?: string
  initialQuery?: string
}

export class SearchInitializer {
  private static instances = new Map<string, App>()
  private static isObserverActive = false
  private static debounceTimeout: NodeJS.Timeout | null = null

  /**
   * Инициализировать компонент поиска
   */
  public static init(selector: string, config: SearchConfig = {}): App | null {
    const element = document.querySelector(selector)
    if (!element) {
      console.warn(`SearchInitializer: элемент с селектором "${selector}" не найден`)
      return null
    }

    // Если экземпляр уже существует, размонтируем его
    if (this.instances.has(selector)) {
      this.destroy(selector)
    }

    try {
      // Выбираем компонент в зависимости от селектора
      let Component = SearchComponent
      let componentProps = {
        placeholder: config.placeholder,
        showAutocomplete: config.showAutocomplete,
        minChars: config.minChars,
        debounceDelay: config.debounceDelay,
        searchUrl: config.searchUrl,
        initialQuery: config.initialQuery,
      }

      // Для быстрого поиска используем другой компонент
      if (selector.includes('quick-search')) {
        Component = QuickSearchComponent
        componentProps = {
          placeholder: config.placeholder || 'Поиск товаров...',
          debounceDelay: config.debounceDelay || 300,
          maxSuggestions: 10
        }
      }

      // Создаем новое Vue приложение
      const app = createApp(Component, {
        ...componentProps,

        // Обработчики событий
        onSearch: (query: string) => {
          console.log('Поиск:', query)
          // Можно добавить глобальную обработку поиска
        },

        onSuggestion: (suggestion: any) => {
          console.log('Выбрана подсказка:', suggestion)
          // Можно добавить глобальную обработку выбора подсказки
        },

        onClear: () => {
          console.log('Поиск очищен')
          // Можно добавить глобальную обработку очистки
        }
      })

      // Монтируем приложение
      app.mount(element)

      // Сохраняем экземпляр
      this.instances.set(selector, app)

      console.log(`SearchInitializer: инициализирован для "${selector}"`)
      return app

    } catch (error) {
      console.error(`SearchInitializer: ошибка инициализации для "${selector}":`, error)
      return null
    }
  }

  /**
   * Инициализировать все компоненты поиска на странице
   */
  public static initAll(): void {
    // Предотвращаем множественные инициализации в коротком промежутке времени
    if (this.debounceTimeout) {
      clearTimeout(this.debounceTimeout)
    }

    this.debounceTimeout = setTimeout(() => {
      this.performInitAll()
      this.debounceTimeout = null
    }, 100)
  }

  /**
   * Выполняет фактическую инициализацию компонентов
   */
  private static performInitAll(): void {
    // Быстрый поиск в шапке
    this.init('[data-vue-quick-search]', {
      placeholder: 'Поиск товаров, категорий, брендов...',
      debounceDelay: 300
    })

    // Основной поиск в шапке (старая версия)
    this.init('[data-vue-search]', {
      placeholder: 'Поиск товаров...',
      showAutocomplete: true,
      minChars: 2,
      debounceDelay: 300,
      searchUrl: '/search'
    })

    // Поиск в каталоге
    this.init('[data-vue-catalog-search]', {
      placeholder: 'Поиск в каталоге...',
      showAutocomplete: true,
      minChars: 2,
      debounceDelay: 300,
      searchUrl: '/search'
    })

    // Поиск на странице результатов
    const searchPageElement = document.querySelector('.search-page [data-vue-search-page]')
    if (searchPageElement) {
      const urlParams = new URLSearchParams(window.location.search)
      const initialQuery = urlParams.get('q') || ''

      this.init('[data-vue-search-page]', {
        placeholder: 'Поиск товаров...',
        showAutocomplete: true,
        minChars: 2,
        debounceDelay: 300,
        searchUrl: '/search',
        initialQuery
      })
    }

    // Мобильный поиск
    this.init('[data-vue-mobile-search]', {
      placeholder: 'Поиск...',
      showAutocomplete: true,
      minChars: 2,
      debounceDelay: 300,
      searchUrl: '/search'
    })
  }

  /**
   * Размонтировать компонент
   */
  public static destroy(selector: string): boolean {
    const app = this.instances.get(selector)
    if (!app) {
      console.warn(`SearchInitializer: экземпляр для "${selector}" не найден`)
      return false
    }

    try {
      app.unmount()
      this.instances.delete(selector)
      console.log(`SearchInitializer: размонтирован для "${selector}"`)
      return true
    } catch (error) {
      console.error(`SearchInitializer: ошибка размонтирования для "${selector}":`, error)
      return false
    }
  }

  /**
   * Размонтировать все компоненты
   */
  public static destroyAll(): void {
    for (const selector of this.instances.keys()) {
      this.destroy(selector)
    }
  }

  /**
   * Получить экземпляр приложения
   */
  public static getInstance(selector: string): App | null {
    return this.instances.get(selector) || null
  }

  /**
   * Получить все активные экземпляры
   */
  public static getAllInstances(): Map<string, App> {
    return new Map(this.instances)
  }

  /**
   * Проверить, инициализирован ли компонент
   */
  public static isInitialized(selector: string): boolean {
    return this.instances.has(selector)
  }

  /**
   * Переинициализировать компонент с новой конфигурацией
   */
  public static reinit(selector: string, config: SearchConfig = {}): App | null {
    this.destroy(selector)
    return this.init(selector, config)
  }

  /**
   * Автоматическая инициализация при загрузке DOM
   */
  public static autoInit(): void {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', () => {
        this.initAll()
      })
    } else {
      this.initAll()
    }
  }

  /**
   * Инициализация с наблюдением за изменениями DOM
   */
  public static initWithObserver(): void {
    if (this.isObserverActive) {
      return // Предотвращаем создание множественных наблюдателей
    }

    this.autoInit()
    this.isObserverActive = true

    // Наблюдаем за добавлением новых элементов с debouncing
    let observerTimeout: NodeJS.Timeout | null = null

    const observer = new MutationObserver((mutations) => {
      let hasNewSearchElements = false

      mutations.forEach((mutation) => {
        if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
          mutation.addedNodes.forEach((node) => {
            if (node.nodeType === Node.ELEMENT_NODE) {
              const element = node as Element

              // Проверяем, есть ли в добавленном элементе компоненты поиска
              const searchElements = element.querySelectorAll('[data-vue-search], [data-vue-catalog-search], [data-vue-search-page], [data-vue-mobile-search], [data-vue-quick-search]')

              if (searchElements.length > 0 || element.matches('[data-vue-search], [data-vue-catalog-search], [data-vue-search-page], [data-vue-mobile-search], [data-vue-quick-search]')) {
                hasNewSearchElements = true
              }
            }
          })
        }
      })

      if (hasNewSearchElements) {
        // Debounce переинициализацию для предотвращения частых перезапусков
        if (observerTimeout) {
          clearTimeout(observerTimeout)
        }

        observerTimeout = setTimeout(() => {
          console.log('SearchInitializer: обнаружены новые элементы поиска, переинициализация...')
          this.initAll()
          observerTimeout = null
        }, 500) // Увеличиваем debounce для observer
      }
    })

    observer.observe(document.body, {
      childList: true,
      subtree: true
    })
  }
}

// Экспорт для глобального использования
if (typeof window !== 'undefined') {
  (window as any).SearchInitializer = SearchInitializer
}

export default SearchInitializer