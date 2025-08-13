export function safeGetAttribute(element: Element, attributeName: string): string {
    return element.getAttribute(attributeName) || ''
  }
  
  export function isAlreadyInitialized(): boolean {
    return window.vueComponentsInitialized === true
  }
  
  export function markAsInitialized(): void {
    window.vueComponentsInitialized = true
  }
  
  export function cleanupModalHandlers(): void {
    if (window.modalClickHandler) {
      document.removeEventListener('click', window.modalClickHandler)
      window.modalClickHandler = undefined
    }
  }
  
  export function cleanupExistingHooks(): void {
    const existingVueHooks = document.querySelectorAll('.vue-hook:not([data-slider-active])')
    existingVueHooks.forEach(hook => hook.remove())
  }
  