import { createApp, h } from 'vue'
import type { App } from 'vue'
import SliderProducts from '@/vue/components/sliders/SliderProducts.vue'
import SliderCategories from '@/vue/components/sliders/SliderCategories.vue'
import BtnCheckoutCard from '@/vue/components/buttons/BtnCheckoutCard.vue'
import BtnCompareCard from '@/vue/components/buttons/BtnCompareCard.vue'
import BtnWishlistCard from '@/vue/components/buttons/BtnWishlistCard.vue'

// Типы для компонентов
interface ProductButtonProps {
  productId: string
  ariaLabel: string
}

// Глобальные типы
declare global {
  interface Window {
    Vue: any
    VueApp: App<Element>
    vueComponentsInitialized?: boolean
  }
}

// Функция для создания Vue приложения
export function createVueApp() {
  const app = createApp({})
  
  // Глобальные свойства
  if (typeof window !== 'undefined' && 'axios' in window) {
    app.config.globalProperties.$http = (window as any).axios
  }
  
  // Сделаем app доступным глобально для отладки
  if (typeof window !== 'undefined') {
    window.VueApp = app
  }
  
  return app
}

// Функция для регистрации компонента
export function registerComponent(app: App, name: string, component: any) {
  app.component(name, component)
}

// Функция для монтирования приложения к элементу
export function mountApp(app: App, selector: string) {
  const element = document.querySelector(selector)
  if (element) {
    app.mount(element)
    return true
  }
  return false
}

// Функция для безопасного получения атрибутов
function safeGetAttribute(element: Element, attributeName: string): string {
  return element.getAttribute(attributeName) || ''
}

// Функция для создания Vue приложения с кнопкой
function createButtonApp(
  component: any,
  props: ProductButtonProps
) {
  return createApp({
    render() {
      return h(component, props)
    }
  })
}

// Функция для безопасного монтирования компонента
function mountComponentSafely(
  component: any,
  container: HTMLElement,
  props: ProductButtonProps = { productId: '', ariaLabel: '' }
): boolean {
  try {
    const app = createButtonApp(component, props)
    app.mount(container)
    return true
  } catch (error) {
    console.error('Ошибка монтирования Vue компонента:', error)
    return false
  }
}

// Проверка инициализации для предотвращения дублирования
function isAlreadyInitialized(): boolean {
  return window.vueComponentsInitialized === true
}

function markAsInitialized(): void {
  window.vueComponentsInitialized = true
}

// Функция для переинициализации при необходимости (экспортируем сразу)
export function reinitializeVueComponents() {
  window.vueComponentsInitialized = false
  
  // Запускаем инициализацию заново
  setTimeout(() => {
    const event = new Event('DOMContentLoaded')
    document.dispatchEvent(event)
  }, 100)
}

// Автоматическая инициализация
document.addEventListener('DOMContentLoaded', () => {
  console.log('Vue.js готов к инициализации компонентов')
  
  // Предотвращаем повторную инициализацию
  if (isAlreadyInitialized()) {
    console.log('Vue компоненты уже инициализированы, пропускаем')
    return
  }
  
  setTimeout(() => {
    const mountIslands = () => {
      // Не удаляем существующие активные hooks для слайдеров
      const existingVueHooks = document.querySelectorAll('.vue-hook:not([data-slider-active])')
      existingVueHooks.forEach(hook => hook.remove())
      
      // SliderProducts с проверкой на существование
      const sliderProductsElements = document.querySelectorAll('[data-vue-component="SliderProducts"]:not([data-vue-initialized])')
      sliderProductsElements.forEach((el, index) => {
        const host = el as HTMLElement
        const hook = document.createElement('div')
        hook.className = 'vue-hook'
        hook.setAttribute('data-vue-index', `products-${index}`)
        hook.setAttribute('data-slider-active', 'true')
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

      // SliderCategories с проверкой на существование
      const sliderCategoriesElements = document.querySelectorAll('[data-vue-component="SliderCategories"]:not([data-vue-initialized])')
      sliderCategoriesElements.forEach((el, index) => {
        const host = el as HTMLElement
        const hook = document.createElement('div')
        hook.className = 'vue-hook'
        hook.setAttribute('data-vue-index', `categories-${index}`)
        hook.setAttribute('data-slider-active', 'true')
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

      // Инициализация кнопок в карточках товаров
      const productCards = document.querySelectorAll('.product-card')
      console.log('Найдено карточек товаров:', productCards.length)
      
      productCards.forEach((card, index) => {
        const cardElement = card as HTMLElement
        
        // Инициализация кнопки "Купить"
        const checkoutBtn = cardElement.querySelector('.btn-checkout-card:not([data-vue-initialized])')
        if (checkoutBtn) {
          console.log(`Инициализация кнопки "Купить" для карточки ${index}`)
          
          const productId = safeGetAttribute(checkoutBtn, 'data-product-id')
          const ariaLabel = safeGetAttribute(checkoutBtn, 'aria-label')
          
          if (!productId) {
            console.warn('Отсутствует data-product-id для кнопки "Купить"')
            return
          }
          
          const vueContainer = document.createElement('div')
          vueContainer.className = 'vue-checkout-container'
          checkoutBtn.parentNode?.insertBefore(vueContainer, checkoutBtn)
          
          const success = mountComponentSafely(
            BtnCheckoutCard,
            vueContainer,
            { productId, ariaLabel }
          )
          
          if (success) {
            (checkoutBtn as HTMLElement).style.display = 'none'
            checkoutBtn.setAttribute('data-vue-initialized', 'true')
          }
        }

        // Инициализация кнопки "Сравнить"
        const compareBtn = cardElement.querySelector('.btn-compare-card:not([data-vue-initialized])')
        if (compareBtn) {
          console.log(`Инициализация кнопки "Сравнить" для карточки ${index}`)
          
          const productId = safeGetAttribute(compareBtn, 'data-product-id')
          const ariaLabel = safeGetAttribute(compareBtn, 'aria-label')
          
          if (!productId) {
            console.warn('Отсутствует data-product-id для кнопки "Сравнить"')
            return
          }
          
          const vueContainer = document.createElement('div')
          vueContainer.className = 'vue-compare-container'
          compareBtn.parentNode?.insertBefore(vueContainer, compareBtn)
          
          const success = mountComponentSafely(
            BtnCompareCard,
            vueContainer,
            { productId, ariaLabel }
          )
          
          if (success) {
            (compareBtn as HTMLElement).style.display = 'none'
            compareBtn.setAttribute('data-vue-initialized', 'true')
          }
        }

        // Инициализация кнопки "В избранное"
        const wishlistBtn = cardElement.querySelector('.btn-wishlist-card:not([data-vue-initialized])')
        if (wishlistBtn) {
          console.log(`Инициализация кнопки "В избранное" для карточки ${index}`)
          
          const productId = safeGetAttribute(wishlistBtn, 'data-product-id')
          const ariaLabel = safeGetAttribute(wishlistBtn, 'aria-label')
          
          if (!productId) {
            console.warn('Отсутствует data-product-id для кнопки "В избранное"')
            return
          }
          
          const vueContainer = document.createElement('div')
          vueContainer.className = 'vue-wishlist-container'
          wishlistBtn.parentNode?.insertBefore(vueContainer, wishlistBtn)
          
          const success = mountComponentSafely(
            BtnWishlistCard,
            vueContainer,
            { productId, ariaLabel }
          )
          
          if (success) {
            (wishlistBtn as HTMLElement).style.display = 'none'
            wishlistBtn.setAttribute('data-vue-initialized', 'true')
          }
        }
      })

      // Помечаем как инициализированные
      markAsInitialized()
      console.log('Инициализация Vue компонентов завершена')
    }

    mountIslands()
  }, 600)
})

export { createApp }
