import { isAlreadyInitialized, markAsInitialized, cleanupExistingHooks, cleanupModalHandlers } from '../../utils/dom'
import { SliderInitializer } from '../../presentation/services/SliderInitializer'
import { ButtonInitializer } from '../../presentation/services/ButtonInitializer'
import { ModalInitializer } from '../../presentation/services/ModalInitializer'
import { SidebarInitializer } from '../../presentation/services/SidebarInitializer'

export class ComponentInitializer {
  private sliderInitializer: SliderInitializer
  private buttonInitializer: ButtonInitializer
  private modalInitializer: ModalInitializer
  private sidebarInitializer: SidebarInitializer

  constructor() {
    this.sliderInitializer = new SliderInitializer()
    this.buttonInitializer = new ButtonInitializer()
    this.modalInitializer = new ModalInitializer()
    this.sidebarInitializer = new SidebarInitializer()
  }

  public initialize(): void {
    
    if (isAlreadyInitialized()) {
      console.log('ComponentInitializer: Компоненты уже инициализированы')
      return
    }
    
    setTimeout(() => {
      this.mountAllComponents()
    }, 600)
  }

  public reinitialize(): void {
    window.vueComponentsInitialized = false
    cleanupModalHandlers()
    
    setTimeout(() => {
      const event = new Event('DOMContentLoaded')
      document.dispatchEvent(event)
    }, 100)
  }

  private mountAllComponents(): void {
    cleanupExistingHooks()
    
    this.sliderInitializer.initialize()
    
    this.buttonInitializer.initialize()
    
    this.modalInitializer.initialize()
    
    this.sidebarInitializer.initialize()
    
    markAsInitialized()
  }
}
