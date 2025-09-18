import BtnCheckoutCard from '../components/buttons/btn-product-card/BtnCheckoutCard.vue'
import BtnCompareCard from '../components/buttons/btn-product-card/BtnCompareCard.vue'
import BtnWishlistCard from '../components/buttons/btn-product-card/BtnWishlistCard.vue'
import BtnCheckoutPage from '../components/buttons/btn-product-page/BtnCheckoutPage.vue'
import BtnClearWishlist from '../page/wishlist/BtnClearWishlist.vue'
import WishlistPage from '../page/wishlist/WishlistPage.vue'
import ComparePage from '../page/compare/ComparePage.vue'
import CompareCounter from '../page/compare/CompareCounter.vue'
import CompareDropdown from '../page/compare/CompareDropdown.vue'
import { safeGetAttribute } from '../../utils/dom'
import { createApp } from 'vue'
import { getGlobalPinia } from '../../stores/index'
import { BaseInitializer } from '../../application/services/BaseInitializer'

export class ButtonInitializer extends BaseInitializer {
  private componentMap: Map<string, any> = new Map()
  private mountedButtons = new Map<HTMLElement, any>()
  private pinia = getGlobalPinia()
  
  constructor() {
    super()
    this.componentMap.set('BtnCheckoutCard', BtnCheckoutCard)
    this.componentMap.set('BtnCompareCard', BtnCompareCard)
    this.componentMap.set('BtnWishlistCard', BtnWishlistCard)
    this.componentMap.set('BtnCheckoutPage', BtnCheckoutPage)
    this.componentMap.set('BtnClearWishlist', BtnClearWishlist)
    this.componentMap.set('WishlistPage', WishlistPage)
    this.componentMap.set('ComparePage', ComparePage)
    this.componentMap.set('CompareCounter', CompareCounter)
    this.componentMap.set('CompareDropdown', CompareDropdown)
  }

  protected async doCleanup(): Promise<void> {
    // Размонтируем все Vue приложения кнопок (исключая SliderProducts)
    const allElements = document.querySelectorAll('[data-vue-component]:not([data-vue-component="SliderProducts"])[data-vue-initialized]')
    
    for (const element of allElements) {
      await this.unmountButton(element as HTMLElement)
    }
    
    this.mountedButtons.clear()
  }

  protected async doInitialize(): Promise<void> {
    // Ищем все элементы с атрибутом data-vue-component (исключая SliderProducts)
    const vueComponents = document.querySelectorAll('[data-vue-component]:not([data-vue-component="SliderProducts"]):not([data-vue-initialized])')
    
    for (const element of vueComponents) {
      await this.initializeVueComponent(element as HTMLElement)
    }
  }

  private async unmountButton(element: HTMLElement): Promise<void> {
    try {
      // Размонтируем Vue приложение если оно существует
      if ((element as any).__vue_app__) {
        try {
          ;(element as any).__vue_app__.unmount()
        } catch (unmountError) {
          // Игнорируем ошибки размонтирования
        }
        delete (element as any).__vue_app__
      }
      
      // Убираем из карты смонтированных кнопок
      this.mountedButtons.delete(element)
      
      // Убираем атрибут инициализации
      element.removeAttribute('data-vue-initialized')
      
      // Очищаем содержимое
      element.innerHTML = ''
    } catch (error) {
      // Игнорируем ошибки размонтирования
    }
  }

  public async initializeVueComponent(element: HTMLElement): Promise<void> {
    const componentName = safeGetAttribute(element, 'data-vue-component')
    
    if (!componentName) {
      return
    }

    // Проверяем, не смонтирована ли уже эта кнопка
    if (this.mountedButtons.has(element) || element.hasAttribute('data-vue-initialized')) {
      return
    }

    const component = this.componentMap.get(componentName)
    
    if (!component) {
      return
    }

    // Получаем данные из атрибутов
    const productId = safeGetAttribute(element, 'data-product-id')
    const ariaLabel = safeGetAttribute(element, 'data-aria-label') || safeGetAttribute(element, 'aria-label')
    
    // Для некоторых компонентов productId не обязателен
    const componentsWithoutProductId = ['BtnClearWishlist', 'WishlistPage', 'ComparePage', 'CompareCounter', 'CompareDropdown']
    
    if (!productId && !componentsWithoutProductId.includes(componentName)) {
      return
    }
    
    // Создаем базовые пропсы
    const baseProps: any = {}
    
    if (productId) {
      baseProps.productId = productId
      baseProps.ariaLabel = ariaLabel || `Действие для товара ${productId}`
    } else {
      baseProps.ariaLabel = ariaLabel || 'Действие'
    }
    
    // Добавляем специфичные пропсы для разных компонентов
    let props: any = { ...baseProps }
    
    if (componentName === 'BtnWishlistCard') {
      // Для wishlist кнопки добавляем initialActive, showText и text
      const initialActive = safeGetAttribute(element, 'data-initial-active') === 'true'
      const showText = safeGetAttribute(element, 'data-show-text') === 'true'
      const text = safeGetAttribute(element, 'data-text') || 'В избранное'

      props.initialActive = initialActive
      props.showText = showText
      props.text = text
    }

    if (componentName === 'BtnCompareCard') {
      // Для compare кнопки добавляем initialActive, showText и text
      const initialActive = safeGetAttribute(element, 'data-initial-active') === 'true'
      const showText = safeGetAttribute(element, 'data-show-text') === 'true'
      const text = safeGetAttribute(element, 'data-text') || 'В сравнение'

      props.initialActive = initialActive
      props.showText = showText
      props.text = text
    }
    
    if (componentName === 'BtnCheckoutPage') {
      // Для кнопки корзины добавляем дополнительные пропсы
      const price = safeGetAttribute(element, 'data-price')
      const inStock = safeGetAttribute(element, 'data-in-stock') === 'true'
      const hasAnalogue = safeGetAttribute(element, 'data-has-analogue') === 'true'
      const quantity = parseInt(safeGetAttribute(element, 'data-quantity') || '1')
      
      props.price = price === 'null' || price === '' ? null : (price ? parseFloat(price) : null)
      props.inStock = inStock
      props.hasAnalogue = hasAnalogue
      props.quantity = quantity
    }
    
    try {
      // Размонтируем существующее приложение если есть
      await this.unmountButton(element)
      
      // Дополнительная проверка - если элемент уже имеет Vue приложение, не монтируем повторно
      if ((element as any).__vue_app__ || element.hasAttribute('data-vue-initialized')) {
        return
      }
      
      // Создаем новое Vue приложение
      const app = createApp(component, props)
      app.use(this.pinia)
      
      // Монтируем приложение
      app.mount(element)
      
      // Сохраняем ссылки
      ;(element as any).__vue_app__ = app
      this.mountedButtons.set(element, app)
      
      // Помечаем как инициализированный
      element.setAttribute('data-vue-initialized', 'true')
    } catch (error) {
      console.error('Ошибка инициализации Vue компонента:', componentName, error)
    }
  }
}
