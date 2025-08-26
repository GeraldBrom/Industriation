import { createApp } from 'vue'
import { createPinia } from 'pinia'
import CartButton from '../components/cart/CartButton.vue'
import BtnCheckoutCard from '../components/buttons/btn-product-card/BtnCheckoutCard.vue'
import BtnCheckoutPage from '../components/buttons/btn-product-page/BtnCheckoutPage.vue'

export class CartInitializer {
  private static instance: CartInitializer
  private pinia = createPinia()

  public static getInstance(): CartInitializer {
    if (!CartInitializer.instance) {
      CartInitializer.instance = new CartInitializer()
    }
    return CartInitializer.instance
  }

  public initCartButton(): void {
    const cartElements = document.querySelectorAll('[data-cart-button]')
    
    cartElements.forEach((element) => {
      const app = createApp(CartButton)
      app.use(this.pinia)
      app.mount(element)
    })
  }

  public initAddToCartButtons(): void {
    // Инициализация кнопок на карточках товаров
    const cardButtons = document.querySelectorAll('[data-add-to-cart-card]')
    cardButtons.forEach((element) => {
      const productId = element.getAttribute('data-product-id')
      const quantity = parseInt(element.getAttribute('data-quantity') || '1')
      
      if (productId) {
        const app = createApp(BtnCheckoutCard, {
          productId: parseInt(productId),
          quantity: quantity
        })
        app.use(this.pinia)
        app.mount(element)
      }
    })

    // Инициализация кнопок на страницах товаров
    const pageButtons = document.querySelectorAll('[data-add-to-cart-page]')
    pageButtons.forEach((element) => {
      const productId = element.getAttribute('data-product-id')
      const quantity = parseInt(element.getAttribute('data-quantity') || '1')
      
      if (productId) {
        const app = createApp(BtnCheckoutPage, {
          productId: parseInt(productId),
          quantity: quantity
        })
        app.use(this.pinia)
        app.mount(element)
      }
    })
  }

  public initAll(): void {
    document.addEventListener('DOMContentLoaded', () => {
      this.initCartButton()
      this.initAddToCartButtons()
      
      // Переинициализация кнопок при динамической загрузке контента
      const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
          if (mutation.type === 'childList') {
            mutation.addedNodes.forEach((node) => {
              if (node.nodeType === Node.ELEMENT_NODE) {
                const element = node as Element
                
                // Проверяем добавленные кнопки корзины
                if (element.matches('[data-cart-button]') || element.querySelector('[data-cart-button]')) {
                  this.initCartButton()
                }
                
                // Проверяем добавленные кнопки "Добавить в корзину"
                if (element.matches('[data-add-to-cart-card], [data-add-to-cart-page]') || 
                    element.querySelector('[data-add-to-cart-card], [data-add-to-cart-page]')) {
                  this.initAddToCartButtons()
                }
              }
            })
          }
        })
      })

      observer.observe(document.body, {
        childList: true,
        subtree: true
      })
    })
  }
}