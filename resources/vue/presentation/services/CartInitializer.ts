import { createApp } from 'vue'
import { getGlobalPinia } from '../../stores/index'
import BtnCheckoutCard from '../components/buttons/btn-product-card/BtnCheckoutCard.vue'
import BtnCheckoutPage from '../components/buttons/btn-product-page/BtnCheckoutPage.vue'
import ProductsCart from '../page/cart/ProductsCart.vue'
import { BaseInitializer } from '../../application/services/BaseInitializer'

export class CartInitializer extends BaseInitializer {
  private static instance: CartInitializer
  private pinia = getGlobalPinia()
  private mountedCartButtons = new Map<HTMLElement, any>()
  private mountedCartPages = new Map<HTMLElement, any>()
  private mutationObserver: MutationObserver | null = null

  public static getInstance(): CartInitializer {
    if (!CartInitializer.instance) {
      CartInitializer.instance = new CartInitializer()
    }
    return CartInitializer.instance
  }



  protected async doCleanup(): Promise<void> {
    // Очищаем кнопки корзины
    for (const [element, app] of this.mountedCartButtons) {
      await this.unmountCartElement(element, app)
    }
    this.mountedCartButtons.clear()

    // Очищаем страницы корзины
    for (const [element, app] of this.mountedCartPages) {
      await this.unmountCartElement(element, app)
    }
    this.mountedCartPages.clear()

    // Отключаем MutationObserver
    if (this.mutationObserver) {
      this.mutationObserver.disconnect()
      this.mutationObserver = null
    }
  }

  protected async doInitialize(): Promise<void> {
    // Инициализируем кнопки корзины
    await this.initAddToCartButtons()
    
    // Инициализируем страницы корзины
    await this.initCartPage()
    
    // Настраиваем наблюдатель за динамическим контентом
    this.setupMutationObserver()
  }

  private async unmountCartElement(element: HTMLElement, app: any): Promise<void> {
    try {
      if (app && typeof app.unmount === 'function') {
        app.unmount()
      }
      
      if ((element as any).__vue_app__) {
        delete (element as any).__vue_app__
      }
      
      element.removeAttribute('data-vue-initialized')
    } catch (error) {
      // Игнорируем ошибки размонтирования
    }
  }

  private async initAddToCartButtons(): Promise<void> {
    // Инициализация кнопок на карточках товаров
    const cardButtons = document.querySelectorAll('[data-add-to-cart-card]:not([data-vue-initialized])')
    for (const element of cardButtons) {
      await this.mountCartButton(element as HTMLElement, BtnCheckoutCard, 'card')
    }

    // Инициализация кнопок на страницах товаров
    const pageButtons = document.querySelectorAll('[data-add-to-cart-page]:not([data-vue-initialized])')
    for (const element of pageButtons) {
      await this.mountCartButton(element as HTMLElement, BtnCheckoutPage, 'page')
    }
  }

  private async mountCartButton(element: HTMLElement, component: any, type: 'card' | 'page'): Promise<void> {
    try {
      // Проверяем, не смонтирована ли уже эта кнопка
      if (this.mountedCartButtons.has(element)) {
        return
      }

      const productId = element.getAttribute('data-product-id')
      const quantity = parseInt(element.getAttribute('data-quantity') || '1')
      
      if (!productId) {
        return
      }

      // Размонтируем существующее приложение если есть
      await this.unmountCartElement(element, (element as any).__vue_app__)

      const props = {
        productId: parseInt(productId),
        quantity: quantity
      }

      const app = createApp(component, props)
      app.use(this.pinia)
      
      // Монтируем приложение
      app.mount(element)
      
      // Сохраняем ссылки
      ;(element as any).__vue_app__ = app
      this.mountedCartButtons.set(element, app)
      
      // Помечаем как инициализированный
      element.setAttribute('data-vue-initialized', 'true')
    } catch (error) {
      // Игнорируем ошибки монтирования
    }
  }

  private async initCartPage(): Promise<void> {
    const cartPageElements = document.querySelectorAll('[data-cart-page]:not([data-vue-initialized])')
    
    for (const element of cartPageElements) {
      await this.mountCartPage(element as HTMLElement)
    }
  }

  private async mountCartPage(element: HTMLElement): Promise<void> {
    try {
      // Проверяем, не смонтирована ли уже эта страница
      if (this.mountedCartPages.has(element)) {
        return
      }

      const customerId = element.getAttribute('data-customer-id')

      // Размонтируем существующее приложение если есть
      await this.unmountCartElement(element, (element as any).__vue_app__)

      const props: any = {}
      if (customerId) {
        props.customerId = customerId
      }
      
      const app = createApp(ProductsCart, props)
      app.use(this.pinia)
      
      // Монтируем приложение
      app.mount(element)
      
      // Сохраняем ссылки
      ;(element as any).__vue_app__ = app
      this.mountedCartPages.set(element, app)
      
      // Помечаем как инициализированный
      element.setAttribute('data-vue-initialized', 'true')
    } catch (error) {
      console.error('CartInitializer: Ошибка монтирования:', error)
    }
  }

  private setupMutationObserver(): void {
    if (this.mutationObserver) {
      return // Уже настроен
    }

    this.mutationObserver = new MutationObserver((mutations) => {
      mutations.forEach((mutation) => {
        if (mutation.type === 'childList') {
          mutation.addedNodes.forEach((node) => {
            if (node.nodeType === Node.ELEMENT_NODE) {
              const element = node as Element
              
              // Проверяем добавленные кнопки "Добавить в корзину"
              if (element.matches('[data-add-to-cart-card], [data-add-to-cart-page]') || 
                  element.querySelector('[data-add-to-cart-card], [data-add-to-cart-page]')) {
                this.initAddToCartButtons()
              }
              
              // Проверяем добавленные страницы корзины
              if (element.matches('[data-cart-page]') || element.querySelector('[data-cart-page]')) {
                this.initCartPage()
              }
            }
          })
        }
      })
    })

    this.mutationObserver.observe(document.body, {
      childList: true,
      subtree: true
    })
  }

  // Публичные методы для обратной совместимости
  public async initAll(): Promise<void> {
    await this.initialize()
  }

  public async cleanup(): Promise<void> {
    await super.cleanup()
  }
}