import BtnCheckoutCard from '../components/buttons/BtnCheckoutCard.vue'
import BtnCompareCard from '../components/buttons/BtnCompareCard.vue'
import BtnWishlistCard from '../components/buttons/BtnWishlistCard.vue'
import { safeGetAttribute } from '../../utils/dom'
import { mountComponentSafely } from '../../utils/vue'
import type { ProductButtonProps } from '../../types/components'

interface ButtonConfig {
  selector: string
  component: any
  containerClass: string
  buttonName: string
}

export class ButtonInitializer {
  private buttonConfigs: ButtonConfig[] = [
    {
      selector: '.btn-checkout-card',
      component: BtnCheckoutCard,
      containerClass: 'vue-checkout-container',
      buttonName: 'Купить'
    },
    {
      selector: '.btn-compare-card',
      component: BtnCompareCard,
      containerClass: 'vue-compare-container',
      buttonName: 'Сравнить'
    },
    {
      selector: '.btn-wishlist-card',
      component: BtnWishlistCard,
      containerClass: 'vue-wishlist-container',
      buttonName: 'В избранное'
    }
  ]

  public initialize(): void {
    const productCards = document.querySelectorAll('.product-card')
    console.log('Найдено карточек товаров:', productCards.length)
    
    productCards.forEach((card, index) => {
      const cardElement = card as HTMLElement
      this.buttonConfigs.forEach(config => {
        this.initializeButton(cardElement, config, index)
      })
    })
  }

  private initializeButton(
    cardElement: HTMLElement,
    config: ButtonConfig,
    cardIndex: number
  ): void {
    const button = cardElement.querySelector(`${config.selector}:not([data-vue-initialized])`)
    
    if (!button) return

    console.log(`Инициализация кнопки "${config.buttonName}" для карточки ${cardIndex}`)
    
    const productId = safeGetAttribute(button, 'data-product-id')
    const ariaLabel = safeGetAttribute(button, 'aria-label')
    
    if (!productId) {
      console.warn(`Отсутствует data-product-id для кнопки "${config.buttonName}"`)
      return
    }
    
    const vueContainer = document.createElement('div')
    vueContainer.className = config.containerClass
    button.parentNode?.insertBefore(vueContainer, button)
    
    const props: ProductButtonProps = { productId, ariaLabel }
    const success = mountComponentSafely(config.component, vueContainer, props)
    
    if (success) {
      (button as HTMLElement).style.display = 'none'
      button.setAttribute('data-vue-initialized', 'true')
    }
  }
}
