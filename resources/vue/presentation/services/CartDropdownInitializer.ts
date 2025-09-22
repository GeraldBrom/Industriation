import { BaseInitializer } from '../../application/services/BaseInitializer'
import { createApp, h } from 'vue'
import { getGlobalPinia } from '../../stores/index'
import CartDropdown from '../../presentation/page/cart/CartDropdown.vue'
import { useCartStore } from '../../stores/cartStore'
import { DropdownManager } from '../../application/services/DropdownManager'
import { GlobalDropdownHandler } from '../../application/services/GlobalDropdownHandler'

export class CartDropdownInitializer extends BaseInitializer {
  private mountedApps: Array<{ app: any; container: HTMLElement }> = []
  private dropdownManager = DropdownManager.getInstance()

  protected async doInitialize(): Promise<void> {
    // Находим все контейнеры для dropdown корзины
    const dropdownContainers = document.querySelectorAll('#cart-dropdown-container')
    
    dropdownContainers.forEach((container) => {
      try {
        // Проверяем, не инициализирован ли уже этот контейнер
        if (container.hasAttribute('data-vue-initialized')) {
          return
        }

        // Создаем новое Vue приложение с render функцией
        const app = createApp({
          render() {
            return h(CartDropdown)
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
        

      } catch (error) {
        console.error('CartDropdownInitializer: ошибка инициализации dropdown корзины:', error)
      }
    })

    // Настраиваем hover эффекты
    this.setupHoverEffects()
    
    // Инициализируем глобальный обработчик dropdown'ов
    GlobalDropdownHandler.getInstance().initialize()
  }

  private setupHoverEffects(): void {
    const cartActions = document.querySelectorAll('#cart-item')
    
    cartActions.forEach((cartAction) => {
      const dropdown = cartAction.parentElement?.querySelector('#cart-dropdown-container .cart-dropdown') as HTMLElement
      
      if (!dropdown) return

      const showDropdown = () => {
        // Проверяем, есть ли товары в корзине
        const cartStore = useCartStore()

        // Показываем dropdown только если корзина не пуста
        if (!cartStore.isEmpty) {
          this.dropdownManager.showDropdown(dropdown)
        }
      }

      // Показываем dropdown при наведении на корзину с задержкой
      cartAction.addEventListener('mouseenter', () => {
        this.dropdownManager.scheduleShowDropdown(dropdown, showDropdown)
      })

      // Скрываем dropdown при уходе с корзины
      cartAction.addEventListener('mouseleave', () => {
        // Отменяем запланированный показ
        this.dropdownManager.cancelScheduledShow(dropdown)
        // Планируем скрытие
        this.dropdownManager.scheduleHideDropdown(dropdown)
      })

      // Показываем dropdown при наведении на сам dropdown
      dropdown.addEventListener('mouseenter', () => {
        // Отменяем запланированное скрытие
        this.dropdownManager.cancelHideDropdown(dropdown)
        // Отменяем запланированный показ (если есть)
        this.dropdownManager.cancelScheduledShow(dropdown)

        // Проверяем, есть ли товары в корзине
        const cartStore = useCartStore()

        // Показываем dropdown только если корзина не пуста
        if (!cartStore.isEmpty) {
          this.dropdownManager.showDropdown(dropdown)
        }
      })

      // Скрываем dropdown при уходе с dropdown
      dropdown.addEventListener('mouseleave', () => {
        this.dropdownManager.scheduleHideDropdown(dropdown)
      })
    })
  }

  protected async doCleanup(): Promise<void> {
    // Размонтируем все приложения
    this.mountedApps.forEach(({ app, container }) => {
      try {
        app.unmount()
        container.removeAttribute('data-vue-initialized')
      } catch (error) {
        console.error('CartDropdownInitializer: ошибка при размонтировании:', error)
      }
    })
    
    this.mountedApps = []

  }
}
