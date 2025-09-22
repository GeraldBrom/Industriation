import { BaseInitializer } from '../../application/services/BaseInitializer'
import { createApp, h } from 'vue'
import { getGlobalPinia } from '../../stores/index'
import WishlistDropdown from '../../presentation/page/wishlist/WishlistDropdown.vue'
import { useWishlistStore } from '../../stores/wishlistStore'
import { DropdownManager } from '../../application/services/DropdownManager'
import { GlobalDropdownHandler } from '../../application/services/GlobalDropdownHandler'

export class WishlistDropdownInitializer extends BaseInitializer {
  private mountedApps: Array<{ app: any; container: HTMLElement }> = []
  private dropdownManager = DropdownManager.getInstance()

  protected async doInitialize(): Promise<void> {
    // Находим все контейнеры для dropdown избранного
    const dropdownContainers = document.querySelectorAll('#wishlist-dropdown-container')
    
    dropdownContainers.forEach((container) => {
      try {
        // Проверяем, не инициализирован ли уже этот контейнер
        if (container.hasAttribute('data-vue-initialized')) {
          return
        }


        // Создаем новое Vue приложение с render функцией
        const app = createApp({
          render() {
            return h(WishlistDropdown)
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
        console.error('WishlistDropdownInitializer: ошибка инициализации dropdown избранного:', error)
      }
    })
    
    // Инициализируем глобальный обработчик dropdown'ов
    GlobalDropdownHandler.getInstance().initialize()
  }

  private setupDropdownHandlers(container: HTMLElement): void {
    // Находим элемент dropdown внутри контейнера
    const dropdown = container.querySelector('.wishlist-dropdown') as HTMLElement
    if (!dropdown) {
      console.error('WishlistDropdownInitializer: не найден элемент .wishlist-dropdown')
      return
    }

    // Находим родительский элемент с классом header__action
    const headerAction = container.closest('.header__action')
    if (!headerAction) {
      console.error('WishlistDropdownInitializer: не найден родительский элемент .header__action')
      return
    }

    const wishlistLink = headerAction.querySelector('#favorite-item')
    if (!wishlistLink) {
      console.error('WishlistDropdownInitializer: не найден элемент #favorite-item')
      return
    }

    // Получаем store один раз при инициализации
    const pinia = getGlobalPinia()

    const showDropdown = async () => {
      // Используем store напрямую для проверки состояния
      const wishlistStore = useWishlistStore(pinia)

      // Инициализируем избранное если нужно
      await wishlistStore.initWishlist()

      // Показываем dropdown всегда, пустое состояние покажет сообщение
      this.dropdownManager.showDropdown(dropdown)
    }

    // Показываем dropdown при наведении на ссылку с задержкой
    wishlistLink.addEventListener('mouseenter', () => {
      this.dropdownManager.scheduleShowDropdown(dropdown, showDropdown)
    })
    wishlistLink.addEventListener('mouseleave', () => {
      // Отменяем запланированный показ
      this.dropdownManager.cancelScheduledShow(dropdown)
      // Планируем скрытие
      this.dropdownManager.scheduleHideDropdown(dropdown)
    })

    // Показываем dropdown при наведении на сам dropdown
    dropdown.addEventListener('mouseenter', async () => {
      // Отменяем запланированное скрытие
      this.dropdownManager.cancelHideDropdown(dropdown)
      // Отменяем запланированный показ (если есть)
      this.dropdownManager.cancelScheduledShow(dropdown)

      // Используем store для проверки состояния
      const wishlistStore = useWishlistStore(pinia)
      await wishlistStore.initWishlist()

      this.dropdownManager.showDropdown(dropdown)
    })
    dropdown.addEventListener('mouseleave', () => {
      this.dropdownManager.scheduleHideDropdown(dropdown)
    })

    // Глобальный обработчик кликов управляется через GlobalDropdownHandler
  }

  protected async doCleanup(): Promise<void> {
    // Размонтируем все приложения
    this.mountedApps.forEach(({ app, container }) => {
      try {
        app.unmount()
        container.removeAttribute('data-vue-initialized')
        container.classList.remove('visible')
      } catch (error) {
        console.error('ошибка при размонтировании:', error)
      }
    })
    
    this.mountedApps = []
  }
}
