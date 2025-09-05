import { BaseInitializer } from '../../application/services/BaseInitializer'
import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { getGlobalPinia } from '../../stores/index'
import DeliveryCard from '../components/deliveri-card-tab/DeliveryCard.vue'

export class DeliveryCardInitializer extends BaseInitializer {
  private mountedApps: any[] = []

  protected async doInitialize(): Promise<void> {
    const deliveryElements = document.querySelectorAll('[data-vue-component="DeliveryCard"]:not([data-vue-mounted])')
    
    for (const element of deliveryElements) {
      try {
        // Проверяем, что элемент еще не смонтирован
        if ((element as HTMLElement).dataset.vueMounted === 'true') {
          continue
        }
        
        // Создаем приложение с компонентом
        const app = createApp(DeliveryCard)
        
        // Подключаем Pinia
        const pinia = getGlobalPinia()
        app.use(pinia)
        
        // Монтируем на элемент
        const mountedApp = app.mount(element as HTMLElement)
        
        // Помечаем элемент как смонтированный
        ;(element as HTMLElement).dataset.vueMounted = 'true'
        
        this.mountedApps.push({ app, element })
      } catch (error) {
        console.error('ошибка при инициализации DeliveryCard:', error)
      }
    }
  }

  protected async doCleanup(): Promise<void> {
    this.mountedApps.forEach(({ app, element }) => {
      try {
        app.unmount()
        // Очищаем элемент и убираем атрибут монтирования
        if (element && element.parentNode) {
          element.innerHTML = ''
          delete (element as HTMLElement).dataset.vueMounted
        }
      } catch (error) {
        console.error('ошибка при размонтировании DeliveryCard:', error)
      }
    })
    this.mountedApps = []
  }
}
