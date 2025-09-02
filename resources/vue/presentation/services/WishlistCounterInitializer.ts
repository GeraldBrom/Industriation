import { BaseInitializer } from '../../application/services/BaseInitializer'
import { createApp, h } from 'vue'
import { getGlobalPinia } from '../../stores/index'
import WishlistCounter from '../../presentation/page/wishlist/WishlistCounter.vue'

export class WishlistCounterInitializer extends BaseInitializer {
  private mountedApps: Array<{ app: any; container: HTMLElement }> = []

  protected async doInitialize(): Promise<void> {
    // Находим все контейнеры для счетчика избранного
    const counterContainers = document.querySelectorAll('#wishlist-counter-container')
    
    counterContainers.forEach((container) => {
      try {
        // Проверяем, не инициализирован ли уже этот контейнер
        if (container.hasAttribute('data-vue-initialized')) {
          return
        }

        // Создаем новое Vue приложение с render функцией
        const app = createApp({
          render() {
            return h(WishlistCounter)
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
        console.error('WishlistCounterInitializer: ошибка инициализации счетчика избранного:', error)
      }
    })
  }

  protected async doCleanup(): Promise<void> {
    // Размонтируем все приложения
    this.mountedApps.forEach(({ app, container }) => {
      try {
        app.unmount()
        container.removeAttribute('data-vue-initialized')
      } catch (error) {
        console.error('WishlistCounterInitializer: ошибка при размонтировании:', error)
      }
    })
    
    this.mountedApps = []
  }
}
