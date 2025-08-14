import type { App } from 'vue'

export interface ProductButtonProps {
  productId: string
  ariaLabel: string
}

export interface VueComponentsState {
  initialized: boolean
  modalClickHandler?: (event: Event) => void
}

declare global {
  interface Window {
    Vue: any
    VueApp: App<Element>
    vueComponentsInitialized?: boolean
    modalClickHandler?: (event: Event) => void
    callUsModalClickHandler?: (event: Event) => void
    authModalClickHandler?: (event: Event) => void
  }
}
