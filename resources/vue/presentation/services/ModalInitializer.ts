import { createApp } from 'vue'
import FormCallUs from '../components/modal/FormCallUs.vue'
import AuthModal from '../components/modal/AuthModal.vue'

export class ModalInitializer {
  public initialize(): void {
    this.cleanupExistingModals()
    this.mountModalComponents()
  }

  private cleanupExistingModals(): void {
    const existingCallUsContainer = document.getElementById('modal-container')
    const existingAuthContainer = document.getElementById('auth-modal-container')
    
    if (existingCallUsContainer) {
      existingCallUsContainer.remove()
    }
    if (existingAuthContainer) {
      existingAuthContainer.remove()
    }
  }

  private createModalContainer(id: string, className: string): HTMLDivElement {
    const container = document.createElement('div')
    container.id = id
    container.className = className
    document.body.appendChild(container)
    return container
  }

  private mountModalComponents(): void {
    // Монтируем модальное окно "Оставить заявку"
    const callUsContainer = this.createModalContainer('modal-container', 'vue-modal-container')
    
    try {
      const callUsApp = createApp(FormCallUs)
      const callUsInstance = callUsApp.mount(callUsContainer)
      this.setupCallUsModalHandler(callUsInstance)
    } catch (error) {
      callUsContainer.remove()
    }

    // Монтируем модальное окно авторизации
    const authContainer = this.createModalContainer('auth-modal-container', 'vue-auth-modal-container')
    
    try {
      const authApp = createApp(AuthModal)
      const authInstance = authApp.mount(authContainer)
      this.setupAuthModalHandler(authInstance)
    } catch (error) {
      authContainer.remove()
    }
  }

  private setupCallUsModalHandler(modalInstance: any): void {
    // Удаляем старый обработчик
    if ((window as any).callUsModalClickHandler) {
      document.removeEventListener('click', (window as any).callUsModalClickHandler)
    }
    
    const modalClickHandler = (event: Event) => {
      const target = event.target as HTMLElement
      if (!target) return

      const closestTrigger = target.closest('.form-popup') as HTMLElement | null
      if (closestTrigger) {
        const dataType = closestTrigger.getAttribute('data-type')
        
        if (!dataType || dataType === 'send_order') {
          event.stopPropagation()
          event.preventDefault()
          
          if (modalInstance && typeof modalInstance.open === 'function') {
            modalInstance.open()
          }
        }
      }
    }
    
    document.addEventListener('click', modalClickHandler, { passive: false })
    ;(window as any).callUsModalClickHandler = modalClickHandler
  }

  private setupAuthModalHandler(modalInstance: any): void {
    // Удаляем старый обработчик
    if ((window as any).authModalClickHandler) {
      document.removeEventListener('click', (window as any).authModalClickHandler)
    }
    
    const modalClickHandler = (event: Event) => {
      const target = event.target as HTMLElement
      if (!target) return

      const closestTrigger = target.closest('#login-item') as HTMLElement | null
      if (closestTrigger) {
        event.stopPropagation()
        event.preventDefault()
        
        if (modalInstance && typeof modalInstance.open === 'function') {
          modalInstance.open()
        }
      }
    }
    
    document.addEventListener('click', modalClickHandler, { passive: false })
    ;(window as any).authModalClickHandler = modalClickHandler
  }
}
