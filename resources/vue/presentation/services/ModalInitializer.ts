import { createApp } from 'vue'
import FormCallUs from '../components/modal/formCallUs.vue'

export class ModalInitializer {
  public initialize(): void {
    this.cleanupExistingModal()
    this.mountModalComponent()
  }

  private cleanupExistingModal(): void {
    const existingContainer = document.getElementById('modal-container')
    if (existingContainer) {
      existingContainer.remove()
    }
  }

  private createModalContainer(): HTMLDivElement {
    const container = document.createElement('div')
    container.id = 'modal-container'
    container.className = 'vue-modal-container'
    document.body.appendChild(container)
    return container
  }

  private mountModalComponent(): void {
    const container = this.createModalContainer()
    
    try {
      const modalApp = createApp(FormCallUs)
      const modalInstance = modalApp.mount(container)
      console.log('Модальное окно формы заявки инициализировано')
      
      this.setupModalClickHandler(modalInstance)
      
    } catch (error) {
      console.error('Ошибка монтирования модального окна:', error)
      container.remove()
    }
  }

  private setupModalClickHandler(modalInstance: any): void {
    // Удаляем старый обработчик
    if (window.modalClickHandler) {
      document.removeEventListener('click', window.modalClickHandler)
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
    window.modalClickHandler = modalClickHandler
  }
}
