import { BaseInitializer } from '../../application/services/BaseInitializer'
import { createApp, h } from 'vue'
import { getGlobalPinia } from '../../stores/index'
import CompareDropdown from '../../presentation/page/compare/CompareDropdown.vue'
import { useCompare } from '../../composables/useCompare'

export class CompareDropdownInitializer extends BaseInitializer {
  private mountedApps: Array<{ app: any; container: HTMLElement }> = []

  protected async doInitialize(): Promise<void> {
    // Находим все контейнеры для dropdown сравнения
    const dropdownContainers = document.querySelectorAll('#compare-dropdown-container')
    
    dropdownContainers.forEach((container) => {
      try {
        // Проверяем, не инициализирован ли уже этот контейнер
        if (container.hasAttribute('data-vue-initialized')) {
          return
        }

        // Создаем новое Vue приложение с render функцией
        const app = createApp({
          render() {
            return h(CompareDropdown)
          }
        })
        
        // Подключаем Pinia
        const pinia = getGlobalPinia()
        app.use(pinia)
        
        // Монтируем приложение
        app.mount(container)
        
        // Помечаем как инициализированный
        container.setAttribute('data-vue-initialized', 'true')
        
        // Сохраняем ссылку для последующей очистки
        this.mountedApps.push({ 
          app, 
          container: container as HTMLElement
        })
        
        // Добавляем обработчики для показа/скрытия dropdown
        setTimeout(() => {
          this.setupDropdownHandlers(container as HTMLElement)
        }, 100) // Небольшая задержка для завершения монтирования
        
      } catch (error) {
        console.error('CompareDropdownInitializer: ошибка инициализации dropdown сравнения:', error)
      }
    })
  }

  private setupDropdownHandlers(container: HTMLElement): void {
    // Находим элемент dropdown внутри контейнера
    const dropdown = container.querySelector('.compare-dropdown') as HTMLElement
    if (!dropdown) {
      console.error('CompareDropdownInitializer: не найден элемент .compare-dropdown')
      return
    }

    // Находим родительский элемент с классом header__action
    const headerAction = container.closest('.header__action')
    if (!headerAction) {
      console.error('CompareDropdownInitializer: не найден родительский элемент .header__action')
      return
    }

    const compareLink = headerAction.querySelector('#compare-item')
    if (!compareLink) {
      console.error('CompareDropdownInitializer: не найден элемент #compare-item')
      return
    }

    let hideTimeout: NodeJS.Timeout

    const showDropdown = async () => {
      // Проверяем, есть ли товары в сравнении
      const { hasItems, initCompare } = useCompare()
      
      // Инициализируем сравнение если нужно
      await initCompare()
      
      // Показываем dropdown только если есть товары
      if (hasItems.value) {
        clearTimeout(hideTimeout)
        dropdown.classList.add('visible')
      }
    }

    const hideDropdown = () => {
      dropdown.classList.remove('visible')
    }

    const scheduleHide = () => {
      hideTimeout = setTimeout(hideDropdown, 100)
    }

    // Показываем dropdown при наведении на ссылку
    compareLink.addEventListener('mouseenter', showDropdown)
    compareLink.addEventListener('mouseleave', scheduleHide)

    // Показываем dropdown при наведении на сам dropdown
    dropdown.addEventListener('mouseenter', async () => {
      clearTimeout(hideTimeout)
      
      // Проверяем, есть ли товары в сравнении
      const { hasItems, initCompare } = useCompare()
      
      // Инициализируем сравнение если нужно
      await initCompare()
      
      // Показываем dropdown только если есть товары
      if (hasItems.value) {
        dropdown.classList.add('visible')
      }
    })
    dropdown.addEventListener('mouseleave', scheduleHide)

    // Скрываем dropdown при клике вне его
    document.addEventListener('click', (event) => {
      if (!headerAction.contains(event.target as Node)) {
        hideDropdown()
      }
    })
  }

  protected async doCleanup(): Promise<void> {
    // Размонтируем все приложения
    this.mountedApps.forEach(({ app, container }) => {
      try {
        app.unmount()
        container.removeAttribute('data-vue-initialized')
        container.classList.remove('visible')
      } catch (error) {
        console.error('CompareDropdownInitializer: ошибка при размонтировании:', error)
      }
    })
    
    this.mountedApps = []
  }
}
