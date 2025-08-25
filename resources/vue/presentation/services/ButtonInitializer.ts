import BtnCheckoutCard from '../components/buttons/btn-product-card/BtnCheckoutCard.vue'
import BtnCompareCard from '../components/buttons/btn-product-card/BtnCompareCard.vue'
import BtnWishlistCard from '../components/buttons/btn-product-card/BtnWishlistCard.vue'
import { safeGetAttribute } from '../../utils/dom'
import { mountComponentSafely } from '../../utils/vue'

export class ButtonInitializer {
  private componentMap: Map<string, any> = new Map()
  
  constructor() {
    this.componentMap.set('BtnCheckoutCard', BtnCheckoutCard)
    this.componentMap.set('BtnCompareCard', BtnCompareCard)
    this.componentMap.set('BtnWishlistCard', BtnWishlistCard)
  }

  public initialize(): void {
    // Ищем все элементы с атрибутом data-vue-component
    const vueComponents = document.querySelectorAll('[data-vue-component]:not([data-vue-initialized])')
    
    vueComponents.forEach((element) => {
      this.initializeVueComponent(element as HTMLElement)
    })
  }

  private initializeVueComponent(element: HTMLElement): void {
    const componentName = safeGetAttribute(element, 'data-vue-component')
    
    if (!componentName) {
      console.warn('Элемент с data-vue-component не имеет названия компонента', element)
      return
    }

    const component = this.componentMap.get(componentName)
    
    if (!component) {
      console.warn(`Компонент ${componentName} не найден в componentMap`, element)
      return
    }

    // Получаем данные из атрибутов
    const productId = safeGetAttribute(element, 'data-product-id')
    const ariaLabel = safeGetAttribute(element, 'data-aria-label') || safeGetAttribute(element, 'aria-label')
    
    if (!productId) {
      console.warn(`Не найден data-product-id для компонента ${componentName}`, element)
      return
    }
    
    // Создаем базовые пропсы
    const baseProps = { 
      productId, 
      ariaLabel: ariaLabel || `Действие для товара ${productId}`
    }
    
    // Добавляем специфичные пропсы для разных компонентов
    let props: any = { ...baseProps }
    
    if (componentName === 'BtnWishlistCard') {
      // Для wishlist кнопки добавляем initialActive
      const initialActive = safeGetAttribute(element, 'data-initial-active') === 'true'
      props.initialActive = initialActive
    }
    
    const success = mountComponentSafely(component, element, props)
    
    if (success) {
      element.setAttribute('data-vue-initialized', 'true')
    }
  }
}
