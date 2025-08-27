import { BaseInitializer } from '../../application/services/BaseInitializer'
import { createApp, h } from 'vue'
import { getGlobalPinia } from '../../stores/index'
import CartCounter from '../page/cart/CartCounter.vue'

export class CartCounterInitializer extends BaseInitializer {
  private mountedApps: Array<{ app: any; container: HTMLElement }> = []

  protected async doInitialize(): Promise<void> {
    // Находим все контейнеры для счетчика корзины
    const counterContainers = document.querySelectorAll('#cart-counter-container')
    
    counterContainers.forEach((container) => {
      try {
        // Проверяем, не инициализирован ли уже этот контейнер
        if (container.hasAttribute('data-vue-initialized')) {
          return
        }

        // Создаем новое Vue приложение с render функцией
        const app = createApp({
          render() {
            return h(CartCounter)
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
        
        console.log('CartCounterInitializer: счетчик корзины инициализирован')
      } catch (error) {
        console.error('CartCounterInitializer: ошибка инициализации счетчика корзины:', error)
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
        console.error('CartCounterInitializer: ошибка при размонтировании:', error)
      }
    })
    
    this.mountedApps = []
    console.log('CartCounterInitializer: очистка завершена')
  }
}
