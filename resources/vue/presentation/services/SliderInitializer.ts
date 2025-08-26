import { createApp } from 'vue'
import SliderProducts from '../components/sliders/SliderProducts.vue'

export class SliderInitializer {
  public initialize(): void {
    this.initializeProductSliders()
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
      } catch (error) {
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
