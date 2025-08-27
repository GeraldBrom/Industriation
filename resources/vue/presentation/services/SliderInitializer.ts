import { createApp } from 'vue'
import SliderProducts from '../components/sliders/SliderProducts.vue'
import { getGlobalPinia } from '../../stores/index'
import { BaseInitializer } from '../../application/services/BaseInitializer'

export class SliderInitializer extends BaseInitializer {
  private pinia = getGlobalPinia()
  private mountedSliders = new Map<HTMLElement, any>()

  protected async doCleanup(): Promise<void> {
    // Размонтируем все Vue приложения слайдеров
    const allElements = document.querySelectorAll('[data-vue-component="SliderProducts"][data-vue-initialized]')
    
    for (const element of allElements) {
      await this.unmountSlider(element as HTMLElement)
    }
    
    this.mountedSliders.clear()
  }

  protected async doInitialize(): Promise<void> {
    const elements = document.querySelectorAll('[data-vue-component="SliderProducts"]:not([data-vue-initialized])')
    
    for (let i = 0; i < elements.length; i++) {
      const element = elements[i] as HTMLElement
      await this.mountSliderSafely(element, i)
    }
  }

  private async unmountSlider(container: HTMLElement): Promise<void> {
    try {
      // Размонтируем Vue приложение если оно существует
      if ((container as any).__vue_app__) {
        ;(container as any).__vue_app__.unmount()
        delete (container as any).__vue_app__
      }
      
      // Удаляем скрытый элемент монтирования если он существует
      if ((container as any).__vue_mount__) {
        const mountElement = (container as any).__vue_mount__
        if (mountElement.parentNode) {
          mountElement.parentNode.removeChild(mountElement)
        }
        delete (container as any).__vue_mount__
      }
      
      // Убираем из карты смонтированных слайдеров
      this.mountedSliders.delete(container)
      
      // Убираем атрибут инициализации
      container.removeAttribute('data-vue-initialized')
      
      // НЕ очищаем innerHTML контейнера - оставляем оригинальный HTML!
    } catch (error) {
      // Игнорируем ошибки размонтирования
    }
  }

  private async mountSliderSafely(container: HTMLElement, index: number): Promise<boolean> {
    try {
      // Проверяем, не смонтирован ли уже этот слайдер
      if (this.mountedSliders.has(container)) {
        return true
      }

      // Размонтируем существующее приложение если есть
      await this.unmountSlider(container)
      
      // НЕ МОНТИРУЕМ Vue компонент! Просто создаем экземпляр для логики
      // Создаем новое Vue приложение, но НЕ монтируем его
      const app = createApp(SliderProducts)
      app.use(this.pinia)
      
      // Создаем скрытый div для "фиктивного" монтирования
      const hiddenMount = document.createElement('div')
      hiddenMount.style.display = 'none'
      hiddenMount.className = 'vue-slider-logic'
      document.body.appendChild(hiddenMount)
      
      // Монтируем в скрытый элемент (Vue компонент будет работать с DOM через onMounted)
      app.mount(hiddenMount)
      
      // Сохраняем ссылки
      ;(container as any).__vue_app__ = app
      ;(container as any).__vue_mount__ = hiddenMount
      this.mountedSliders.set(container, app)
      
      // Помечаем как инициализированный
      container.setAttribute('data-vue-initialized', 'true')
      
      return true
    } catch (error) {
      return false
    }
  }
}
