import { createApp, h, type App } from 'vue'
import { createPinia } from 'pinia'
import { getGlobalPinia } from '../stores/index'
import type { ProductButtonProps } from '../types/components'

export function createVueApp(): App {
  const app = createApp({})
  const pinia = getGlobalPinia()
  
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
  const app = createApp({
    render() {
      return h(component, props)
    }
  })
  
  // Используем глобальный экземпляр Pinia для поддержки stores
  const pinia = getGlobalPinia()
  app.use(pinia)
  
  return app
}

export function mountComponentSafely(
  component: any,
  container: HTMLElement,
  props: ProductButtonProps = { productId: '', ariaLabel: '' }
): boolean {
  try {
    // Проверяем, инициализирован ли уже этот элемент
    if (container.hasAttribute('data-vue-initialized')) {
      console.log('mountComponentSafely: элемент уже инициализирован, пропускаем')
      return true
    }

    // РАДИКАЛЬНОЕ РЕШЕНИЕ: Полное пересоздание DOM элемента
    const parent = container.parentNode
    if (!parent) {
      console.error('mountComponentSafely: родительский элемент не найден')
      return false
    }

    // Сохраняем все атрибуты оригинального элемента
    const attributes: { [key: string]: string } = {}
    for (let i = 0; i < container.attributes.length; i++) {
      const attr = container.attributes[i]
      attributes[attr.name] = attr.value
    }

    // Создаем новый элемент с теми же атрибутами
    const newContainer = document.createElement(container.tagName.toLowerCase())
    Object.keys(attributes).forEach(name => {
      newContainer.setAttribute(name, attributes[name])
    })

    // Заменяем старый элемент новым
    parent.replaceChild(newContainer, container)
    
    console.log('mountComponentSafely: создан новый DOM элемент')
    console.log('mountComponentSafely: создаем новое приложение')
    const app = createButtonApp(component, props)
    
    // Сохраняем ссылку на приложение для возможного размонтирования
    ;(newContainer as any).__vue_app__ = app
    
    console.log('mountComponentSafely: монтируем приложение')
    app.mount(newContainer)
    
    // Помечаем элемент как инициализированный СРАЗУ после монтирования
    newContainer.setAttribute('data-vue-initialized', 'true')
    
    console.log('mountComponentSafely: приложение успешно смонтировано')
    return true
  } catch (error) {
    console.error('mountComponentSafely: ошибка монтирования Vue компонента:', error, {
      component,
      container,
      props
    })
    return false
  }
}
