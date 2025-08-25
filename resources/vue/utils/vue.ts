import { createApp, h, type App } from 'vue'
import { createPinia } from 'pinia'
import type { ProductButtonProps } from '../types/components'

export function createVueApp(): App {
  const app = createApp({})
  const pinia = createPinia()
  
  app.use(pinia)
  
  if (typeof window !== 'undefined' && 'axios' in window) {
    app.config.globalProperties.$http = (window as any).axios
  }
  
  if (typeof window !== 'undefined') {
    window.VueApp = app
  }
  
  return app
}

export function registerComponent(app: App, name: string, component: any): void {
  app.component(name, component)
}

export function mountApp(app: App, selector: string): boolean {
  const element = document.querySelector(selector)
  if (element) {
    app.mount(element)
    return true
  }
  return false
}

export function createButtonApp(component: any, props: ProductButtonProps): App {
  return createApp({
    render() {
      return h(component, props)
    }
  })
}

export function mountComponentSafely(
  component: any,
  container: HTMLElement,
  props: ProductButtonProps = { productId: '', ariaLabel: '' }
): boolean {
  try {
    // Очищаем контейнер перед монтированием
    container.innerHTML = ''
    
    const app = createButtonApp(component, props)
    app.mount(container)
    return true
  } catch (error) {
    console.error('Ошибка монтирования Vue компонента:', error, {
      component,
      container,
      props
    })
    return false
  }
}
