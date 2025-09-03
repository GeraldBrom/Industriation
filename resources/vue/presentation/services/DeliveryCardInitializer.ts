import { BaseInitializer } from '../../application/services/BaseInitializer'
import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { getGlobalPinia } from '../../stores/index'
import DeliveryCard from '../components/deliveri-card-tab/DeliveryCard.vue'

export class DeliveryCardInitializer extends BaseInitializer {
  private mountedApps: any[] = []

  protected async doInitialize(): Promise<void> {
    const deliveryElements = document.querySelectorAll('[data-vue-component="DeliveryCard"]')
    console.log('DeliveryCardInitializer: найдено элементов:', deliveryElements.length)
    
    for (const element of deliveryElements) {
      try {
        // Создаем приложение с компонентом
        const app = createApp(DeliveryCard)
        
        // Подключаем Pinia
        const pinia = getGlobalPinia()
        app.use(pinia)
        
        // Монтируем на элемент
        const mountedApp = app.mount(element as HTMLElement)
        this.mountedApps.push({ app, element })
      } catch (error) {
        console.error('Ошибка при инициализации DeliveryCard:', error)
      }
    }
  }

  protected async doCleanup(): Promise<void> {
    this.mountedApps.forEach(({ app, element }) => {
      try {
        app.unmount()
        // Очищаем элемент
        if (element && element.parentNode) {
          element.innerHTML = ''
        }
      } catch (error) {
        console.error('Ошибка при размонтировании DeliveryCard:', error)
      }
    })
    this.mountedApps = []
  }
}
