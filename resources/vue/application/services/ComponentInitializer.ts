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
    console.log('ComponentInitializer: Начинаем инициализацию компонентов')
    
    if (isAlreadyInitialized()) {
      console.log('ComponentInitializer: Компоненты уже инициализированы')
      return
    }
    
    setTimeout(() => {
      console.log('ComponentInitializer: Запускаем монтирование компонентов')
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
    
    console.log('ComponentInitializer: Инициализируем слайдеры')
    this.sliderInitializer.initialize()
    
    console.log('ComponentInitializer: Инициализируем кнопки')
    this.buttonInitializer.initialize()
    
    console.log('ComponentInitializer: Инициализируем модалки')
    this.modalInitializer.initialize()
    
    console.log('ComponentInitializer: Инициализируем сайдбары')
    this.sidebarInitializer.initialize()
    
    markAsInitialized()
    console.log('ComponentInitializer: Все компоненты инициализированы')
  }
}
