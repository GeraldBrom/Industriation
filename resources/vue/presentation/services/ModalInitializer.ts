import { createApp } from 'vue'
import { createPinia } from 'pinia'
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
    // Создаем Pinia для модальных окон
    const pinia = createPinia()
    
    // Монтируем модальное окно "Оставить заявку"
    const callUsContainer = this.createModalContainer('modal-container', 'vue-modal-container')
    
    try {
      const callUsApp = createApp(FormCallUs)
      callUsApp.use(pinia)
      const callUsInstance = callUsApp.mount(callUsContainer)
      this.setupCallUsModalHandler(callUsInstance)
    } catch (error) {
      callUsContainer.remove()
    }

    // Монтируем модальное окно авторизации
    const authContainer = this.createModalContainer('auth-modal-container', 'vue-auth-modal-container')
    
    try {
      const authApp = createApp(AuthModal)
      authApp.use(pinia)
      const authInstance = authApp.mount(authContainer) as any
      
      // Добавляем глобальную функцию для тестирования
      ;(window as any).openAuthModal = () => {
        if (authInstance && typeof authInstance.open === 'function') {
          authInstance.open()
        }
      }
      
      this.setupAuthModalHandler(authInstance)
    } catch (error) {
      console.error('ModalInitializer: Ошибка при монтировании модального окна авторизации', error)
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

      // Проверяем разные селекторы для кнопок входа
      const closestTrigger = target.closest('#login-item, #login-btn') as HTMLElement | null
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
