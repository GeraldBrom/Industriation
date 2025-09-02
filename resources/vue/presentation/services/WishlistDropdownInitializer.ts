import { BaseInitializer } from '../../application/services/BaseInitializer'
import { createApp, h } from 'vue'
import { getGlobalPinia } from '../../stores/index'
import WishlistDropdown from '../../presentation/page/wishlist/WishlistDropdown.vue'

export class WishlistDropdownInitializer extends BaseInitializer {
  private mountedApps: Array<{ app: any; container: HTMLElement }> = []

  protected async doInitialize(): Promise<void> {
    // Находим все контейнеры для dropdown избранного
    const dropdownContainers = document.querySelectorAll('#wishlist-dropdown-container')
    
    console.log('WishlistDropdownInitializer: найдено контейнеров:', dropdownContainers.length)
    
    dropdownContainers.forEach((container) => {
      try {
        // Проверяем, не инициализирован ли уже этот контейнер
        if (container.hasAttribute('data-vue-initialized')) {
          console.log('WishlistDropdownInitializer: контейнер уже инициализирован')
          return
        }

        console.log('WishlistDropdownInitializer: инициализируем контейнер')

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
        
        console.log('WishlistDropdownInitializer: Vue приложение смонтировано')
        
        // Добавляем обработчики для показа/скрытия dropdown
        setTimeout(() => {
          this.setupDropdownHandlers(container as HTMLElement)
        }, 100) // Небольшая задержка для завершения монтирования
        
      } catch (error) {
        console.error('WishlistDropdownInitializer: ошибка инициализации dropdown избранного:', error)
      }
    })
  }

  private setupDropdownHandlers(container: HTMLElement): void {
    console.log('WishlistDropdownInitializer: настраиваем обработчики для контейнера')
    
    // Находим элемент dropdown внутри контейнера
    const dropdown = container.querySelector('.wishlist-dropdown') as HTMLElement
    if (!dropdown) {
      console.error('WishlistDropdownInitializer: не найден элемент .wishlist-dropdown')
      return
    }

    console.log('WishlistDropdownInitializer: найден dropdown элемент')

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

    console.log('WishlistDropdownInitializer: все элементы найдены, настраиваем события')

    let hideTimeout: NodeJS.Timeout

    const showDropdown = async () => {
      console.log('WishlistDropdownInitializer: проверяем, есть ли товары в избранном')
      
      // Проверяем, есть ли товары в избранном
      const { useWishlist } = await import('../../composables/useWishlist')
      const { hasItems, initWishlist } = useWishlist()
      
      // Инициализируем избранное если нужно
      await initWishlist()
      
      // Показываем dropdown только если есть товары
      if (hasItems.value) {
        console.log('WishlistDropdownInitializer: показываем dropdown - есть товары')
        clearTimeout(hideTimeout)
        dropdown.classList.add('visible')
      } else {
        console.log('WishlistDropdownInitializer: не показываем dropdown - нет товаров')
      }
    }

    const hideDropdown = () => {
      console.log('WishlistDropdownInitializer: скрываем dropdown')
      dropdown.classList.remove('visible')
    }

    const scheduleHide = () => {
      hideTimeout = setTimeout(hideDropdown, 100)
    }

    // Показываем dropdown при наведении на ссылку
    wishlistLink.addEventListener('mouseenter', showDropdown)
    wishlistLink.addEventListener('mouseleave', scheduleHide)

    // Показываем dropdown при наведении на сам dropdown
    dropdown.addEventListener('mouseenter', async () => {
      clearTimeout(hideTimeout)
      
      // Проверяем, есть ли товары в избранном
      const { useWishlist } = await import('../../composables/useWishlist')
      const { hasItems, initWishlist } = useWishlist()
      
      // Инициализируем избранное если нужно
      await initWishlist()
      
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
        console.error('WishlistDropdownInitializer: ошибка при размонтировании:', error)
      }
    })
    
    this.mountedApps = []
  }
}
