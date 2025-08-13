import { createApp } from 'vue'
import SliderProducts from '../components/sliders/SliderProducts.vue'
import SliderCategories from '../components/sliders/SliderCategories.vue'

export class SliderInitializer {
  public initialize(): void {
    this.initializeProductSliders()
    this.initializeCategorySliders()
  }

  private initializeProductSliders(): void {
    const elements = document.querySelectorAll('[data-vue-component="SliderProducts"]:not([data-vue-initialized])')
    
    elements.forEach((el, index) => {
      const host = el as HTMLElement
      const hook = this.createVueHook(`products-${index}`)
      host.appendChild(hook)
      
      try {
        const app = createApp(SliderProducts)
        app.mount(hook)
        host.setAttribute('data-vue-initialized', 'true')
        console.log(`SliderProducts ${index} инициализирован`)
      } catch (error) {
        console.error('Ошибка монтирования SliderProducts:', error)
        hook.remove()
      }
    })
  }

  private initializeCategorySliders(): void {
    const elements = document.querySelectorAll('[data-vue-component="SliderCategories"]:not([data-vue-initialized])')
    
    elements.forEach((el, index) => {
      const host = el as HTMLElement
      const hook = this.createVueHook(`categories-${index}`)
      host.appendChild(hook)
      
      try {
        const app = createApp(SliderCategories)
        app.mount(hook)
        host.setAttribute('data-vue-initialized', 'true')
        console.log(`SliderCategories ${index} инициализирован`)
      } catch (error) {
        console.error('Ошибка монтирования SliderCategories:', error)
        hook.remove()
      }
    })
  }

  private createVueHook(index: string): HTMLDivElement {
    const hook = document.createElement('div')
    hook.className = 'vue-hook'
    hook.setAttribute('data-vue-index', index)
    hook.setAttribute('data-slider-active', 'true')
    return hook
  }
}
